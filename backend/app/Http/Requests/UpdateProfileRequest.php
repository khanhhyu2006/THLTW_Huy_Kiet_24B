<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    // Đã được bảo vệ bởi middleware auth:sanctum ở tầng route.
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Quy tắc kiểm tra dữ liệu khi cập nhật thông tin tài khoản (PUT/PATCH).
     * Chỉ cho phép cập nhật thông tin cá nhân; bỏ qua role, status, password.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $userId = $this->user()?->getKey();
        $isPatch = $this->isMethod('PATCH');

        return [
            'name' => $isPatch
                ? ['sometimes', 'required', 'string', 'max:255']
                : ['required', 'string', 'max:255'],
            'email' => [
                'sometimes',
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'phone' => [
                'sometimes',
                'nullable',
                'string',
                'max:15',
                'regex:/^[0-9+\-\s]+$/',
            ],
            'address' => [
                'sometimes',
                'nullable',
                'string',
                'max:255',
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
            'name.required'  => 'Tên là bắt buộc.',
            'name.string'    => 'Tên phải là chuỗi ký tự.',
            'name.max'       => 'Tên không được vượt quá 255 ký tự.',

            'email.required' => 'Email là bắt buộc.',
            'email.string'   => 'Email phải là chuỗi ký tự.',
            'email.email'    => 'Email không đúng định dạng.',
            'email.max'      => 'Email không được vượt quá 255 ký tự.',
            'email.unique'   => 'Email đã tồn tại.',

            'phone.string'   => 'Số điện thoại phải là chuỗi ký tự.',
            'phone.max'      => 'Số điện thoại không được vượt quá 15 ký tự.',
            'phone.regex'    => 'Số điện thoại không đúng định dạng.',

            'address.string' => 'Địa chỉ phải là chuỗi ký tự.',
            'address.max'    => 'Địa chỉ không được vượt quá 255 ký tự.',
        ];
    }
}
