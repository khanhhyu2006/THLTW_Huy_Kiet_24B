<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;

class PasswordOtpMail extends Mailable
{
    public function __construct(
        private readonly User $user,
        private readonly string $otp,
        private readonly int $expireMinutes = 5,
    ) {
    }

    public function build(): self
    {
        return $this->subject('Mã OTP xác thực đổi mật khẩu')
            ->html($this->buildHtml());
    }

    private function buildHtml(): string
    {
        $name = e($this->user->name ?: 'bạn');
        $safeOtp = e($this->otp);
        $expireMinutes = $this->expireMinutes;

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
