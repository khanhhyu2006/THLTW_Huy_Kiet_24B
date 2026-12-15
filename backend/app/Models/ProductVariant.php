<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductVariant extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'product_id',
        'color',
        'size',
        'sku',
        'price',
        'sale_price',
        'stock',
        'image_url',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'product_id' => 'integer',
            'price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'stock' => 'integer',
            'status' => 'integer',
        ];
    }

    // Lấy sản phẩm cha của biến thể.
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    // Lọc các biến thể đang mở bán (status = 1).
    public function scopeActive(Builder $query): void
    {
        $query->where('status', 1);
    }

    // Lấy đơn giá hiệu lực hiện tại (ưu tiên sale_price nếu > 0).
    public function effectivePrice(): float
    {
        $sale = $this->sale_price !== null ? (float) $this->sale_price : 0.0;

        return $sale > 0 ? $sale : (float) $this->price;
    }

    // Tạo nhãn hiển thị màu sắc / kích cỡ của biến thể.
    public function displayLabel(): ?string
    {
        $parts = array_values(array_filter(
            [$this->color, $this->size],
            fn (?string $value): bool => $value !== null && trim($value) !== ''
        ));

        return $parts !== [] ? implode(' / ', $parts) : null;
    }
}
