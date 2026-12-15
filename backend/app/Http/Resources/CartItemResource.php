<?php

namespace App\Http\Resources;

use App\Services\CartService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CartItemResource extends JsonResource
{
    /**
     * Chuẩn hóa dữ liệu JSON cho từng dòng giỏ hàng kèm đầy đủ thông tin sản phẩm.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $computed = $this->getAttribute('cart_computed');

        if (! is_array($computed)) {
            if ($this->cart) {
                app(CartService::class)->hydrateCart($this->cart);
                $computed = $this->getAttribute('cart_computed');
            }
        }

        return [
            'id' => $this->id,
            'product_id' => $this->product_id,
            'product_variant_id' => $this->product_variant_id,
            'name' => $computed['name'] ?? null,
            'slug' => $computed['slug'] ?? null,
            'thumbnail' => $computed['thumbnail'] ?? null,
            'original_price' => $computed['original_price'] ?? '0.00',
            'sale_price' => $computed['sale_price'] ?? null,
            'unit_price' => $computed['unit_price'] ?? '0.00',
            'quantity' => (int) $this->quantity,
            'line_total' => $computed['line_total'] ?? '0.00',
            'stock_available' => $computed['stock_available'] ?? 0,
            'is_available' => $computed['is_available'] ?? false,
            'warning' => $computed['warning'] ?? null,
            'product' => $computed['product'] ?? null,
            'variant' => $computed['variant'] ?? null,
        ];
    }
}
