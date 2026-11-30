<?php

namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
class categoryRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;// quyen admin cho middleware kiem tra
    }
    // 
    public function prepareForValidation()
    {
        $this->merge([
            'slug' => Str::slug($this->input('name')),
        ]);
    }

    // 
    public function rules(): array
    {
        $id = $this->route('category')?->id;
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', Rule::unique('categories', 'slug')->ignore($id)],
            'parent_id' => ['nullable', 'exists:categories,id',Rule::notIn([$id])], 
            'image' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'is_featured' => ['nullable', 'boolean'],
            'status' => ['nullable', 'boolean'],
        ];
    }
    // thong bao loi tu dong
    public function messages(): array
    {
        return [
            'name.required' => 'Tên danh mục là bắt buộc.',
            'name.string' => 'Tên danh mục phải là một chuỗi.',
            'name.max' => 'Tên danh mục không được vượt quá 255 ký tự.',
            'slug.required' => 'Slug là bắt buộc.',
            'slug.string' => 'Slug phải là một chuỗi.',
            'slug.max' => 'Slug không được vượt quá 255 ký tự.',
            'slug.unique' => 'Slug đã tồn tại.',
            'parent_id.exists' => 'Danh mục cha không tồn tại.',
            'image.string' => 'Đường dẫn hình ảnh phải là một chuỗi.',
            'image.max' => 'Đường dẫn hình ảnh không được vượt quá 255 ký tự.',
            'description.string' => 'Mô tả phải là một chuỗi.',
            'is_featured.boolean' => 'Trường nổi bật phải là giá trị boolean.',
            'status.boolean' => 'Trường trạng thái phải là giá trị boolean.',
        ];  
    }
   
}
