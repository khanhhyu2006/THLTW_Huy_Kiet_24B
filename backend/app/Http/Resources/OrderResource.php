<?php

namespace App\Http\Resources;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    // Trả về toàn bộ 28 cột của bảng orders cùng nhãn hiển thị và dữ liệu liên kết.
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'voucher_id' => $this->voucher_id,
            'voucher_code' => $this->voucher_code,
            'order_code' => $this->order_code,
            'receiver_name' => $this->receiver_name,
            'receiver_phone' => $this->receiver_phone,
            'receiver_email' => $this->receiver_email,
            'shipping_address' => $this->shipping_address,
            'subtotal' => $this->subtotal,
            'shipping_fee' => $this->shipping_fee,
            'discount_amount' => $this->discount_amount,
            'total_amount' => $this->total_amount,
            'payment_method' => $this->payment_method,
            'payment_method_label' => Order::PAYMENT_METHOD_LABELS[$this->payment_method] ?? $this->payment_method,
            'payment_status' => $this->payment_status,
            'payment_status_label' => Order::PAYMENT_STATUS_LABELS[$this->payment_status] ?? $this->payment_status,
            'order_status' => $this->order_status,
            'order_status_label' => Order::STATUS_LABELS[$this->order_status] ?? $this->order_status,
            'allowed_next_statuses' => $this->allowedNextStatuses(),
            'shipping_provider' => $this->shipping_provider,
            'tracking_code' => $this->tracking_code,
            'note' => $this->note,
            'cancel_reason' => $this->cancel_reason,
            'cancelled_by' => $this->cancelled_by,
            'cancelled_at' => $this->cancelled_at,
            'paid_at' => $this->paid_at,
            'shipped_at' => $this->shipped_at,
            'delivered_at' => $this->delivered_at,
            'completed_at' => $this->completed_at,
            'items_count' => $this->when(
                $this->getAttribute('items_count') !== null || $this->relationLoaded('items'),
                fn (): int => $this->getAttribute('items_count') !== null
                    ? (int) $this->getAttribute('items_count')
                    : $this->items->count()
            ),
            'total_quantity' => $this->whenLoaded(
                'items',
                fn (): int => (int) $this->items->sum('quantity')
            ),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'user' => $this->whenLoaded('user', function () {
                if (! $this->user) {
                    return null;
                }

                return [
                    'id' => $this->user->id,
                    'name' => $this->user->name,
                    'email' => $this->user->email,
                    'phone' => $this->user->getAttribute('phone'),
                    'address' => $this->user->getAttribute('address'),
                    'role' => $this->user->getAttribute('role'),
                    'status' => $this->user->getAttribute('status'),
                ];
            }),
            'cancelled_by_user' => $this->whenLoaded('cancelledBy', function () {
                if (! $this->cancelledBy) {
                    return null;
                }

                return [
                    'id' => $this->cancelledBy->id,
                    'name' => $this->cancelledBy->name,
                    'email' => $this->cancelledBy->email,
                    'role' => $this->cancelledBy->getAttribute('role'),
                ];
            }),
            'voucher' => $this->whenLoaded('voucher', function () {
                if (! $this->voucher) {
                    return null;
                }

                return [
                    'id' => $this->voucher->id,
                    'code' => $this->voucher->code,
                    'name' => $this->voucher->name,
                    'discount_type' => $this->voucher->discount_type,
                    'discount_value' => $this->voucher->discount_value,
                    'max_discount' => $this->voucher->max_discount,
                    'min_order_value' => $this->voucher->min_order_value,
                ];
            }),
            'items' => OrderItemResource::collection($this->whenLoaded('items')),
            'status_histories' => OrderStatusHistoryResource::collection($this->whenLoaded('statusHistories')),
            'payment' => new PaymentResource($this->whenLoaded('latestPayment')),
            'payments' => PaymentResource::collection($this->whenLoaded('payments')),
        ];
    }
}
