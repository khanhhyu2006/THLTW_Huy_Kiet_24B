<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CartRequenst extends FormRequest
{
    // Cho phép người dùng đã đăng nhập gọi endpoint; xác thực qua middleware auth:sanctum.
    public function authorize(): bool
    {
        return true;
    }

    // Nếu người dùng không gửi đủ thông tin người nhận khi lưu giỏ hàng thành đơn, tự điền từ hồ sơ tài khoản.
    protected function prepareForValidation(): void
    {
        if (! $this->isMethod('post')) {
            return;
        }

        $user = $this->user();
        if (! $user) {
            return;
        }

        $merged = [];

        if (! $this->filled('receiver_name') && ! empty($user->name)) {
            $merged['receiver_name'] = $user->name;
        }

        if (! $this->filled('receiver_phone') && ! empty($user->getAttribute('phone'))) {
            $merged['receiver_phone'] = $user->getAttribute('phone');
        }

        if (! $this->filled('receiver_email') && ! empty($user->email)) {
            $merged['receiver_email'] = $user->email;
        }

        if (! $this->filled('shipping_address') && ! empty($user->getAttribute('address'))) {
            $merged['shipping_address'] = $user->getAttribute('address');
        }

        if ($merged !== []) {
            $this->merge($merged);
        }
    }

    /**
     * Quy tắc kiểm tra dữ liệu ở cấp giỏ hàng và lưu giỏ hàng thành đơn hàng (checkout).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        if ($this->isMethod('post')) {
            return [
                'receiver_name' => ['required', 'string', 'max:100'],
                'receiver_phone' => ['required', 'string', 'max:15'],
                'receiver_email' => ['sometimes', 'nullable', 'email', 'max:150'],
                'shipping_address' => ['required', 'string', 'max:500'],
                'payment_method' => ['sometimes', 'string', Rule::in(['cod', 'vnpay', 'momo', 'bank_transfer'])],
                'shipping_fee' => ['sometimes', 'numeric', 'min:0', 'max:99999999'],
                'voucher_code' => ['sometimes', 'nullable', 'string', 'max:50'],
                'note' => ['sometimes', 'nullable', 'string', 'max:500'],
            ];
        }

        return [];
    }

    /**
     * Thông báo lỗi tiếng Việt cho từng quy tắc kiểm tra khi lưu đơn hàng.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'receiver_name.required' => 'Vui lòng nhập tên người nhận hàng.',
            'receiver_name.max' => 'Tên người nhận tối đa 100 ký tự.',
            'receiver_phone.required' => 'Vui lòng nhập số điện thoại nhận hàng.',
            'receiver_phone.max' => 'Số điện thoại nhận hàng tối đa 15 ký tự.',
            'receiver_email.email' => 'Email người nhận không đúng định dạng.',
            'receiver_email.max' => 'Email người nhận tối đa 150 ký tự.',
            'shipping_address.required' => 'Vui lòng nhập địa chỉ giao hàng.',
            'shipping_address.max' => 'Địa chỉ giao hàng tối đa 500 ký tự.',
            'payment_method.in' => 'Phương thức thanh toán chỉ nhận: cod, vnpay, momo hoặc bank_transfer.',
            'shipping_fee.numeric' => 'Phí vận chuyển phải là số.',
            'shipping_fee.min' => 'Phí vận chuyển không được âm.',
            'voucher_code.max' => 'Mã giảm giá tối đa 50 ký tự.',
            'note.max' => 'Ghi chú đơn hàng tối đa 500 ký tự.',
        ];
    }
}
