<?php

namespace App\Http\Requests;

use App\Models\Product;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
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
        
        // Khi sửa: lấy id sản phẩm từ route {product} để bỏ qua chính nó khi kiểm tra unique slug.
        // Khi thêm mới: route không có {product} nên $id = null.
        $product = $this->route('product');
        $id = $product instanceof Product ? $product->getKey() : $product;

        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'brand_id'    => ['required', 'integer', 'exists:brands,id'],
            'name'        => ['required', 'string', 'max:150'],
            'slug'        => ['required', 'string', 'max:150', Rule::unique('products', 'slug')->ignore($id)],
            'price'       => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'sale_price'  => ['sometimes', 'nullable', 'numeric', 'min:0', 'lte:price'],
            'stock'       => ['sometimes', 'integer', 'min:0'],
            'material'    => ['sometimes', 'nullable', 'string', 'max:100'],
            'gender'      => ['sometimes', 'string', Rule::in(['nam', 'nu', 'unisex'])],
            'thumbnail'   => $this->hasFile('thumbnail')
                ? ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']
                : ['sometimes', 'nullable', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'is_featured' => ['sometimes', 'boolean'],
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
            'category_id.required' => 'Vui lòng chọn danh mục sản phẩm.',
            'category_id.integer'  => 'Mã danh mục phải là số nguyên.',
            'category_id.exists'   => 'Danh mục không tồn tại.',
            'brand_id.required'    => 'Vui lòng chọn thương hiệu sản phẩm.',
            'brand_id.integer'     => 'Mã thương hiệu phải là số nguyên.',
            'brand_id.exists'      => 'Thương hiệu không tồn tại.',
            'name.required'        => 'Vui lòng nhập tên sản phẩm.',
            'name.max'             => 'Tên sản phẩm tối đa 150 ký tự.',
            'slug.required'        => 'Vui lòng nhập tên hoặc slug sản phẩm hợp lệ.',
            'slug.max'             => 'Slug sản phẩm tối đa 150 ký tự.',
            'slug.unique'          => 'Slug sản phẩm đã tồn tại, hãy đổi tên hoặc nhập slug khác.',
            'price.required'       => 'Vui lòng nhập giá sản phẩm.',
            'price.numeric'        => 'Giá sản phẩm phải là số.',
            'price.min'            => 'Giá sản phẩm không được âm.',
            'price.max'            => 'Giá sản phẩm vượt quá giới hạn cho phép.',
            'sale_price.numeric'   => 'Giá khuyến mãi phải là số.',
            'sale_price.min'       => 'Giá khuyến mãi không được âm.',
            'sale_price.lte'       => 'Giá khuyến mãi không được lớn hơn giá gốc.',
            'stock.integer'        => 'Số lượng tồn kho phải là số nguyên.',
            'stock.min'            => 'Số lượng tồn kho không được âm.',
            'material.max'         => 'Chất liệu tối đa 100 ký tự.',
            'gender.in'            => 'Giới tính chỉ nhận một trong các giá trị: nam, nu, unisex.',
            'thumbnail.image'      => 'File tải lên phải là hình ảnh.',
            'thumbnail.mimes'      => 'Ảnh chỉ hỗ trợ định dạng jpg, jpeg, png, webp.',
            'thumbnail.max'        => 'Ảnh đại diện tối đa 2MB (hoặc đường dẫn tối đa 255 ký tự).',
            'is_featured.boolean'  => 'Trạng thái nổi bật chỉ nhận 0 hoặc 1.',
            'status.boolean'       => 'Trạng thái chỉ nhận 0 hoặc 1.',
        ];
    }
}
