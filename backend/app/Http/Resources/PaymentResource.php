<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    /**
     * Chuẩn hóa dữ liệu JSON cho một giao dịch thanh toán.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'provider' => $this->provider,
            'provider_label' => $this->providerLabel(),
            'transaction_code' => $this->transaction_code,
            'amount' => $this->amount,
            'status' => $this->status,
            'status_label' => $this->statusLabel(),
            'payload' => $this->payload,
            'paid_at' => $this->paid_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'order' => $this->whenLoaded('order', function () {
                if (! $this->order) {
                    return null;
                }

                return [
                    'id' => $this->order->id,
                    'order_code' => $this->order->order_code,
                    'user_id' => $this->order->user_id,
                    'receiver_name' => $this->order->receiver_name,
                    'receiver_phone' => $this->order->receiver_phone,
                    'total_amount' => $this->order->total_amount,
                    'payment_method' => $this->order->payment_method,
                    'payment_status' => $this->order->payment_status,
                    'order_status' => $this->order->order_status,
                    'order_status_label' => $this->order->statusLabel(),
                ];
            }),
        ];
    }
}
