<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Brand extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'logo',
        'description',
        'sort_order',
        'status',
    ];

    // Ép kiểu dữ liệu khi đọc từ CSDL.
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'status' => 'integer',
        ];
    }

    // Lấy các sản phẩm thuộc thương hiệu hiện tại.
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    // Lọc thương hiệu có status = 1.
    public function scopeActive(Builder $query): void
    {
        $query->where('status', 1);
    }
}
