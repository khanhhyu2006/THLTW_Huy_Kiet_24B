<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BrandResource extends JsonResource
{
    // Chọn các trường công khai, và mở rộng đầy đủ thông tin trên route quản trị.
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            $this->mergeWhen($request->is('api/admin/*'), [
                'logo' => $this->whenHas('logo'),
                'description' => $this->whenHas('description'),
                'sort_order' => $this->whenHas('sort_order'),
                'status' => $this->status,
                'products_count' => $this->whenCounted('products'),
                'created_at' => $this->created_at,
                'updated_at' => $this->updated_at,
            ]),
        ];
    }
}
