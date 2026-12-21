<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PaymentResource;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $paymentService) {}

    // GET /api/payments?status=&provider=&order_id=&per_page=&all=
    public function index(Request $request): JsonResponse|AnonymousResourceCollection
    {
        $user = $request->user();
        if ($locked = $this->ensureAccountIsActive($user)) {
            return $locked;
        }

        $query = Payment::with('order')
            ->whereHas('order', fn ($q) => $q->where('user_id', $user->id))
            ->when($request->filled('status'), fn ($q) => $q->where('status', (string) $request->input('status')))
            ->when($request->filled('provider'), fn ($q) => $q->where('provider', (string) $request->input('provider')))
            ->when($request->filled('order_id'), fn ($q) => $q->where('order_id', $request->integer('order_id')))
            ->orderByDesc('id');

        if ($request->boolean('all')) {
            return PaymentResource::collection($query->get());
        }

        $perPage = max(1, min($request->integer('per_page', 10), 50));

        return PaymentResource::collection($query->paginate($perPage)->withQueryString());
    }

    // GET /api/orders/{order}/payment - Xem thông tin thanh toán của 1 đơn hàng thuộc chính người dùng.
    public function showByOrder(Request $request, Order $order): JsonResponse|PaymentResource
    {
        $user = $request->user();
        if ($locked = $this->ensureAccountIsActive($user)) {
            return $locked;
        }

        if ((int) $order->user_id !== (int) $user->id) {
            return response()->json([
                'message' => 'Bạn không có quyền truy cập thông tin thanh toán của đơn hàng này.',
            ], 403);
        }

        $payment = Payment::query()
            ->where('order_id', $order->id)
            ->orderByDesc('id')
            ->first();

        if (! $payment) {
            $payment = $this->paymentService->syncFromOrder($order);
        }

        $payment->load('order');

        return new PaymentResource($payment);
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
}
