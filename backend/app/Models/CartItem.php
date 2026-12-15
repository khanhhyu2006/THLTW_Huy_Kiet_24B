<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartItem extends Model
{
    protected $fillable = [
        'cart_id',
        'product_id',
        'product_variant_id',
        'variant_key',
        'quantity',
        'is_selected',
    ];

    protected function casts(): array
    {
        return [
            'cart_id' => 'integer',
            'product_id' => 'integer',
            'product_variant_id' => 'integer',
            'variant_key' => 'integer',
            'quantity' => 'integer',
            'is_selected' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Luôn đồng bộ variant_key để ràng buộc UNIQUE(cart_id, product_id, variant_key) hoạt động đúng cả khi product_variant_id IS NULL.
        static::saving(function (CartItem $item): void {
            $item->variant_key = $item->product_variant_id ?? 0;
        });
    }

    // Lấy giỏ hàng chứa dòng sản phẩm này.
    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    // Lấy sản phẩm tương ứng.
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    // Lấy biến thể sản phẩm (nếu có).
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }
}
