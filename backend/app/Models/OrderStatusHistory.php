<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderStatusHistory extends Model
{
    // Bảng order_status_histories chỉ lưu created_at, không có cột updated_at.
    public const UPDATED_AT = null;

    protected $fillable = [
        'order_id',
        'user_id',
        'from_status',
        'status',
        'actor_role',
        'note',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'order_id' => 'integer',
            'user_id' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    // Người thực hiện cập nhật trạng thái (khách hàng hoặc quản trị viên).
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function fromStatusLabel(): ?string
    {
        if (! $this->from_status) {
            return null;
        }

        return Order::STATUS_LABELS[$this->from_status] ?? (string) $this->from_status;
    }

    public function statusLabel(): string
    {
        return Order::STATUS_LABELS[$this->status] ?? (string) $this->status;
    }
}
