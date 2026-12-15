<?php

namespace App\Http\Requests;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOrderStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // Cho phép client gửi trường `status` thay cho `order_status` hoặc `reason` thay cho `cancel_reason`.
    protected function prepareForValidation(): void
    {
        $merged = [];

        if (! $this->filled('order_status') && $this->filled('status')) {
            $merged['order_status'] = $this->input('status');
        }

        if (! $this->filled('cancel_reason') && $this->filled('reason')) {
            $merged['cancel_reason'] = $this->input('reason');
        }

        if ($merged !== []) {
            $this->merge($merged);
        }
    }

    public function rules(): array
    {
        return [
            'order_status' => ['required', 'string', Rule::in(Order::STATUSES)],
            'payment_status' => ['sometimes', 'nullable', 'string', Rule::in(Order::PAYMENT_STATUSES)],
            'shipping_provider' => ['sometimes', 'nullable', 'string', 'max:50'],
            'tracking_code' => ['sometimes', 'nullable', 'string', 'max:100'],
            'note' => ['sometimes', 'nullable', 'string', 'max:255'],
            'cancel_reason' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'order_status.required' => 'Vui lòng chọn trạng thái đơn hàng mới.',
            'order_status.string' => 'Trạng thái đơn hàng phải là chuỗi ký tự.',
            'order_status.in' => 'Trạng thái đơn hàng không hợp lệ (chỉ nhận: pending, confirmed, shipping, delivered, completed, cancelled).',
            'payment_status.string' => 'Trạng thái thanh toán phải là chuỗi ký tự.',
            'payment_status.in' => 'Trạng thái thanh toán không hợp lệ (chỉ nhận: unpaid, paid, refunded, failed).',
            'shipping_provider.string' => 'Đơn vị vận chuyển phải là chuỗi ký tự.',
            'shipping_provider.max' => 'Đơn vị vận chuyển tối đa 50 ký tự.',
            'tracking_code.string' => 'Mã vận đơn phải là chuỗi ký tự.',
            'tracking_code.max' => 'Mã vận đơn tối đa 100 ký tự.',
            'note.string' => 'Ghi chú lịch sử phải là chuỗi ký tự.',
            'note.max' => 'Ghi chú lịch sử tối đa 255 ký tự.',
            'cancel_reason.string' => 'Lý do hủy đơn phải là chuỗi ký tự.',
            'cancel_reason.max' => 'Lý do hủy đơn tối đa 255 ký tự.',
        ];
    }
}
