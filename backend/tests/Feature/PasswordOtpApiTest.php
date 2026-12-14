<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class PasswordOtpApiTest extends TestCase
{
    use RefreshDatabase;

    private function flushArrayMailer(): void
    {
        Mail::mailer('array')->getSymfonyTransport()->flush();
    }

    private function extractLatestOtpFromSentEmails(): string
    {
        $messages = Mail::mailer('array')->getSymfonyTransport()->messages();
        $this->assertNotEmpty($messages, 'Chưa có email OTP nào được gửi.');

        $sent = $messages->last();
        $original = $sent->getOriginalMessage();
        $this->assertInstanceOf(Email::class, $original);

        $plainText = strip_tags((string) $original->getHtmlBody());
        $this->assertMatchesRegularExpression('/\b(\d{6})\b/', $plainText);
        preg_match('/\b(\d{6})\b/', $plainText, $matches);

        return $matches[1];
    }

    public function test_password_otp_endpoints_require_authentication(): void
    {
        $this->postJson('/api/auth/password/send-otp')->assertUnauthorized();
        $this->postJson('/api/auth/password/verify-otp', ['otp' => '123456'])->assertUnauthorized();
        $this->putJson('/api/auth/change-password', [
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])->assertUnauthorized();

        $this->postJson('/api/profile/password/send-otp')->assertUnauthorized();
        $this->postJson('/api/profile/password/verify-otp', ['otp' => '123456'])->assertUnauthorized();
        $this->putJson('/api/profile/password', [
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])->assertUnauthorized();
    }

    public function test_cannot_change_password_without_verifying_otp_first(): void
    {
        $this->flushArrayMailer();

        $user = User::factory()->create([
            'name' => 'Đặng Thành Kiệt',
            'email' => 'kiet.otp@gmail.com',
            'password' => '123456',
        ]);

        $token = $user->createToken('auth-token')->plainTextToken;

        // Chưa gửi OTP -> không được đổi mật khẩu.
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson('/api/auth/change-password', [
                'password' => 'newpass123',
                'password_confirmation' => 'newpass123',
            ])
            ->assertForbidden();

        // Đã gửi OTP nhưng chưa gọi verify-otp -> vẫn không được đổi mật khẩu.
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/auth/password/send-otp')
            ->assertOk();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson('/api/auth/change-password', [
                'password' => 'newpass123',
                'password_confirmation' => 'newpass123',
            ])
            ->assertForbidden();

        $this->assertTrue(Hash::check('123456', $user->fresh()->password));
    }

    public function test_full_send_verify_otp_and_change_password_flow_via_email(): void
    {
        $this->flushArrayMailer();

        $user = User::factory()->create([
            'name' => 'Đặng Thành Kiệt',
            'email' => 'kietthanh080@gmail.com',
            'password' => '123456',
        ]);

        $currentToken = $user->createToken('device-current');
        $otherToken = $user->createToken('device-other');

        // Bước 1: Gửi OTP thật qua Mailer về Gmail của user.
        $sendResponse = $this->withHeader('Authorization', 'Bearer '.$currentToken->plainTextToken)
            ->postJson('/api/auth/password/send-otp');

        $sendResponse->assertOk()
            ->assertJsonPath('message', 'Đã gửi mã OTP xác thực đổi mật khẩu về Gmail của bạn.')
            ->assertJsonPath('email', 'ki***@gmail.com')
            ->assertJsonPath('expires_in', 300)
            ->assertJsonMissingPath('otp');

        // Kiểm tra email thực tế đã gửi đúng địa chỉ và chứa OTP 6 chữ số.
        $messages = Mail::mailer('array')->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);

        /** @var Email $emailMessage */
        $emailMessage = $messages->last()->getOriginalMessage();
        $this->assertSame('Mã OTP xác thực đổi mật khẩu', $emailMessage->getSubject());
        $this->assertSame('kietthanh080@gmail.com', $emailMessage->getTo()[0]->getAddress());

        $otp = $this->extractLatestOtpFromSentEmails();
        $wrongOtp = $otp === '111111' ? '222222' : '111111';

        // Bước 2a: Nhập sai OTP -> 422, chưa cho đổi mật khẩu.
        $this->withHeader('Authorization', 'Bearer '.$currentToken->plainTextToken)
            ->postJson('/api/auth/password/verify-otp', [
                'otp' => $wrongOtp,
            ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Mã OTP không chính xác.')
            ->assertJsonPath('remaining_attempts', 4);

        $this->withHeader('Authorization', 'Bearer '.$currentToken->plainTextToken)
            ->putJson('/api/auth/change-password', [
                'password' => 'newpass123',
                'password_confirmation' => 'newpass123',
            ])
            ->assertForbidden();

        // Bước 2b: Nhập đúng OTP -> 200 OK, mở quyền đổi mật khẩu.
        $this->withHeader('Authorization', 'Bearer '.$currentToken->plainTextToken)
            ->postJson('/api/auth/password/verify-otp', [
                'otp' => $otp,
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Xác thực OTP thành công. Bạn đã được phép đổi mật khẩu.')
            ->assertJsonPath('otp_verified', true)
            ->assertJsonPath('expires_in', 600);

        // OTP chỉ dùng 1 lần -> gửi lại mã cũ sẽ thất bại.
        $this->withHeader('Authorization', 'Bearer '.$currentToken->plainTextToken)
            ->postJson('/api/auth/password/verify-otp', [
                'otp' => $otp,
            ])
            ->assertUnprocessable();

        // Bước 3a: Mật khẩu mới trùng mật khẩu hiện tại -> 422.
        $this->withHeader('Authorization', 'Bearer '.$currentToken->plainTextToken)
            ->putJson('/api/auth/change-password', [
                'password' => '123456',
                'password_confirmation' => '123456',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);

        // Bước 3b: Mật khẩu mới quá ngắn / không khớp xác nhận -> 422.
        $this->withHeader('Authorization', 'Bearer '.$currentToken->plainTextToken)
            ->putJson('/api/auth/change-password', [
                'password' => '123',
                'password_confirmation' => '456',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);

        // Bước 3c: Đổi mật khẩu thành công.
        $this->withHeader('Authorization', 'Bearer '.$currentToken->plainTextToken)
            ->putJson('/api/auth/change-password', [
                'password' => 'newpass123',
                'password_confirmation' => 'newpass123',
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Đổi mật khẩu thành công.');

        // Giữ phiên hiện tại, thu hồi token thiết bị khác.
        $this->assertDatabaseHas('personal_access_tokens', [
            'id' => $currentToken->accessToken->id,
        ]);
        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $otherToken->accessToken->id,
        ]);

        // Không cho phép đổi mật khẩu lần 2 nếu chưa xác thực OTP mới.
        $this->withHeader('Authorization', 'Bearer '.$currentToken->plainTextToken)
            ->putJson('/api/auth/change-password', [
                'password' => 'anotherpass123',
                'password_confirmation' => 'anotherpass123',
            ])
            ->assertForbidden();

        // Đăng nhập mật khẩu cũ thất bại, mật khẩu mới thành công.
        $this->postJson('/api/auth/login', [
            'email' => 'kietthanh080@gmail.com',
            'password' => '123456',
        ])->assertUnauthorized();

        $this->postJson('/api/auth/login', [
            'email' => 'kietthanh080@gmail.com',
            'password' => 'newpass123',
        ])->assertOk()
            ->assertJsonPath('user.email', 'kietthanh080@gmail.com');
    }

    public function test_otp_cooldown_expiration_and_max_attempts(): void
    {
        $this->flushArrayMailer();

        $user = User::factory()->create([
            'email' => 'cooldown@gmail.com',
            'password' => '123456',
        ]);

        $token = $user->createToken('auth-token')->plainTextToken;

        // Gửi lần 1 thành công, gửi lại ngay lập tức -> 429 cooldown.
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/auth/password/send-otp')
            ->assertOk();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/auth/password/send-otp')
            ->assertStatus(429)
            ->assertJsonStructure(['message', 'retry_after']);

        $firstOtp = $this->extractLatestOtpFromSentEmails();

        // Quá 5 phút -> OTP hết hạn.
        $this->travel(6)->minutes();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/auth/password/verify-otp', [
                'otp' => $firstOtp,
            ])
            ->assertUnprocessable();

        // Gửi OTP mới sau khi hết cooldown.
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/auth/password/send-otp')
            ->assertOk();

        $secondOtp = $this->extractLatestOtpFromSentEmails();
        $wrongOtp = $secondOtp === '999999' ? '888888' : '999999';

        // Nhập sai 5 lần -> OTP bị hủy.
        for ($i = 1; $i <= 5; $i++) {
            $this->withHeader('Authorization', 'Bearer '.$token)
                ->postJson('/api/auth/password/verify-otp', [
                    'otp' => $wrongOtp,
                ])
                ->assertUnprocessable();
        }

        // Dù nhập lại đúng OTP thứ 2 vẫn bị từ chối vì đã quá số lần thử.
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/auth/password/verify-otp', [
                'otp' => $secondOtp,
            ])
            ->assertUnprocessable();

        // Sau cooldown -> gửi OTP mới, xác thực đúng nhưng chờ quá 10 phút -> hết quyền đổi mật khẩu.
        $this->travel(61)->seconds();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/auth/password/send-otp')
            ->assertOk();

        $thirdOtp = $this->extractLatestOtpFromSentEmails();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/auth/password/verify-otp', [
                'otp' => $thirdOtp,
            ])
            ->assertOk();

        $this->travel(11)->minutes();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson('/api/auth/change-password', [
                'password' => 'expiredpass123',
                'password_confirmation' => 'expiredpass123',
            ])
            ->assertForbidden();
    }

    public function test_locked_account_cannot_use_password_otp_endpoints(): void
    {
        if (! Schema::hasColumn('users', 'status')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->tinyInteger('status')->default(1);
            });
        }

        $user = User::factory()->create([
            'email' => 'locked.otp@gmail.com',
            'password' => '123456',
        ]);

        $token = $user->createToken('auth-token')->plainTextToken;
        DB::table('users')->where('id', $user->id)->update(['status' => 0]);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/auth/password/send-otp')
            ->assertForbidden()
            ->assertJsonPath('message', 'Tài khoản đã bị khóa.');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/auth/password/verify-otp', ['otp' => '123456'])
            ->assertForbidden()
            ->assertJsonPath('message', 'Tài khoản đã bị khóa.');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson('/api/auth/change-password', [
                'password' => 'newpass123',
                'password_confirmation' => 'newpass123',
            ])
            ->assertForbidden()
            ->assertJsonPath('message', 'Tài khoản đã bị khóa.');
    }

    public function test_unconfigured_gmail_smtp_returns_helpful_500_error(): void
    {
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.username' => 'your_email@gmail.com',
            'mail.mailers.smtp.password' => 'your_16_char_app_password',
        ]);

        $user = User::factory()->create([
            'email' => 'smtp.check@gmail.com',
            'password' => '123456',
        ]);

        $token = $user->createToken('auth-token')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/auth/password/send-otp')
            ->assertStatus(500)
            ->assertJsonPath('message', 'Chưa cấu hình tài khoản Gmail SMTP trong file .env (MAIL_USERNAME và MAIL_PASSWORD dùng App Password 16 ký tự).');
    }

    public function test_resend_otp_invalidates_previous_verified_state_and_profile_alias_routes_work(): void
    {
        $this->flushArrayMailer();

        $user = User::factory()->create([
            'email' => 'alias.otp@gmail.com',
            'password' => '123456',
        ]);

        $token = $user->createToken('auth-token')->plainTextToken;

        // Gửi và xác thực OTP qua route alias /api/profile/password/*
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/profile/password/send-otp')
            ->assertOk();

        $otp1 = $this->extractLatestOtpFromSentEmails();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/profile/password/verify-otp', ['otp' => $otp1])
            ->assertOk();

        // Sau cooldown, nếu yêu cầu gửi lại OTP mới thì quyền đổi mật khẩu cũ phải bị hủy.
        $this->travel(61)->seconds();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/auth/profile/password/send-otp')
            ->assertOk();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson('/api/profile/password', [
                'password' => 'newpass999',
                'password_confirmation' => 'newpass999',
            ])
            ->assertForbidden();

        // Xác thực OTP mới rồi đổi mật khẩu qua /api/profile/password -> thành công.
        $otp2 = $this->extractLatestOtpFromSentEmails();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/auth/profile/password/verify-otp', ['otp' => $otp2])
            ->assertOk();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson('/api/profile/password', [
                'password' => 'newpass999',
                'password_confirmation' => 'newpass999',
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Đổi mật khẩu thành công.');

        $this->assertTrue(Hash::check('newpass999', $user->fresh()->password));
    }
}
