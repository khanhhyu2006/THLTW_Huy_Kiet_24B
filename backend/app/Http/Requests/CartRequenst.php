<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CartRequenst extends FormRequest
{
    // Cho phép người dùng đã đăng nhập gọi endpoint; xác thực qua middleware auth:sanctum.
    public function authorize(): bool
    {
        return true;
    }

  
    public function rules(): array
    {
        return [];
    }
}
