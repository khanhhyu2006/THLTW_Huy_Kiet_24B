<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cart extends Model
{
    protected $fillable = [
        'user_id',
        'session_token',
        'voucher_id',
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'voucher_id' => 'integer',
        ];
    }

    // Lấy chủ sở hữu giỏ hàng.
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Lấy danh sách các dòng sản phẩm trong giỏ theo thứ tự thêm vào.
    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class)->orderBy('id');
    }
}
