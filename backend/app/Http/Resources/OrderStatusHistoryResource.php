<?php

namespace App\Http\Resources;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderStatusHistoryResource extends JsonResource
{
    // Trả về đầy đủ 8 cột của bảng order_status_histories kèm nhãn và thông tin người thực hiện.
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'user_id' => $this->user_id,
            'from_status' => $this->from_status,
            'from_status_label' => $this->from_status
                ? (Order::STATUS_LABELS[$this->from_status] ?? $this->from_status)
                : null,
            'status' => $this->status,
            'status_label' => Order::STATUS_LABELS[$this->status] ?? $this->status,
            'actor_role' => $this->actor_role,
            'note' => $this->note,
            'created_at' => $this->created_at,
            'order' => $this->whenLoaded('order', function () {
                if (! $this->order) {
                    return null;
                }

                return [
                    'id' => $this->order->id,
                    'order_code' => $this->order->order_code,
                    'order_status' => $this->order->order_status,
                    'receiver_name' => $this->order->receiver_name,
                ];
            }),
            'user' => $this->whenLoaded('user', function () {
                if (! $this->user) {
                    return null;
                }

                return [
                    'id' => $this->user->id,
                    'name' => $this->user->name,
                    'email' => $this->user->email,
                    'role' => $this->user->getAttribute('role'),
                ];
            }),
        ];
    }
}
