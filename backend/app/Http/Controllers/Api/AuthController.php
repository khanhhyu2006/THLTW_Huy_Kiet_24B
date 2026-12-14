<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    private const PASSWORD_OTP_EXPIRE_MINUTES = 5;

    private const PASSWORD_OTP_VERIFIED_MINUTES = 10;

    private const PASSWORD_OTP_COOLDOWN_SECONDS = 60;

    private const PASSWORD_OTP_MAX_ATTEMPTS = 5;
    // ham dang ky
    public function register(UserRequest $request): JsonResponse
    {
        $validatedData = $request->validated();

        $attributes = [
            'name'     => $validatedData['name'],
            'email'    => $validatedData['email'],
            'password' => Hash::make($validatedData['password']),
            'phone'    => $validatedData['phone'] ?? null,
            'address'  => $validatedData['address'] ?? null,
            'role'     => $validatedData['role'] ?? 'customer',
            'status'   => $validatedData['status'] ?? 1,
        ];

        // Tạo người dùng mới (tương thích cả bảng users mặc định và bảng đã thêm cột mở rộng)
        $user = User::create(Arr::only($attributes, Schema::getColumnListing('users')));

        return response()->json([
            'message' => 'Đăng ký tài khoản thành công',
            'user'    => $user,
        ], 201);
    }

    // POST /api/auth/login - Đăng nhập lấy Sanctum Bearer token
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email là bắt buộc.',
            'email.email' => 'Email không đúng định dạng.',
            'password.required' => 'Mật khẩu là bắt buộc.',
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return response()->json([
                'message' => 'Email hoặc mật khẩu không đúng.',
            ], 401);
        }

        if ($user->status !== null && (int) $user->status !== 1) {
            return response()->json([
                'message' => 'Tài khoản đã bị khóa.',
            ], 403);
        }

        $token = $user->createToken('auth-token')->plainTextToken;

        return response()->json([
            'message' => 'Đăng nhập thành công.',
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => new UserResource($user),
        ]);
    }
    //xem tai khoan
    public function me(Request $request): JsonReponse
    {
        $user = $request->user();

        //kiem tra trang thai
        if ($locked = $this->ensureAccountIsActive($user)) {
            return $locked;
        }

        return (new UserReponse($user))
            ->additional(['message' => 'Thông tin tài khoản']);
    }
    // dang xuat tai khoan
    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json(['message' => 'Đăng xuất thành công']);
    }
    // sua thong tin tai khoan
    public function updateProfile(UserRequest $request): JsonResponse
    {
        $user = $request->user(); 

        if ($locked = $this->ensureAccountIsActive($user)) {
            return $locked;
        }

        $data = Arr::only($request->validated(), Schema::getColumnListing('users'));

        // Nếu đổi email thì đặt lại trạng thái xác thực email (email_verified_at).
        if (array_key_exists('email', $data)
            && $data['email'] !== $user->email
            && Schema::hasColumn('users', 'email_verified_at')) {
            $user->email_verified_at = null;
        }

        $user->fill($data);
        $user->save();

        return (new UserResource($user->refresh()))
            ->additional(['message' => 'Cập nhật thông tin tài khoản thành công.']);
    }

    // Gửi mã OTP về Gmail của tài khoản đang đăng nhập
    public function sendPasswordOtp(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($locked = $this->ensureAccountIsActive($user)) {
            return $locked;
        }

        if (empty($user->email) || ! filter_var($user->email, FILTER_VALIDATE_EMAIL)) {
            return response()->json([
                'message' => 'Tài khoản chưa có địa chỉ email hợp lệ để nhận mã OTP.',
            ], 422);
        }

        $cache = $this->passwordOtpCache();
        $cooldownKey = $this->passwordOtpCooldownCacheKey($user);
        $sentAt = $cache->get($cooldownKey);

        if (is_numeric($sentAt)) {
            $retryAfter = ((int) $sentAt + self::PASSWORD_OTP_COOLDOWN_SECONDS) - now()->timestamp;
            if ($retryAfter > 0) {
                return response()->json([
                    'message' => "Vui lòng đợi {$retryAfter} giây trước khi gửi lại mã OTP.",
                    'retry_after' => $retryAfter,
                ], 429);
            }
        }

        if (config('mail.default') === 'smtp') {
            $username = trim((string) config('mail.mailers.smtp.username', ''));
            $password = trim((string) config('mail.mailers.smtp.password', ''));

            if ($username === ''
                || $password === ''
                || $username === 'your_email@gmail.com'
                || $password === 'your_16_char_app_password') {
                return response()->json([
                    'message' => 'Chưa cấu hình tài khoản Gmail SMTP trong file .env (MAIL_USERNAME và MAIL_PASSWORD dùng App Password 16 ký tự).',
                ], 500);
            }
        }

        $otp = (string) random_int(100000, 999999);
        $html = $this->buildPasswordOtpEmailHtml($user, $otp);

        try {
            Mail::to($user->email)->send(new class($html) extends Mailable
            {
                public function __construct(private readonly string $htmlContent)
                {
                }

                public function build(): self
                {
                    return $this->subject('Mã OTP xác thực đổi mật khẩu')
                        ->html($this->htmlContent);
                }
            });
        } catch (\Throwable $e) {
            report($e);

            $response = [
                'message' => 'Không thể gửi mã OTP tới Gmail. Vui lòng kiểm tra cấu hình SMTP và thử lại.',
            ];

            if (config('app.debug')) {
                $response['error'] = $e->getMessage();
            }

            return response()->json($response, 500);
        }

        $now = now();
        $expiresAt = $now->copy()->addMinutes(self::PASSWORD_OTP_EXPIRE_MINUTES);

        $cache->put($this->passwordOtpCacheKey($user), [
            'email' => $user->email,
            'code_hash' => Hash::make($otp),
            'sent_at' => $now->timestamp,
            'expires_at' => $expiresAt->timestamp,
            'attempts' => 0,
        ], $expiresAt);

        $cache->put(
            $cooldownKey,
            $now->timestamp,
            $now->copy()->addSeconds(self::PASSWORD_OTP_COOLDOWN_SECONDS)
        );

        // Hủy trạng thái xác thực OTP cũ (nếu có) khi người dùng yêu cầu mã mới.
        $cache->forget($this->passwordOtpVerifiedCacheKey($user));

        return response()->json([
            'message' => 'Đã gửi mã OTP xác thực đổi mật khẩu về Gmail của bạn.',
            'email' => $this->maskEmail($user->email),
            'expires_in' => self::PASSWORD_OTP_EXPIRE_MINUTES * 60,
        ]);
    }

    //Xác thực mã OTP từ Gmail để cho phép đổi mật khẩu
    public function verifyPasswordOtp(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($locked = $this->ensureAccountIsActive($user)) {
            return $locked;
        }

        $validated = $request->validate([
            'otp' => ['required', 'digits:6'],
        ], [
            'otp.required' => 'Mã OTP là bắt buộc.',
            'otp.digits' => 'Mã OTP phải gồm đúng 6 chữ số.',
        ]);

        $cache = $this->passwordOtpCache();
        $otpKey = $this->passwordOtpCacheKey($user);
        $payload = $cache->get($otpKey);

        if (! is_array($payload)
            || ($payload['email'] ?? null) !== $user->email
            || (int) ($payload['expires_at'] ?? 0) < now()->timestamp) {
            $cache->forget($otpKey);

            return response()->json([
                'message' => 'Mã OTP không tồn tại hoặc đã hết hạn. Vui lòng yêu cầu gửi lại mã OTP mới.',
            ], 422);
        }

        $attempts = (int) ($payload['attempts'] ?? 0);
        if ($attempts >= self::PASSWORD_OTP_MAX_ATTEMPTS) {
            $cache->forget($otpKey);

            return response()->json([
                'message' => 'Bạn đã nhập sai mã OTP quá nhiều lần. Vui lòng yêu cầu gửi lại mã OTP mới.',
            ], 422);
        }

        if (! Hash::check((string) $validated['otp'], (string) ($payload['code_hash'] ?? ''))) {
            $attempts++;
            $remaining = self::PASSWORD_OTP_MAX_ATTEMPTS - $attempts;

            if ($remaining <= 0) {
                $cache->forget($otpKey);

                return response()->json([
                    'message' => 'Bạn đã nhập sai mã OTP quá nhiều lần. Vui lòng yêu cầu gửi lại mã OTP mới.',
                ], 422);
            }

            $payload['attempts'] = $attempts;
            $remainingSeconds = max(1, (int) $payload['expires_at'] - now()->timestamp);
            $cache->put($otpKey, $payload, $remainingSeconds);

            return response()->json([
                'message' => 'Mã OTP không chính xác.',
                'remaining_attempts' => $remaining,
            ], 422);
        }

        // OTP hợp lệ -> xóa OTP đã dùng và cấp quyền đổi mật khẩu trong 10 phút.
        $cache->forget($otpKey);

        $now = now();
        $verifiedExpiresAt = $now->copy()->addMinutes(self::PASSWORD_OTP_VERIFIED_MINUTES);

        $cache->put($this->passwordOtpVerifiedCacheKey($user), [
            'email' => $user->email,
            'verified_at' => $now->timestamp,
            'expires_at' => $verifiedExpiresAt->timestamp,
        ], $verifiedExpiresAt);

        return response()->json([
            'message' => 'Xác thực OTP thành công. Bạn đã được phép đổi mật khẩu.',
            'otp_verified' => true,
            'expires_in' => self::PASSWORD_OTP_VERIFIED_MINUTES * 60,
        ]);
    }

    //Đổi mật khẩu sau khi đã nhập đúng OTP
    public function changePassword(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($locked = $this->ensureAccountIsActive($user)) {
            return $locked;
        }

        $cache = $this->passwordOtpCache();
        $verifiedKey = $this->passwordOtpVerifiedCacheKey($user);
        $verified = $cache->get($verifiedKey);

        if (! is_array($verified)
            || ($verified['email'] ?? null) !== $user->email
            || (int) ($verified['expires_at'] ?? 0) < now()->timestamp) {
            $cache->forget($verifiedKey);

            return response()->json([
                'message' => 'Bạn chưa xác thực mã OTP hoặc phiên xác thực OTP đã hết hạn. Vui lòng gửi và xác thực lại mã OTP.',
            ], 403);
        }

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'password.required' => 'Mật khẩu mới là bắt buộc.',
            'password.string' => 'Mật khẩu mới không hợp lệ.',
            'password.min' => 'Mật khẩu mới phải có ít nhất 6 ký tự.',
            'password.confirmed' => 'Xác nhận mật khẩu mới không khớp.',
        ]);

        if (Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'message' => 'Mật khẩu mới không được trùng với mật khẩu hiện tại.',
                'errors' => [
                    'password' => ['Mật khẩu mới không được trùng với mật khẩu hiện tại.'],
                ],
            ], 422);
        }

        $user->forceFill([
            'password' => Hash::make($validated['password']),
        ])->save();

        // Xóa trạng thái xác thực OTP sau khi đổi mật khẩu thành công (chỉ dùng 1 lần).
        $cache->forget($verifiedKey);
        $cache->forget($this->passwordOtpCacheKey($user));

        // Thu hồi các token đăng nhập ở thiết bị khác, giữ nguyên phiên hiện tại.
        $currentToken = $user->currentAccessToken();
        if ($currentToken instanceof PersonalAccessToken) {
            $user->tokens()->whereKeyNot($currentToken->getKey())->delete();
        }

        return response()->json([
            'message' => 'Đổi mật khẩu thành công.',
        ]);
    }

    private function ensureAccountIsActive(User $user): ?JsonResponse
    {
        if ($user->status !== null && (int) $user->status !== 1) {
            return response()->json([
                'message' => 'Tài khoản đã bị khóa.',
            ], 403);
        }

        return null;
    }

    private function passwordOtpCache(): CacheRepository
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

    private function passwordOtpCacheKey(User $user): string
    {
        return "password_otp:user:{$user->id}";
    }

    private function passwordOtpCooldownCacheKey(User $user): string
    {
        return "password_otp_cooldown:user:{$user->id}";
    }

    private function passwordOtpVerifiedCacheKey(User $user): string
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

    private function buildPasswordOtpEmailHtml(User $user, string $otp): string
    {
        $name = e($user->name ?: 'bạn');
        $safeOtp = e($otp);
        $expireMinutes = self::PASSWORD_OTP_EXPIRE_MINUTES;

        return <<<HTML
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Mã OTP xác thực đổi mật khẩu</title>
</head>
<body style="font-family: Arial, sans-serif; background-color: #f4f6f8; padding: 24px; color: #1f2937;">
    <div style="max-width: 520px; margin: 0 auto; background: #ffffff; border-radius: 10px; padding: 28px; border: 1px solid #e5e7eb;">
        <h2 style="margin-top: 0; color: #111827;">Xác thực đổi mật khẩu</h2>
        <p>Xin chào <strong>{$name}</strong>,</p>
        <p>Bạn vừa yêu cầu đổi mật khẩu tài khoản. Vui lòng nhập mã OTP bên dưới để xác thực:</p>
        <div style="text-align: center; margin: 24px 0;">
            <span style="display: inline-block; font-size: 32px; font-weight: bold; letter-spacing: 8px; color: #2563eb; background: #eff6ff; padding: 14px 24px; border-radius: 8px; border: 1px dashed #93c5fd;">
                {$safeOtp}
            </span>
        </div>
        <p>Mã OTP này có hiệu lực trong <strong>{$expireMinutes} phút</strong> và chỉ sử dụng được một lần.</p>
        <p style="color: #6b7280; font-size: 13px; margin-bottom: 0;">
            Nếu bạn không thực hiện yêu cầu này, vui lòng bỏ qua email này và không chia sẻ mã OTP cho bất kỳ ai.
        </p>
    </div>
</body>
</html>
HTML;
    }
}
