<?php

namespace App\Services;

use App\Mail\PasswordOtpMail;
use App\Models\User;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

class PasswordOtpService
{
    public const EXPIRE_MINUTES = 5;

    public const VERIFIED_MINUTES = 10;

    public const COOLDOWN_SECONDS = 60;

    public const MAX_ATTEMPTS = 5;

    /**
     * Tạo mã OTP 6 chữ số, gửi về Gmail của user và lưu bản băm vào cache.
     *
     * @return array{status: int, body: array<string, mixed>}
     */
    public function sendOtp(User $user): array
    {
        if (empty($user->email) || ! filter_var($user->email, FILTER_VALIDATE_EMAIL)) {
            return [
                'status' => 422,
                'body' => [
                    'message' => 'Tài khoản chưa có địa chỉ email hợp lệ để nhận mã OTP.',
                ],
            ];
        }

        $cache = $this->cache();
        $cooldownKey = $this->cooldownKey($user);
        $sentAt = $cache->get($cooldownKey);

        if (is_numeric($sentAt)) {
            $retryAfter = ((int) $sentAt + self::COOLDOWN_SECONDS) - now()->timestamp;
            if ($retryAfter > 0) {
                return [
                    'status' => 429,
                    'body' => [
                        'message' => "Vui lòng đợi {$retryAfter} giây trước khi gửi lại mã OTP.",
                        'retry_after' => $retryAfter,
                    ],
                ];
            }
        }

        if ($smtpError = $this->checkSmtpConfig()) {
            return $smtpError;
        }

        $otp = (string) random_int(100000, 999999);

        try {
            Mail::to($user->email)->send(new PasswordOtpMail($user, $otp, self::EXPIRE_MINUTES));
        } catch (\Throwable $e) {
            report($e);

            $body = [
                'message' => 'Không thể gửi mã OTP tới Gmail. Vui lòng kiểm tra cấu hình SMTP và thử lại.',
            ];

            if (config('app.debug')) {
                $body['error'] = $e->getMessage();
            }

            return [
                'status' => 500,
                'body' => $body,
            ];
        }

        $now = now();
        $expiresAt = $now->copy()->addMinutes(self::EXPIRE_MINUTES);

        $cache->put($this->otpKey($user), [
            'email' => $user->email,
            'code_hash' => Hash::make($otp),
            'sent_at' => $now->timestamp,
            'expires_at' => $expiresAt->timestamp,
            'attempts' => 0,
        ], $expiresAt);

        $cache->put(
            $cooldownKey,
            $now->timestamp,
            $now->copy()->addSeconds(self::COOLDOWN_SECONDS)
        );

        // Hủy trạng thái xác thực OTP cũ (nếu có) khi người dùng yêu cầu mã mới.
        $cache->forget($this->verifiedKey($user));

        return [
            'status' => 200,
            'body' => [
                'message' => 'Đã gửi mã OTP xác thực đổi mật khẩu về Gmail của bạn.',
                'email' => $this->maskEmail($user->email),
                'expires_in' => self::EXPIRE_MINUTES * 60,
            ],
        ];
    }

