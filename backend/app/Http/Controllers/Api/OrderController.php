<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CancelOrderRequest;
use App\Http\Resources\OrderItemResource;
use App\Http\Resources\OrderResource;
use App\Http\Resources\OrderStatusHistoryResource;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Schema;

class OrderController extends Controller
{
    // GET /api/orders?order_status=&keyword=&per_page=&all=
    public function index(Request $request): JsonResponse|AnonymousResourceCollection
    {
        if ($locked = $this->ensureAccountIsActive($request->user())) {
            return $locked;
        }

        $query = $this->baseCustomerOrderQuery($request->user())
            ->when($request->filled('order_status'), fn ($q) => $q->where('order_status', (string) $request->input('order_status')))
            ->when($request->filled('keyword'), function ($q) use ($request): void {
                $kw = '%' . trim((string) $request->input('keyword')) . '%';
                $q->where('order_code', 'like', $kw);
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        return $this->respondOrders($request, $query);
    }

    // GET /api/orders/cancelled
    public function cancelled(Request $request): JsonResponse|AnonymousResourceCollection
    {
        if ($locked = $this->ensureAccountIsActive($request->user())) {
            return $locked;
        }

        $query = $this->baseCustomerOrderQuery($request->user())
            ->cancelled()
            ->when($request->filled('keyword'), function ($q) use ($request): void {
                $kw = '%' . trim((string) $request->input('keyword')) . '%';
                $q->where('order_code', 'like', $kw);
            })
            ->orderByDesc('cancelled_at')
            ->orderByDesc('updated_at')
            ->orderByDesc('id');

        return $this->respondOrders($request, $query);
    }

    // GET /api/orders/{order}
    public function show(Request $request, Order $order): JsonResponse|OrderResource
    {
        if ($locked = $this->ensureAccountIsActive($request->user())) {
            return $locked;
        }

        if ($forbidden = $this->ensureOwnsOrder($request->user(), $order)) {
            return $forbidden;
        }

        $order->load($this->customerRelations())->loadCount('items');

        return new OrderResource($order);
    }

    // GET /api/orders/{order}/items
    public function items(Request $request, Order $order): JsonResponse|AnonymousResourceCollection
    {
        if ($locked = $this->ensureAccountIsActive($request->user())) {
            return $locked;
        }

        if ($forbidden = $this->ensureOwnsOrder($request->user(), $order)) {
            return $forbidden;
        }

        $items = $order->items()
            ->with([
                'product' => fn ($q) => $q->withTrashed(),
                'variant',
            ])
            ->get();

        return OrderItemResource::collection($items)->additional([
            'order' => [
                'id' => $order->id,
                'order_code' => $order->order_code,
                'order_status' => $order->order_status,
                'order_status_label' => $order->statusLabel(),
                'total_amount' => $order->total_amount,
            ],
        ]);
    }

    // GET /api/orders/{order}/histories
    public function histories(Request $request, Order $order): JsonResponse|AnonymousResourceCollection
    {
        if ($locked = $this->ensureAccountIsActive($request->user())) {
            return $locked;
        }

        if ($forbidden = $this->ensureOwnsOrder($request->user(), $order)) {
            return $forbidden;
        }

        $histories = $order->statusHistories()
            ->with('user')
            ->get();

        return OrderStatusHistoryResource::collection($histories)->additional([
            'order' => [
                'id' => $order->id,
                'order_code' => $order->order_code,
                'order_status' => $order->order_status,
                'order_status_label' => $order->statusLabel(),
            ],
        ]);
    }

    // POST/PATCH /api/orders/{order}/cancel
    public function cancel(
        CancelOrderRequest $request,
        Order $order,
        OrderService $orderService
    ): JsonResponse|OrderResource {
        if ($locked = $this->ensureAccountIsActive($request->user())) {
            return $locked;
        }

        if ($forbidden = $this->ensureOwnsOrder($request->user(), $order)) {
            return $forbidden;
        }

        $validated = $request->validated();

        $cancelledOrder = $orderService->cancelOrder(
            order: $order,
            actor: $request->user(),
            cancelReason: (string) $validated['cancel_reason'],
            note: $validated['note'] ?? null,
            byAdmin: false,
        );

        $cancelledOrder->load($this->customerRelations())->loadCount('items');

        return (new OrderResource($cancelledOrder))
            ->additional(['message' => 'Hủy đơn hàng thành công.']);
    }

    private function baseCustomerOrderQuery(User $user): Builder
    {
        return Order::with($this->customerRelations())
            ->withCount('items')
            ->where('user_id', $user->id);
    }

    /**
     * @return array<int|string, mixed>
     */
    private function customerRelations(): array
    {
        $relations = [
            'voucher',
            'cancelledBy',
            'items.product' => fn ($q) => $q->withTrashed(),
            'items.variant',
            'statusHistories.user',
        ];

        if (Schema::hasTable('payments')) {
            $relations[] = 'latestPayment';
        }

        return $relations;
    }

    private function respondOrders(Request $request, Builder $query): AnonymousResourceCollection
    {
        if ($request->boolean('all')) {
            return OrderResource::collection($query->get());
        }

        $perPage = max(1, min($request->integer('per_page', 10), 50));

        return OrderResource::collection($query->paginate($perPage)->withQueryString());
    }

    private function ensureAccountIsActive(User $user): ?JsonResponse
    {
        if ($user->status !== null && (int) $user->status !== 1) {
            return response()->json([
                'message' => 'Tài khoản đã bị khóa.',
            ], 403);
        }

        return null;
    }

    private function ensureOwnsOrder(User $user, Order $order): ?JsonResponse
    {
        if ((int) $order->user_id !== (int) $user->id) {
            return response()->json([
                'message' => 'Bạn không có quyền truy cập đơn hàng này.',
            ], 403);
        }

        return null;
    }
}
