<?php

namespace App\Http\Resources;

use App\Services\CartService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CartResource extends JsonResource
{
    /**
     * Chuẩn hóa dữ liệu JSON gọn phẳng cho giỏ hàng.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $summary = $this->getAttribute('cart_summary');

        if (! is_array($summary)) {
            app(CartService::class)->hydrateCart($this->resource);
            $summary = $this->getAttribute('cart_summary');
        }

        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'items' => CartItemResource::collection($this->items),
            'total_items' => $summary['total_items'] ?? 0,
            'total_quantity' => $summary['total_quantity'] ?? 0,
            'total_amount' => $summary['total_amount'] ?? '0.00',
        ];
    }
}
