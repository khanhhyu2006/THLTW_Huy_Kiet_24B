<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    /**
     * Đồng bộ bản ghi giao dịch trong bảng payments theo trạng thái thanh toán hiện tại của đơn hàng.
     *
     * @param  array<string, mixed>|null  $payload
     */
    public function syncFromOrder(Order $order, ?string $transactionCode = null, ?array $payload = null): ?Payment
    {
        if (! Schema::hasTable('payments')) {
            return null;
        }

        $mappedStatus = $this->mapOrderPaymentStatus((string) $order->payment_status);

        $payment = Payment::query()
            ->where('order_id', $order->id)
            ->orderByDesc('id')
            ->lockForUpdate()
            ->first();

        if (! $payment) {
            $payment = new Payment([
                'order_id' => $order->id,
                'provider' => (string) ($order->payment_method ?: 'cod'),
            ]);
        }

        $payment->provider = (string) ($order->payment_method ?: $payment->provider ?: 'cod');
        $payment->amount = $order->total_amount;
        $payment->status = $mappedStatus;

        if ($transactionCode !== null) {
            $trimmedCode = trim($transactionCode);
            $payment->transaction_code = $trimmedCode !== '' ? $trimmedCode : null;
        }

        if ($payload !== null) {
            $payment->payload = $payload;
        }

        if ($mappedStatus === Payment::STATUS_PAID) {
            $payment->paid_at = $order->paid_at ?? $payment->paid_at ?? now();
        } elseif ($mappedStatus === Payment::STATUS_PENDING) {
            $payment->paid_at = null;
        }

        $payment->save();

        return $payment;
    }

    /**
     * Admin xác nhận hoặc cập nhật trạng thái thanh toán cho một đơn hàng,
     * đồng bộ cả orders.payment_status, payments.status và ghi lịch sử đơn hàng.
     *
     * @param  array<string, mixed>  $data
     * @return array{order: Order, payment: Payment}
     */
    public function confirmOrderPayment(Order $order, User $actor, array $data): array
    {
        if (! Schema::hasTable('payments')) {
            throw ValidationException::withMessages([
                'payment' => ['Hệ thống chưa có bảng payments để ghi nhận giao dịch.'],
            ]);
        }

        return DB::transaction(function () use ($order, $actor, $data): array {
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            $targetPaymentStatus = (string) ($data['payment_status'] ?? Order::PAYMENT_PAID);
            $previousPaymentStatus = (string) $lockedOrder->payment_status;

            if ($lockedOrder->order_status === Order::STATUS_CANCELLED && $targetPaymentStatus === Order::PAYMENT_PAID) {
                throw ValidationException::withMessages([
                    'payment_status' => ['Không thể xác nhận đã thanh toán cho đơn hàng đã bị hủy.'],
                ]);
            }

            $transactionCode = null;
            if (array_key_exists('transaction_code', $data)) {
                $rawCode = $data['transaction_code'] !== null ? trim((string) $data['transaction_code']) : '';
                $transactionCode = $rawCode !== '' ? $rawCode : null;
            }

            $existingPayment = Payment::query()
                ->where('order_id', $lockedOrder->id)
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if ($transactionCode !== null) {
                $duplicate = Payment::query()
                    ->where('transaction_code', $transactionCode)
                    ->when($existingPayment, fn ($q) => $q->whereKeyNot($existingPayment->id))
                    ->exists();

                if ($duplicate) {
                    throw ValidationException::withMessages([
                        'transaction_code' => ['Mã giao dịch này đã tồn tại ở một giao dịch thanh toán khác.'],
                    ]);
                }
            }

            $now = now();
            $lockedOrder->payment_status = $targetPaymentStatus;

            if ($targetPaymentStatus === Order::PAYMENT_PAID) {
                $lockedOrder->paid_at = $lockedOrder->paid_at ?? $now;
            } elseif ($targetPaymentStatus === Order::PAYMENT_UNPAID) {
                $lockedOrder->paid_at = null;
            }

            $lockedOrder->save();

            $payload = array_key_exists('payload', $data) && is_array($data['payload'])
                ? $data['payload']
                : null;

            $payment = $this->syncFromOrder($lockedOrder, $transactionCode, $payload);

            $note = isset($data['note']) && trim((string) $data['note']) !== ''
                ? trim((string) $data['note'])
                : null;

            if ($previousPaymentStatus !== $targetPaymentStatus || $note !== null) {
                $statusLabel = Order::PAYMENT_STATUS_LABELS[$targetPaymentStatus] ?? $targetPaymentStatus;
                $historyNote = $note ?? "Cập nhật trạng thái thanh toán: {$statusLabel}.";
                if ($transactionCode !== null && $note === null) {
                    $historyNote = "Cập nhật thanh toán: {$statusLabel} (Mã GD: {$transactionCode}).";
                }

                OrderStatusHistory::create([
                    'order_id' => $lockedOrder->id,
                    'user_id' => $actor->id,
                    'from_status' => $lockedOrder->order_status,
                    'status' => $lockedOrder->order_status,
                    'actor_role' => (string) ($actor->getAttribute('role') ?: 'admin'),
                    'note' => mb_substr($historyNote, 0, 255),
                    'created_at' => $now,
                ]);
            }

            return [
                'order' => $lockedOrder->fresh(),
                'payment' => $payment->fresh(),
            ];
        });
    }

    /**
     * Cập nhật giao dịch theo bản ghi Payment (dùng chung luồng đồng bộ với đơn hàng).
     *
     * @param  array<string, mixed>  $data
     * @return array{order: Order, payment: Payment}
     */
    public function updatePayment(Payment $payment, User $actor, array $data): array
    {
        $order = $payment->order()->firstOrFail();

        return $this->confirmOrderPayment($order, $actor, $data);
    }

    public function mapOrderPaymentStatus(string $orderPaymentStatus): string
    {
        return match ($orderPaymentStatus) {
            Order::PAYMENT_PAID => Payment::STATUS_PAID,
            Order::PAYMENT_REFUNDED => Payment::STATUS_REFUNDED,
            Order::PAYMENT_FAILED => Payment::STATUS_FAILED,
            default => Payment::STATUS_PENDING,
        };
    }
}
