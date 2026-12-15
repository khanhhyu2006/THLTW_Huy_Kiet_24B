<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CartitemRequenst extends FormRequest
{
    // Cho phép người dùng đã đăng nhập gọi endpoint; xác thực qua auth:sanctum và CartService.
    public function authorize(): bool
    {
        return true;
    }
    public function rules(): array
    {
        if ($this->isUpdating()) {
            return [
                'quantity' => ['required', 'integer', 'min:1', 'max:999'],
            ];
        }

        return [
            'product_id' => ['required', 'integer', 'min:1'],
            'product_variant_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'quantity' => ['sometimes', 'integer', 'min:1', 'max:999'],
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
            'product_id.required' => 'Vui lòng chọn sản phẩm cần thêm vào giỏ hàng.',
            'product_id.integer' => 'Mã sản phẩm phải là số nguyên.',
            'product_id.min' => 'Mã sản phẩm không hợp lệ.',
            'product_variant_id.integer' => 'Mã biến thể sản phẩm phải là số nguyên.',
            'product_variant_id.min' => 'Mã biến thể sản phẩm không hợp lệ.',
            'quantity.required' => 'Vui lòng nhập số lượng cần cập nhật.',
            'quantity.integer' => 'Số lượng phải là số nguyên.',
            'quantity.min' => 'Số lượng tối thiểu là 1.',
            'quantity.max' => 'Số lượng tối đa cho mỗi sản phẩm là 999.',
        ];
    }

    private function isUpdating(): bool
    {
        return $this->isMethod('put')
            || $this->isMethod('patch')
            || $this->route('cartItem') !== null;
    }
}
