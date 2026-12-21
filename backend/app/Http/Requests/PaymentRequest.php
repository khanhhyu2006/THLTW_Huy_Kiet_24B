<?php

namespace App\Http\Requests;

use App\Models\Order;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // Hỗ trợ alias `status` (bao gồm giá trị `pending` -> `unpaid`) cho `payment_status`.
    protected function prepareForValidation(): void
    {
        if (! $this->filled('payment_status') && $this->filled('status')) {
            $status = (string) $this->input('status');
            $this->merge([
                'payment_status' => $status === 'pending' ? Order::PAYMENT_UNPAID : $status,
            ]);
        }
    }

    /**
     * Quy tắc kiểm tra dữ liệu khi Admin xác nhận hoặc cập nhật thanh toán.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'payment_status' => ['sometimes', 'string', Rule::in(Order::PAYMENT_STATUSES)],
            'transaction_code' => ['sometimes', 'nullable', 'string', 'max:100'],
            'note' => ['sometimes', 'nullable', 'string', 'max:255'],
            'payload' => ['sometimes', 'nullable', 'array'],
        ];
    }

    /**
     * Thông báo lỗi tiếng Việt.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'payment_status.string' => 'Trạng thái thanh toán phải là chuỗi ký tự.',
            'payment_status.in' => 'Trạng thái thanh toán chỉ nhận: unpaid, paid, refunded hoặc failed.',
            'transaction_code.string' => 'Mã giao dịch phải là chuỗi ký tự.',
            'transaction_code.max' => 'Mã giao dịch tối đa 100 ký tự.',
            'note.string' => 'Ghi chú phải là chuỗi ký tự.',
            'note.max' => 'Ghi chú tối đa 255 ký tự.',
            'payload.array' => 'Dữ liệu kèm theo (payload) phải có định dạng JSON object.',
        ];
    }
}