    /**
     * Xác thực mã OTP người dùng nhập để mở quyền đổi mật khẩu.
     *
     * @return array{status: int, body: array<string, mixed>}
     */
    public function verifyOtp(User $user, string $otp): array
    {
        $cache = $this->cache();
        $otpKey = $this->otpKey($user);
        $payload = $cache->get($otpKey);

        if (! is_array($payload)
            || ($payload['email'] ?? null) !== $user->email
            || (int) ($payload['expires_at'] ?? 0) < now()->timestamp) {
            $cache->forget($otpKey);

            return [
                'status' => 422,
                'body' => [
                    'message' => 'Mã OTP không tồn tại hoặc đã hết hạn. Vui lòng yêu cầu gửi lại mã OTP mới.',
                ],
            ];
        }

        $attempts = (int) ($payload['attempts'] ?? 0);
        if ($attempts >= self::MAX_ATTEMPTS) {
            $cache->forget($otpKey);

            return [
                'status' => 422,
                'body' => [
                    'message' => 'Bạn đã nhập sai mã OTP quá nhiều lần. Vui lòng yêu cầu gửi lại mã OTP mới.',
                ],
            ];
        }

        if (! Hash::check($otp, (string) ($payload['code_hash'] ?? ''))) {
            $attempts++;
            $remaining = self::MAX_ATTEMPTS - $attempts;

            if ($remaining <= 0) {
                $cache->forget($otpKey);

                return [
                    'status' => 422,
                    'body' => [
                        'message' => 'Bạn đã nhập sai mã OTP quá nhiều lần. Vui lòng yêu cầu gửi lại mã OTP mới.',
                    ],
                ];
            }

            $payload['attempts'] = $attempts;
            $remainingSeconds = max(1, (int) $payload['expires_at'] - now()->timestamp);
            $cache->put($otpKey, $payload, $remainingSeconds);

            return [
                'status' => 422,
                'body' => [
                    'message' => 'Mã OTP không chính xác.',
                    'remaining_attempts' => $remaining,
                ],
            ];
        }

        // OTP hợp lệ -> xóa OTP đã dùng và cấp quyền đổi mật khẩu trong 10 phút.
        $cache->forget($otpKey);

        $now = now();
        $verifiedExpiresAt = $now->copy()->addMinutes(self::VERIFIED_MINUTES);

        $cache->put($this->verifiedKey($user), [
            'email' => $user->email,
            'verified_at' => $now->timestamp,
            'expires_at' => $verifiedExpiresAt->timestamp,
        ], $verifiedExpiresAt);

        return [
            'status' => 200,
            'body' => [
                'message' => 'Xác thực OTP thành công. Bạn đã được phép đổi mật khẩu.',
                'otp_verified' => true,
                'expires_in' => self::VERIFIED_MINUTES * 60,
            ],
        ];
    }

    /**
     * Kiểm tra user đã xác thực OTP thành công và phiên xác thực còn hạn hay chưa.
     */
    public function hasVerifiedOtp(User $user): bool
    {
        $cache = $this->cache();
        $verifiedKey = $this->verifiedKey($user);
        $verified = $cache->get($verifiedKey);

        if (! is_array($verified)
            || ($verified['email'] ?? null) !== $user->email
            || (int) ($verified['expires_at'] ?? 0) < now()->timestamp) {
            $cache->forget($verifiedKey);

            return false;
        }

        return true;
    }

    /**
     * Xóa trạng thái OTP và cờ xác thực sau khi đổi mật khẩu thành công.
     */
    public function clearOtpState(User $user): void
    {
        $cache = $this->cache();
        $cache->forget($this->verifiedKey($user));
        $cache->forget($this->otpKey($user));
    }

    /**
     * @return array{status: int, body: array<string, mixed>}|null
     */
    private function checkSmtpConfig(): ?array
    {
        if (config('mail.default') !== 'smtp') {
            return null;
        }

        $username = trim((string) config('mail.mailers.smtp.username', ''));
        $password = trim((string) config('mail.mailers.smtp.password', ''));

        if ($username === ''
            || $password === ''
            || $username === 'your_email@gmail.com'
            || $password === 'your_16_char_app_password') {
            return [
                'status' => 500,
                'body' => [
                    'message' => 'Chưa cấu hình tài khoản Gmail SMTP trong file .env (MAIL_USERNAME và MAIL_PASSWORD dùng App Password 16 ký tự).',
                ],
            ];
        }

        return null;
    }

    private function cache(): CacheRepository
    {
        $defaultStore = (string) config('cache.default', 'file');

        if ($defaultStore === 'database') {
            $table = (string) config('cache.stores.database.table', 'cache');
            if (! Schema::hasTable($table)) {
                return Cache::store('file');
            }
        }

        return Cache::store($defaultStore);
    }

    private function otpKey(User $user): string
    {
        return "password_otp:user:{$user->id}";
    }

    private function cooldownKey(User $user): string
    {
        return "password_otp_cooldown:user:{$user->id}";
    }

    private function verifiedKey(User $user): string
    {
        return "password_otp_verified:user:{$user->id}";
    }

    private function maskEmail(string $email): string
    {
        [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');
        if ($domain === '') {
            return $email;
        }

        $visibleLength = strlen($local) > 2 ? 2 : 1;

        return substr($local, 0, $visibleLength).'***@'.$domain;
    }
}
