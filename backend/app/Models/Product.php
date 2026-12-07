<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'category_id',
        'brand_id',
        'name',
        'slug',
        'material',
        'gender',
        'price',
        'sale_price',
        'stock',
        'thumbnail',
        'description',
        'is_featured',
        'status',
    ];

    // Ép kiểu khóa ngoại, trạng thái và giữ giá tiền ở dạng chuỗi thập phân có hai chữ số.
    protected function casts(): array
    {
        return [
            'category_id' => 'integer',
            'brand_id' => 'integer',
            'price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'stock' => 'integer',
            'is_featured' => 'integer',
            'status' => 'integer',
        ];
    }

    // Lấy danh mục của sản phẩm.
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    // Lấy thương hiệu của sản phẩm.
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    // Lọc sản phẩm có status = 1.
    public function scopeActive(Builder $query): void
    {
        $query->where('status', 1);
    }
}
