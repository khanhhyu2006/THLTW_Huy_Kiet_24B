<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CancelOrderRequest;
use App\Http\Requests\UpdateOrderStatusRequest;
use App\Http\Resources\OrderItemResource;
use App\Http\Resources\OrderResource;
use App\Http\Resources\OrderStatusHistoryResource;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Services\OrderService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class OrderController extends Controller
{
    // GET /api/admin/orders?page=&per_page=&keyword=&order_status=&payment_status=&payment_method=&user_id=&from_date=&to_date=&sort=&all=
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = $this->applyOrderFilters($this->baseOrderQuery(), $request);
        $this->applyOrderSorting($query, $request);

        return $this->respondOrders($request, $query)
            ->additional([
                'summary' => $this->buildStatusSummary(),
            ]);
    }

    // GET /api/admin/orders/cancelled
    public function cancelled(Request $request): AnonymousResourceCollection
    {
        $query = $this->applyOrderFilters($this->baseOrderQuery()->cancelled(), $request)
            ->orderByDesc('cancelled_at')
            ->orderByDesc('updated_at')
            ->orderByDesc('id');

        return $this->respondOrders($request, $query);
    }

    // GET /api/admin/orders/{order}
    public function show(Order $order): OrderResource
    {
        $order->load($this->fullRelations())->loadCount('items');

        return new OrderResource($order);
    }

    // GET /api/admin/orders/code/{orderCode}
    public function showByCode(string $orderCode): OrderResource
    {
        $order = $this->baseOrderQuery()
            ->where('order_code', $orderCode)
            ->firstOrFail();

        return new OrderResource($order);
    }

    // GET /api/admin/orders/{order}/items
    public function items(Order $order): AnonymousResourceCollection
    {
        $items = $order->items()
            ->with([
                'product' => fn ($q) => $q->withTrashed(),
                'variant',
            ])
            ->get();

        return OrderItemResource::collection($items)->additional([
            'order' => $this->orderMiniSummary($order),
        ]);
    }

    // GET /api/admin/order-items?order_id=&product_id=&order_status=&keyword=&per_page=&all=
    public function allItems(Request $request): AnonymousResourceCollection
    {
        $query = OrderItem::with([
            'order',
            'product' => fn ($q) => $q->withTrashed(),
            'variant',
        ])
            ->when($request->filled('order_id'), fn ($q) => $q->where('order_id', $request->integer('order_id')))
            ->when($request->filled('product_id'), fn ($q) => $q->where('product_id', $request->integer('product_id')))
            ->when($request->filled('order_status'), function ($q) use ($request): void {
                $status = (string) $request->input('order_status');
                $q->whereHas('order', fn ($oq) => $oq->where('order_status', $status));
            })
            ->when($request->filled('keyword'), function ($q) use ($request): void {
                $kw = '%' . trim((string) $request->input('keyword')) . '%';
                $q->where(function ($sub) use ($kw): void {
                    $sub->where('product_name', 'like', $kw)
                        ->orWhere('variant_sku', 'like', $kw)
                        ->orWhere('variant_label', 'like', $kw)
                        ->orWhereHas('order', fn ($oq) => $oq->where('order_code', 'like', $kw));
                });
            })
            ->orderByDesc('id');

        if ($request->boolean('all')) {
            return OrderItemResource::collection($query->get());
        }

        $perPage = $this->resolvePerPage($request, 15);

        return OrderItemResource::collection($query->paginate($perPage)->withQueryString());
    }

    // GET /api/admin/order-items/{orderItem}
    public function showItem(OrderItem $orderItem): OrderItemResource
    {
        $orderItem->load([
            'order',
            'product' => fn ($q) => $q->withTrashed(),
            'variant',
        ]);

        return new OrderItemResource($orderItem);
    }

    // GET /api/admin/orders/{order}/histories
    public function histories(Order $order): AnonymousResourceCollection
    {
        $histories = $order->statusHistories()
            ->with('user')
            ->get();

        return OrderStatusHistoryResource::collection($histories)->additional([
            'order' => $this->orderMiniSummary($order),
        ]);
    }

    // GET /api/admin/order-status-histories?order_id=&from_status=&status=&actor_role=&user_id=&keyword=&per_page=&all=
    public function allHistories(Request $request): AnonymousResourceCollection
    {
        $query = OrderStatusHistory::with(['order', 'user'])
            ->when($request->filled('order_id'), fn ($q) => $q->where('order_id', $request->integer('order_id')))
            ->when($request->filled('from_status'), fn ($q) => $q->where('from_status', (string) $request->input('from_status')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', (string) $request->input('status')))
            ->when($request->filled('actor_role'), fn ($q) => $q->where('actor_role', (string) $request->input('actor_role')))
            ->when($request->filled('user_id'), fn ($q) => $q->where('user_id', $request->integer('user_id')))
            ->when($request->filled('keyword'), function ($q) use ($request): void {
                $kw = '%' . trim((string) $request->input('keyword')) . '%';
                $q->where(function ($sub) use ($kw): void {
                    $sub->where('note', 'like', $kw)
                        ->orWhereHas('order', fn ($oq) => $oq->where('order_code', 'like', $kw));
                });
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($request->boolean('all')) {
            return OrderStatusHistoryResource::collection($query->get());
        }

        $perPage = $this->resolvePerPage($request, 20);

        return OrderStatusHistoryResource::collection($query->paginate($perPage)->withQueryString());
    }

    // PUT/PATCH /api/admin/orders/{order}/status (hoặc PUT/PATCH /api/admin/orders/{order})
    public function updateStatus(
        UpdateOrderStatusRequest $request,
        Order $order,
        OrderService $orderService
    ): OrderResource {
        $validated = $request->validated();

        $updatedOrder = $orderService->updateStatus(
            order: $order,
            newStatus: (string) $validated['order_status'],
            actor: $request->user(),
            note: $validated['note'] ?? null,
            paymentStatus: $validated['payment_status'] ?? null,
            cancelReason: $validated['cancel_reason'] ?? null,
            shippingProvider: $validated['shipping_provider'] ?? null,
            trackingCode: $validated['tracking_code'] ?? null,
        );

        $updatedOrder->load($this->fullRelations())->loadCount('items');

        return (new OrderResource($updatedOrder))
            ->additional(['message' => 'Cập nhật trạng thái đơn hàng thành công.']);
    }

    // POST/PATCH /api/admin/orders/{order}/cancel
    public function cancel(
        CancelOrderRequest $request,
        Order $order,
        OrderService $orderService
    ): OrderResource {
        $validated = $request->validated();

        $cancelledOrder = $orderService->cancelOrder(
            order: $order,
            actor: $request->user(),
            cancelReason: (string) $validated['cancel_reason'],
            note: $validated['note'] ?? null,
            byAdmin: true,
        );

        $cancelledOrder->load($this->fullRelations())->loadCount('items');

        return (new OrderResource($cancelledOrder))
            ->additional(['message' => 'Hủy đơn hàng thành công.']);
    }

    private function baseOrderQuery(): Builder
    {
        return Order::with($this->fullRelations())->withCount('items');
    }

    /**
     * @return array<int|string, mixed>
     */
    private function fullRelations(): array
    {
        $relations = [
            'user',
            'cancelledBy',
            'voucher',
            'items.product' => fn ($q) => $q->withTrashed(),
            'items.variant',
            'statusHistories.user',
        ];

        if (Schema::hasTable('payments')) {
            $relations[] = 'latestPayment';
        }

        return $relations;
    }

    private function applyOrderFilters(Builder $query, Request $request): Builder
    {
        return $query
            ->when($request->filled('keyword'), function ($q) use ($request): void {
                $kw = '%' . trim((string) $request->input('keyword')) . '%';
                $q->where(function ($sub) use ($kw): void {
                    $sub->where('order_code', 'like', $kw)
                        ->orWhere('receiver_name', 'like', $kw)
                        ->orWhere('receiver_phone', 'like', $kw)
                        ->orWhere('receiver_email', 'like', $kw)
                        ->orWhere('tracking_code', 'like', $kw)
                        ->orWhere('shipping_provider', 'like', $kw);
                });
            })
            ->when($request->filled('order_status'), fn ($q) => $q->where('order_status', (string) $request->input('order_status')))
            ->when($request->filled('payment_status'), fn ($q) => $q->where('payment_status', (string) $request->input('payment_status')))
            ->when($request->filled('payment_method'), fn ($q) => $q->where('payment_method', (string) $request->input('payment_method')))
            ->when($request->filled('user_id'), fn ($q) => $q->where('user_id', $request->integer('user_id')))
            ->when($request->filled('from_date'), fn ($q) => $q->whereDate('created_at', '>=', (string) $request->input('from_date')))
            ->when($request->filled('to_date'), fn ($q) => $q->whereDate('created_at', '<=', (string) $request->input('to_date')));
    }

    private function applyOrderSorting(Builder $query, Request $request): void
    {
        match ($request->input('sort', 'latest')) {
            'oldest' => $query->orderBy('created_at')->orderBy('id'),
            'total_desc' => $query->orderByDesc('total_amount')->orderByDesc('id'),
            'total_asc' => $query->orderBy('total_amount')->orderByDesc('id'),
            default => $query->orderByDesc('created_at')->orderByDesc('id'),
        };
    }

    private function respondOrders(Request $request, Builder $query): AnonymousResourceCollection
    {
        if ($request->boolean('all')) {
            return OrderResource::collection($query->get());
        }

        $perPage = $this->resolvePerPage($request, 10);

        return OrderResource::collection($query->paginate($perPage)->withQueryString());
    }

    private function resolvePerPage(Request $request, int $default = 10): int
    {
        return max(1, min($request->integer('per_page', $default), 50));
    }

    /**
     * @return array<string, int>
     */
    private function buildStatusSummary(): array
    {
        $counts = Order::query()
            ->select('order_status', DB::raw('COUNT(*) as aggregate'))
            ->groupBy('order_status')
            ->pluck('aggregate', 'order_status');

        $summary = [
            'total' => 0,
            Order::STATUS_PENDING => 0,
            Order::STATUS_CONFIRMED => 0,
            Order::STATUS_SHIPPING => 0,
            Order::STATUS_DELIVERED => 0,
            Order::STATUS_COMPLETED => 0,
            Order::STATUS_CANCELLED => 0,
        ];

        foreach ($counts as $status => $count) {
            $intCount = (int) $count;
            $summary['total'] += $intCount;
            if (array_key_exists((string) $status, $summary)) {
                $summary[(string) $status] = $intCount;
            }
        }

        return $summary;
    }

    /**
     * @return array<string, mixed>
     */
    private function orderMiniSummary(Order $order): array
    {
        return [
            'id' => $order->id,
            'order_code' => $order->order_code,
            'order_status' => $order->order_status,
            'order_status_label' => $order->statusLabel(),
            'payment_status' => $order->payment_status,
            'payment_status_label' => $order->paymentStatusLabel(),
            'total_amount' => $order->total_amount,
        ];
    }
}
