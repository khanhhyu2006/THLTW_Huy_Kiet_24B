<?php

namespace App\Http\Resources;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderItemResource extends JsonResource
{
    // Trả về đầy đủ 14 cột của bảng order_items cùng thông tin đơn, sản phẩm và biến thể đi kèm.
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'product_id' => $this->product_id,
            'product_variant_id' => $this->product_variant_id,
            'product_name' => $this->product_name,
            'product_thumbnail' => $this->product_thumbnail,
            'variant_sku' => $this->variant_sku,
            'variant_label' => $this->variant_label,
            'quantity' => $this->quantity,
            'original_price' => $this->original_price,
            'unit_price' => $this->unit_price,
            'line_total' => $this->line_total,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'order' => $this->whenLoaded('order', function () {
                if (! $this->order) {
                    return null;
                }

                return [
                    'id' => $this->order->id,
                    'order_code' => $this->order->order_code,
                    'order_status' => $this->order->order_status,
                    'order_status_label' => Order::STATUS_LABELS[$this->order->order_status] ?? $this->order->order_status,
                    'payment_status' => $this->order->payment_status,
                    'receiver_name' => $this->order->receiver_name,
                    'total_amount' => $this->order->total_amount,
                    'created_at' => $this->order->created_at,
                ];
            }),
            'product' => $this->whenLoaded('product', function () {
                if (! $this->product) {
                    return null;
                }

                return [
                    'id' => $this->product->id,
                    'name' => $this->product->name,
                    'slug' => $this->product->slug,
                    'sku' => $this->product->getAttribute('sku'),
                    'thumbnail' => $this->product->getAttribute('thumbnail'),
                    'price' => $this->product->price,
                    'sale_price' => $this->product->getAttribute('sale_price'),
                    'stock' => $this->product->getAttribute('stock'),
                    'status' => $this->product->status,
                    'deleted_at' => $this->product->getAttribute('deleted_at'),
                ];
            }),
            'variant' => $this->whenLoaded('variant', function () {
                if (! $this->variant) {
                    return null;
                }

                return [
                    'id' => $this->variant->id,
                    'product_id' => $this->variant->product_id,
                    'color' => $this->variant->color,
                    'size' => $this->variant->size,
                    'sku' => $this->variant->sku,
                    'price' => $this->variant->price,
                    'sale_price' => $this->variant->sale_price,
                    'stock' => $this->variant->stock,
                    'image_url' => $this->variant->image_url,
                    'status' => $this->variant->status,
                ];
            }),
        ];
    }
}
