<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id',
        'product_id',
        'product_variant_id',
        'product_name',
        'product_thumbnail',
        'variant_sku',
        'variant_label',
        'quantity',
        'original_price',
        'unit_price',
        'line_total',
    ];

    protected function casts(): array
    {
        return [
            'order_id' => 'integer',
            'product_id' => 'integer',
            'product_variant_id' => 'integer',
            'quantity' => 'integer',
            'original_price' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'line_total' => 'decimal:2',
        ];
    }

    // Đơn hàng cha chứa dòng sản phẩm này.
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    // Sản phẩm gốc được đặt mua.
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    // Biến thể màu/size của sản phẩm (nếu có).
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }
}
