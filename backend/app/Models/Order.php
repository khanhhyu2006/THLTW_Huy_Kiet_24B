<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_SHIPPING = 'shipping';
    public const STATUS_DELIVERED = 'delivered';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_CONFIRMED,
        self::STATUS_SHIPPING,
        self::STATUS_DELIVERED,
        self::STATUS_COMPLETED,
        self::STATUS_CANCELLED,
    ];

    public const STATUS_LABELS = [
        self::STATUS_PENDING => 'Chờ xác nhận',
        self::STATUS_CONFIRMED => 'Đã xác nhận',
        self::STATUS_SHIPPING => 'Đang giao hàng',
        self::STATUS_DELIVERED => 'Đã giao hàng',
        self::STATUS_COMPLETED => 'Hoàn tất',
        self::STATUS_CANCELLED => 'Đã hủy',
    ];

    public const PAYMENT_UNPAID = 'unpaid';
    public const PAYMENT_PAID = 'paid';
    public const PAYMENT_REFUNDED = 'refunded';
    public const PAYMENT_FAILED = 'failed';

    public const PAYMENT_STATUSES = [
        self::PAYMENT_UNPAID,
        self::PAYMENT_PAID,
        self::PAYMENT_REFUNDED,
        self::PAYMENT_FAILED,
    ];

    public const PAYMENT_STATUS_LABELS = [
        self::PAYMENT_UNPAID => 'Chưa thanh toán',
        self::PAYMENT_PAID => 'Đã thanh toán',
        self::PAYMENT_REFUNDED => 'Đã hoàn tiền',
        self::PAYMENT_FAILED => 'Thanh toán thất bại',
    ];

    public const PAYMENT_METHOD_LABELS = [
        'cod' => 'Thanh toán khi nhận hàng (COD)',
        'vnpay' => 'VNPay',
        'momo' => 'MoMo',
        'bank_transfer' => 'Chuyển khoản ngân hàng',
    ];

    public const ALLOWED_TRANSITIONS = [
        self::STATUS_PENDING => [self::STATUS_CONFIRMED, self::STATUS_CANCELLED],
        self::STATUS_CONFIRMED => [self::STATUS_SHIPPING, self::STATUS_CANCELLED],
        self::STATUS_SHIPPING => [self::STATUS_DELIVERED, self::STATUS_COMPLETED, self::STATUS_CANCELLED],
        self::STATUS_DELIVERED => [self::STATUS_COMPLETED, self::STATUS_CANCELLED],
        self::STATUS_COMPLETED => [],
        self::STATUS_CANCELLED => [],
    ];

    protected $fillable = [
        'user_id',
        'voucher_id',
        'voucher_code',
        'order_code',
        'receiver_name',
        'receiver_phone',
        'receiver_email',
        'shipping_address',
        'subtotal',
        'shipping_fee',
        'discount_amount',
        'total_amount',
        'payment_method',
        'payment_status',
        'order_status',
        'shipping_provider',
        'tracking_code',
        'note',
        'cancel_reason',
        'cancelled_by',
        'cancelled_at',
        'paid_at',
        'shipped_at',
        'delivered_at',
        'completed_at',
    ];

    // Ép kiểu khóa ngoại, mốc thời gian và giữ các trường tiền tệ ở dạng số thập phân 2 chữ số.
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'voucher_id' => 'integer',
            'subtotal' => 'decimal:2',
            'shipping_fee' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'cancelled_by' => 'integer',
            'cancelled_at' => 'datetime',
            'paid_at' => 'datetime',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    // Khách hàng đặt đơn (có thể null nếu khách vãng lai).
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Người thực hiện hủy đơn hàng.
    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    // Mã giảm giá đã áp dụng cho đơn hàng.
    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }

    // Danh sách sản phẩm chi tiết trong đơn hàng.
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('id');
    }

    // Lịch sử thay đổi trạng thái đơn hàng theo trình tự thời gian.
    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)
            ->orderBy('created_at')
            ->orderBy('id');
    }

    // Danh sách giao dịch thanh toán của đơn hàng (mới nhất trước).
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderByDesc('id');
    }

    // Giao dịch thanh toán mới nhất của đơn hàng.
    public function latestPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    // Lọc đơn hàng theo trạng thái chỉ định.
    public function scopeStatus(Builder $query, string $status): void
    {
        $query->where('order_status', $status);
    }

    // Lọc danh sách đơn hàng đã hủy.
    public function scopeCancelled(Builder $query): void
    {
        $query->where('order_status', self::STATUS_CANCELLED);
    }

    // Kiểm tra trạng thái hiện tại có được phép chuyển sang trạng thái mới hay không.
    public function canTransitionTo(string $newStatus): bool
    {
        return in_array($newStatus, $this->allowedNextStatuses(), true);
    }

    /**
     * Danh sách trạng thái tiếp theo hợp lệ từ trạng thái hiện tại.
     *
     * @return list<string>
     */
    public function allowedNextStatuses(): array
    {
        return self::ALLOWED_TRANSITIONS[$this->order_status] ?? [];
    }

    public function isCancellableByAdmin(): bool
    {
        return in_array($this->order_status, [
            self::STATUS_PENDING,
            self::STATUS_CONFIRMED,
            self::STATUS_SHIPPING,
            self::STATUS_DELIVERED,
        ], true);
    }

    public function isCancellableByCustomer(): bool
    {
        return $this->order_status === self::STATUS_PENDING;
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->order_status] ?? (string) $this->order_status;
    }

    public function paymentStatusLabel(): string
    {
        return self::PAYMENT_STATUS_LABELS[$this->payment_status] ?? (string) $this->payment_status;
    }

    public function paymentMethodLabel(): string
    {
        return self::PAYMENT_METHOD_LABELS[$this->payment_method] ?? (string) $this->payment_method;
    }
}
