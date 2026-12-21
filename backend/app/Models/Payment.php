<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_PAID = 'paid';

    public const STATUS_FAILED = 'failed';

    public const STATUS_REFUNDED = 'refunded';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_PAID,
        self::STATUS_FAILED,
        self::STATUS_REFUNDED,
    ];

    public const STATUS_LABELS = [
        self::STATUS_PENDING => 'Chờ thanh toán',
        self::STATUS_PAID => 'Đã thanh toán',
        self::STATUS_FAILED => 'Thanh toán thất bại',
        self::STATUS_REFUNDED => 'Đã hoàn tiền',
    ];

    protected $fillable = [
        'order_id',
        'provider',
        'transaction_code',
        'amount',
        'status',
        'payload',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'order_id' => 'integer',
            'amount' => 'decimal:2',
            'payload' => 'array',
            'paid_at' => 'datetime',
        ];
    }

    // Đơn hàng tương ứng với giao dịch thanh toán này.
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? (string) $this->status;
    }

    public function providerLabel(): string
    {
        return Order::PAYMENT_METHOD_LABELS[$this->provider] ?? (string) $this->provider;
    }
}
