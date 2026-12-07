<?php

namespace App\Http\Requests;

use App\Models\Brand;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BrandRequest extends FormRequest
{
    // Cho phép đi tiếp; quyền admin sẽ do middleware kiểm tra riêng.
    public function authorize(): bool
    {
        return true;
    }

    // Tự chuẩn hóa slug hoặc sinh từ name trước khi chạy rules().
    protected function prepareForValidation(): void
    {
        $rawSlug = trim((string) $this->input('slug'));

        $this->merge([
            'slug' => Str::slug($rawSlug !== '' ? $rawSlug : (string) $this->input('name')),
        ]);
    }

    /**
     * Quy tắc kiểm tra dữ liệu dùng chung cho thêm mới (POST) và cập nhật (PUT/PATCH).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // Khi sửa: lấy id thương hiệu từ route {brand} để bỏ qua chính nó khi kiểm tra unique slug.
        // Khi thêm mới: route không có {brand} nên $id = null.
        $brand = $this->route('brand');
        $id = $brand instanceof Brand ? $brand->getKey() : $brand;

        return [
            'name'        => ['required', 'string', 'max:150'],
            'slug'        => ['required', 'string', 'max:150', Rule::unique('brands', 'slug')->ignore($id)],
            'logo'        => ['sometimes', 'nullable', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'sort_order'  => ['sometimes', 'integer', 'min:0'],
            'status'      => ['sometimes', 'boolean'],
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
            'name.required'      => 'Vui lòng nhập tên thương hiệu.',
            'name.string'        => 'Tên thương hiệu phải là chuỗi ký tự.',
            'name.max'           => 'Tên thương hiệu tối đa 150 ký tự.',
            'slug.required'      => 'Vui lòng nhập tên hoặc slug thương hiệu hợp lệ.',
            'slug.string'        => 'Slug thương hiệu phải là chuỗi ký tự.',
            'slug.max'           => 'Slug thương hiệu tối đa 150 ký tự.',
            'slug.unique'        => 'Slug thương hiệu đã tồn tại, hãy đổi tên hoặc nhập slug khác.',
            'logo.string'        => 'Đường dẫn logo phải là chuỗi ký tự.',
            'logo.max'           => 'Đường dẫn logo tối đa 255 ký tự.',
            'description.string' => 'Mô tả thương hiệu phải là chuỗi ký tự.',
            'sort_order.integer' => 'Thứ tự hiển thị phải là số nguyên.',
            'sort_order.min'     => 'Thứ tự hiển thị không được âm.',
            'status.boolean'     => 'Trạng thái chỉ nhận 0 hoặc 1.',
        ];
    }
}
