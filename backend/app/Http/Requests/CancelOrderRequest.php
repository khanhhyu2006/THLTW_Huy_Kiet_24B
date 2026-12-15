<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CancelOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // Hỗ trợ alias `reason` cho `cancel_reason`.
    protected function prepareForValidation(): void
    {
        if (! $this->filled('cancel_reason') && $this->filled('reason')) {
            $this->merge([
                'cancel_reason' => $this->input('reason'),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'cancel_reason' => ['required', 'string', 'max:255'],
            'note' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'cancel_reason.required' => 'Vui lòng nhập lý do hủy đơn hàng.',
            'cancel_reason.string' => 'Lý do hủy đơn phải là chuỗi ký tự.',
            'cancel_reason.max' => 'Lý do hủy đơn tối đa 255 ký tự.',
            'note.string' => 'Ghi chú phải là chuỗi ký tự.',
            'note.max' => 'Ghi chú tối đa 255 ký tự.',
        ];
    }
}
