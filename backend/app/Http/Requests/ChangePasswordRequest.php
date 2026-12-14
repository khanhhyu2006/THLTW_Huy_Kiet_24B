<?php

namespace App\Http\Requests;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;

class ChangePasswordRequest extends FormRequest
{
    // Đã được bảo vệ bởi middleware auth:sanctum ở tầng route.
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Quy tắc kiểm tra dữ liệu khi người dùng đổi mật khẩu tài khoản.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'current_password' => [
                'required',
                'string',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! Hash::check((string) $value, (string) $this->user()?->password)) {
                        $fail('Mật khẩu hiện tại không đúng.');
                    }
                },
            ],
            'password' => [
                'required',
                'string',
                'min:6',
                'confirmed',
                'different:current_password',
            ],
        ];
    }

    /**
     * Thông báo lỗi tiếng Việt cho từng quy tắc kiểm tra.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'current_password.required' => 'Vui lòng nhập mật khẩu hiện tại.',
            'current_password.string'   => 'Mật khẩu hiện tại phải là chuỗi ký tự.',

            'password.required'         => 'Vui lòng nhập mật khẩu mới.',
            'password.string'           => 'Mật khẩu mới phải là chuỗi ký tự.',
            'password.min'              => 'Mật khẩu mới phải có ít nhất 6 ký tự.',
            'password.confirmed'        => 'Xác nhận mật khẩu mới không khớp.',
            'password.different'        => 'Mật khẩu mới phải khác mật khẩu hiện tại.',
        ];
    }
}
