<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class ProductResource extends JsonResource
{
    // Chọn các trường công khai, và mở rộng đầy đủ thông tin trên route quản trị.
    public function toArray(Request $request): array
    {
        $thumbnailUrl = null;
        if (! empty($this->thumbnail)) {
            $thumbnailUrl = str_starts_with($this->thumbnail, 'http')
                ? $this->thumbnail
                : Storage::disk('public')->url($this->thumbnail);
        }

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'price' => $this->price,
            $this->mergeWhen($request->is('api/admin/*'), [
                'sale_price' => $this->whenHas('sale_price'),
                'final_price' => $this->sale_price ?? $this->price,
                'thumbnail_url' => $thumbnailUrl,
                'category_id' => $this->category_id,
                'brand_id' => $this->brand_id,
                'material' => $this->whenHas('material'),
                'gender' => $this->whenHas('gender'),
                'stock' => $this->whenHas('stock'),
                'quantity' => $this->whenHas('stock'),
                'thumbnail' => $this->whenHas('thumbnail'),
                'description' => $this->whenHas('description'),
                'is_featured' => $this->whenHas('is_featured'),
                'status' => $this->status,
                'category' => new CategoryResource($this->whenLoaded('category')),
                'brand' => new BrandResource($this->whenLoaded('brand')),
                'created_at' => $this->created_at,
                'updated_at' => $this->updated_at,
                'deleted_at' => $this->deleted_at,
            ]),
        ];
    }
}
