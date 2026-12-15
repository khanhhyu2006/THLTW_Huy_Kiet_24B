<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CartitemRequenst;
use App\Http\Requests\CartRequenst;
use App\Http\Resources\CartItemResource;
use App\Http\Resources\CartResource;
use App\Http\Resources\OrderResource;
use App\Models\CartItem;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;

class CartController extends Controller
{
    public function __construct(private readonly CartService $cartService) {}

    // GET /api/cart - Xem giỏ hàng của người dùng đang đăng nhập.
    public function index(CartRequenst $request): JsonResponse
    {
        $user = $request->user();
        if ($locked = $this->ensureAccountIsActive($user)) {
            return $locked;
        }

        $cart = $this->cartService->getCart($user);

        return (new CartResource($cart))->response()->setStatusCode(200);
    }

    // POST /api/cart/items - Thêm sản phẩm vào giỏ hàng (hoặc cộng dồn nếu trùng).
    public function addItem(CartitemRequenst $request): JsonResponse
    {
        $user = $request->user();
        if ($locked = $this->ensureAccountIsActive($user)) {
            return $locked;
        }

        $result = $this->cartService->addItem($user, $request->validated());

        $message = $result['created']
            ? 'Đã thêm sản phẩm vào giỏ hàng.'
            : 'Đã cập nhật số lượng sản phẩm trong giỏ hàng.';

        return response()->json([
            'message' => $message,
            'item' => new CartItemResource($result['item']),
            'data' => new CartResource($result['cart']),
        ], $result['created'] ? 201 : 200);
    }

    // PUT/PATCH /api/cart/items/{cartItem} - Sửa số lượng sản phẩm trong giỏ hàng.
    public function updateItem(CartitemRequenst $request, CartItem $cartItem): JsonResponse
    {
        $user = $request->user();
        if ($locked = $this->ensureAccountIsActive($user)) {
            return $locked;
        }

        $validated = $request->validated();
        $result = $this->cartService->updateItem($user, $cartItem, (int) $validated['quantity']);

        return response()->json([
            'message' => 'Cập nhật giỏ hàng thành công.',
            'item' => new CartItemResource($result['item']),
            'data' => new CartResource($result['cart']),
        ]);
    }

    // DELETE /api/cart/items/{cartItem} - Xóa 1 sản phẩm khỏi giỏ hàng.
    public function removeItem(CartRequenst $request, CartItem $cartItem): JsonResponse
    {
        $user = $request->user();
        if ($locked = $this->ensureAccountIsActive($user)) {
            return $locked;
        }

        $cart = $this->cartService->removeItem($user, $cartItem);

        return response()->json([
            'message' => 'Đã xóa sản phẩm khỏi giỏ hàng.',
            'data' => new CartResource($cart),
        ]);
    }

    // DELETE /api/cart - Xóa toàn bộ giỏ hàng.
    public function clear(CartRequenst $request): JsonResponse
    {
        $user = $request->user();
        if ($locked = $this->ensureAccountIsActive($user)) {
            return $locked;
        }

        $cart = $this->cartService->clearCart($user);

        return response()->json([
            'message' => 'Đã xóa toàn bộ giỏ hàng.',
            'data' => new CartResource($cart),
        ]);
    }

    // POST /api/cart/checkout & POST /api/orders - Lưu giỏ hàng thành đơn hàng (hóa đơn).
    public function checkout(CartRequenst $request): JsonResponse
    {
        $user = $request->user();
        if ($locked = $this->ensureAccountIsActive($user)) {
            return $locked;
        }

        $order = $this->cartService->checkout($user, $request->validated());

        return (new OrderResource($order))
            ->additional(['message' => 'Đặt hàng thành công.'])
            ->response()
            ->setStatusCode(201);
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
