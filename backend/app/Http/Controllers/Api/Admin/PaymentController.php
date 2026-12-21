<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentRequest;
use App\Http\Resources\OrderResource;
use App\Http\Resources\PaymentResource;
use App\Models\Order;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $paymentService) {}

    // GET /api/admin/payments?status=&provider=&order_id=&keyword=&from_date=&to_date=&per_page=&all=
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Payment::with('order')
            ->when($request->filled('status'), fn ($q) => $q->where('status', (string) $request->input('status')))
            ->when($request->filled('provider'), fn ($q) => $q->where('provider', (string) $request->input('provider')))
            ->when($request->filled('order_id'), fn ($q) => $q->where('order_id', $request->integer('order_id')))
            ->when($request->filled('from_date'), fn ($q) => $q->whereDate('created_at', '>=', (string) $request->input('from_date')))
            ->when($request->filled('to_date'), fn ($q) => $q->whereDate('created_at', '<=', (string) $request->input('to_date')))
            ->when($request->filled('keyword'), function ($q) use ($request): void {
                $kw = '%' . trim((string) $request->input('keyword')) . '%';
                $q->where(function ($sub) use ($kw): void {
                    $sub->where('transaction_code', 'like', $kw)
                        ->orWhereHas('order', function ($oq) use ($kw): void {
                            $oq->where('order_code', 'like', $kw)
                                ->orWhere('receiver_name', 'like', $kw)
                                ->orWhere('receiver_phone', 'like', $kw);
                        });
                });
            })
            ->orderByDesc('id');

        $additional = ['summary' => $this->buildSummary()];

        if ($request->boolean('all')) {
            return PaymentResource::collection($query->get())->additional($additional);
        }

        $perPage = max(1, min($request->integer('per_page', 15), 50));

        return PaymentResource::collection($query->paginate($perPage)->withQueryString())
            ->additional($additional);
    }

    // GET /api/admin/payments/{payment}
    public function show(Payment $payment): PaymentResource
    {
        $payment->load('order');

        return new PaymentResource($payment);
    }

    // POST/PATCH /api/admin/orders/{order}/payment/confirm - Xác nhận / cập nhật thanh toán theo đơn hàng.
    public function confirm(PaymentRequest $request, Order $order): JsonResponse
    {
        $result = $this->paymentService->confirmOrderPayment(
            order: $order,
            actor: $request->user(),
            data: $request->validated(),
        );

        $updatedOrder = $result['order']->load([
            'user',
            'cancelledBy',
            'voucher',
            'items.product' => fn ($q) => $q->withTrashed(),
            'items.variant',
            'statusHistories.user',
            'latestPayment',
        ])->loadCount('items');

        $payment = $result['payment']->load('order');

        return response()->json([
            'message' => 'Cập nhật xác nhận thanh toán thành công.',
            'payment' => new PaymentResource($payment),
            'order' => new OrderResource($updatedOrder),
        ]);
    }

    // PUT/PATCH /api/admin/payments/{payment} - Cập nhật trạng thái thanh toán theo ID giao dịch.
    public function update(PaymentRequest $request, Payment $payment): JsonResponse
    {
        $result = $this->paymentService->updatePayment(
            payment: $payment,
            actor: $request->user(),
            data: $request->validated(),
        );

        $updatedPayment = $result['payment']->load('order');
        $updatedOrder = $result['order']->load(['latestPayment'])->loadCount('items');

        return response()->json([
            'message' => 'Cập nhật giao dịch thanh toán thành công.',
            'data' => new PaymentResource($updatedPayment),
            'order' => new OrderResource($updatedOrder),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildSummary(): array
    {
        $counts = Payment::query()
            ->select('status', DB::raw('COUNT(*) as aggregate'))
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $totalPaidAmount = (float) Payment::query()
            ->where('status', Payment::STATUS_PAID)
            ->sum('amount');

        $summary = [
            'total' => 0,
            Payment::STATUS_PENDING => 0,
            Payment::STATUS_PAID => 0,
            Payment::STATUS_FAILED => 0,
            Payment::STATUS_REFUNDED => 0,
            'total_paid_amount' => number_format($totalPaidAmount, 2, '.', ''),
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
}
