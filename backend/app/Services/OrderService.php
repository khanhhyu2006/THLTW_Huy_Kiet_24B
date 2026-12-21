<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class OrderService
{
    /**
     * Cập nhật trạng thái đơn hàng (hoặc thông tin thanh toán/vận chuyển) kèm ghi nhận lịch sử.
     */
    public function updateStatus(
        Order $order,
        string $newStatus,
        User $actor,
        ?string $note = null,
        ?string $paymentStatus = null,
        ?string $cancelReason = null,
        ?string $shippingProvider = null,
        ?string $trackingCode = null
    ): Order {
        return DB::transaction(function () use (
            $order,
            $newStatus,
            $actor,
            $note,
            $paymentStatus,
            $cancelReason,
            $shippingProvider,
            $trackingCode
        ): Order {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($newStatus === Order::STATUS_CANCELLED) {
                return $this->cancelLockedOrder(
                    $lockedOrder,
                    $actor,
                    $cancelReason ?: $note,
                    $note,
                    true,
                    $paymentStatus
                );
            }

            $previousStatus = (string) $lockedOrder->order_status;

            if ($previousStatus === $newStatus) {
                $changed = false;

                if ($paymentStatus !== null && $paymentStatus !== $lockedOrder->payment_status) {
                    $lockedOrder->payment_status = $paymentStatus;
                    if ($paymentStatus === Order::PAYMENT_PAID && $lockedOrder->paid_at === null) {
                        $lockedOrder->paid_at = now();
                    }
                    $changed = true;
                }

                if ($shippingProvider !== null && $shippingProvider !== $lockedOrder->shipping_provider) {
                    $lockedOrder->shipping_provider = $shippingProvider;
                    $changed = true;
                }

                if ($trackingCode !== null && $trackingCode !== $lockedOrder->tracking_code) {
                    $lockedOrder->tracking_code = $trackingCode;
                    $changed = true;
                }

                if ($changed) {
                    $lockedOrder->save();
                    app(PaymentService::class)->syncFromOrder($lockedOrder);

                    return $lockedOrder->fresh();
                }

                throw ValidationException::withMessages([
                    'order_status' => ['Đơn hàng đang ở trạng thái này.'],
                ]);
            }

            if (! $lockedOrder->canTransitionTo($newStatus)) {
                $targetLabel = Order::STATUS_LABELS[$newStatus] ?? $newStatus;

                throw ValidationException::withMessages([
                    'order_status' => [
                        "Không thể chuyển trạng thái từ \"{$lockedOrder->statusLabel()}\" sang \"{$targetLabel}\".",
                    ],
                ]);
            }

            $lockedOrder->order_status = $newStatus;

            if ($shippingProvider !== null) {
                $lockedOrder->shipping_provider = $shippingProvider;
            }
            if ($trackingCode !== null) {
                $lockedOrder->tracking_code = $trackingCode;
            }

            $now = now();

            if ($newStatus === Order::STATUS_SHIPPING && $lockedOrder->shipped_at === null) {
                $lockedOrder->shipped_at = $now;
            } elseif ($newStatus === Order::STATUS_DELIVERED && $lockedOrder->delivered_at === null) {
                $lockedOrder->delivered_at = $now;
            } elseif ($newStatus === Order::STATUS_COMPLETED) {
                if ($lockedOrder->delivered_at === null) {
                    $lockedOrder->delivered_at = $now;
                }
                if ($lockedOrder->completed_at === null) {
                    $lockedOrder->completed_at = $now;
                }
            }

            if ($paymentStatus !== null) {
                $lockedOrder->payment_status = $paymentStatus;
            } elseif (
                $newStatus === Order::STATUS_COMPLETED
                && $lockedOrder->payment_method === 'cod'
                && $lockedOrder->payment_status === Order::PAYMENT_UNPAID
            ) {
                // Đơn COD khi giao hàng hoàn tất mặc định chuyển sang đã thanh toán.
                $lockedOrder->payment_status = Order::PAYMENT_PAID;
            }

            if ($lockedOrder->payment_status === Order::PAYMENT_PAID && $lockedOrder->paid_at === null) {
                $lockedOrder->paid_at = $now;
            }

            $lockedOrder->save();
            app(PaymentService::class)->syncFromOrder($lockedOrder);

            $historyNote = ($note !== null && trim($note) !== '')
                ? trim($note)
                : $this->defaultStatusNote($newStatus);

            OrderStatusHistory::create([
                'order_id' => $lockedOrder->id,
                'user_id' => $actor->id,
                'from_status' => $previousStatus,
                'status' => $newStatus,
                'actor_role' => (string) ($actor->getAttribute('role') ?: 'admin'),
                'note' => mb_substr($historyNote, 0, 255),
                'created_at' => $now,
            ]);

            return $lockedOrder->fresh();
        });
    }

    /**
     * Hủy đơn hàng, hoàn tồn kho sản phẩm/biến thể, hoàn lượt mã giảm giá và ghi lịch sử.
     */
    public function cancelOrder(
        Order $order,
        User $actor,
        ?string $cancelReason = null,
        ?string $note = null,
        bool $byAdmin = true
    ): Order {
        return DB::transaction(function () use ($order, $actor, $cancelReason, $note, $byAdmin): Order {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            return $this->cancelLockedOrder($lockedOrder, $actor, $cancelReason, $note, $byAdmin);
        });
    }

    private function cancelLockedOrder(
        Order $lockedOrder,
        User $actor,
        ?string $cancelReason = null,
        ?string $note = null,
        bool $byAdmin = true,
        ?string $paymentStatus = null
    ): Order {
        $previousStatus = (string) $lockedOrder->order_status;

        if ($previousStatus === Order::STATUS_CANCELLED) {
            throw ValidationException::withMessages([
                'order_status' => ['Đơn hàng này đã được hủy trước đó.'],
            ]);
        }

        if ($previousStatus === Order::STATUS_COMPLETED) {
            throw ValidationException::withMessages([
                'order_status' => ['Không thể hủy đơn hàng đã hoàn tất.'],
            ]);
        }

        if (! $byAdmin && ! $lockedOrder->isCancellableByCustomer()) {
            throw ValidationException::withMessages([
                'order_status' => ['Chỉ có thể hủy đơn hàng khi đang ở trạng thái Chờ xác nhận.'],
            ]);
        }

        // Hoàn lại tồn kho và số lượng đã bán cho từng dòng sản phẩm trong đơn.
        $items = $lockedOrder->items()->get();
        $hasVariantsTable = Schema::hasTable('product_variants');
        $hasProductStock = Schema::hasColumn('products', 'stock');
        $hasProductSoldCount = Schema::hasColumn('products', 'sold_count');

        foreach ($items as $item) {
            $quantity = (int) $item->quantity;

            if ($item->product_variant_id && $hasVariantsTable) {
                $variant = ProductVariant::whereKey($item->product_variant_id)->lockForUpdate()->first();
                if ($variant) {
                    $variant->stock = (int) $variant->stock + $quantity;
                    $variant->save();
                }
            }

            $product = Product::withTrashed()->whereKey($item->product_id)->lockForUpdate()->first();
            if ($product) {
                if ($hasProductStock) {
                    $product->stock = (int) $product->stock + $quantity;
                }
                if ($hasProductSoldCount) {
                    $product->sold_count = max(0, (int) $product->sold_count - $quantity);
                }
                $product->save();
            }
        }

        // Hoàn lại lượt sử dụng voucher nếu đơn hàng có áp dụng mã khuyến mãi.
        if ($lockedOrder->voucher_id && Schema::hasTable('vouchers')) {
            $voucher = Voucher::whereKey($lockedOrder->voucher_id)->lockForUpdate()->first();
            if ($voucher) {
                $voucher->used_count = max(0, (int) $voucher->used_count - 1);
                $voucher->save();
            }
        }

        // Xóa lượt sử dụng voucher theo user để khách có thể dùng lại mã nếu đơn bị hủy.
        if (Schema::hasTable('voucher_usages')) {
            DB::table('voucher_usages')->where('order_id', $lockedOrder->id)->delete();
        }

        $now = now();
        $defaultReason = $byAdmin ? 'Quản trị viên hủy đơn hàng.' : 'Khách hàng hủy đơn hàng.';
        $resolvedReason = ($cancelReason !== null && trim($cancelReason) !== '')
            ? trim($cancelReason)
            : (($note !== null && trim($note) !== '') ? trim($note) : $defaultReason);

        $lockedOrder->order_status = Order::STATUS_CANCELLED;
        $lockedOrder->cancel_reason = mb_substr($resolvedReason, 0, 255);
        $lockedOrder->cancelled_by = $actor->id;
        $lockedOrder->cancelled_at = $now;

        if ($paymentStatus !== null) {
            $lockedOrder->payment_status = $paymentStatus;
        } elseif ($lockedOrder->payment_status === Order::PAYMENT_PAID) {
            $lockedOrder->payment_status = Order::PAYMENT_REFUNDED;
        }

        $lockedOrder->save();
        app(PaymentService::class)->syncFromOrder($lockedOrder);

        $historyNote = ($note !== null && trim($note) !== '')
            ? trim($note)
            : "Đã hủy đơn hàng. Lý do: {$resolvedReason}";

        $actorRole = (string) ($actor->getAttribute('role') ?: ($byAdmin ? 'admin' : 'customer'));

        OrderStatusHistory::create([
            'order_id' => $lockedOrder->id,
            'user_id' => $actor->id,
            'from_status' => $previousStatus,
            'status' => Order::STATUS_CANCELLED,
            'actor_role' => $actorRole,
            'note' => mb_substr($historyNote, 0, 255),
            'created_at' => $now,
        ]);

        return $lockedOrder->fresh();
    }

    private function defaultStatusNote(string $status): string
    {
        return match ($status) {
            Order::STATUS_CONFIRMED => 'Quản trị viên đã xác nhận đơn hàng.',
            Order::STATUS_SHIPPING => 'Đơn hàng đã bàn giao cho đơn vị vận chuyển.',
            Order::STATUS_DELIVERED => 'Đơn hàng đã được giao đến khách hàng.',
            Order::STATUS_COMPLETED => 'Giao hàng thành công và hoàn tất đơn hàng.',
            Order::STATUS_CANCELLED => 'Đơn hàng đã được hủy.',
            default => 'Cập nhật trạng thái đơn hàng.',
        };
    }
}
