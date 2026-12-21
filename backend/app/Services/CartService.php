<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CartService
{
    // Lấy giỏ hàng của người dùng kèm danh sách sản phẩm và tổng tiền hiện tại.
    public function getCart(User $user): Cart
    {
        $cart = $this->getOrCreateCart($user); 

        return $this->hydrateCart($this->loadCartRelations($cart));
    }

   // Thêm sản phẩm vào giỏ hàng
    public function addItem(User $user, array $data): array
    {
        $productId = (int) $data['product_id'];
        $requestedVariantId = array_key_exists('product_variant_id', $data) && $data['product_variant_id'] !== null
            ? (int) $data['product_variant_id']
            : null;
        $addQuantity = (int) ($data['quantity'] ?? 1);

        // 
        return DB::transaction(function () use ($user, $productId, $requestedVariantId, $addQuantity): array {
            $cart = $this->getOrCreateCart($user);
            $product = $this->resolveTargetProduct($productId);
            $variant = $this->resolveTargetVariant($product, $requestedVariantId);
            $variantKey = $variant?->id ?? 0;

            // Kiểm tra xem sản phẩm đã tồn tại trong giỏ hàng chưa
            $existingItem = CartItem::query()
                ->where('cart_id', $cart->id)
                ->where('product_id', $product->id)
                ->where('variant_key', $variantKey)
                ->lockForUpdate()
                ->first();

                // Tính số lượng mới và kiểm tra tồn kho
            $newQuantity = ($existingItem?->quantity ?? 0) + $addQuantity;
            $stockAvailable = $this->resolveStockAvailable($product, $variant);
            $this->assertStockSufficient($newQuantity, $stockAvailable);

            // kiem tra neu san pham da ton tai trong gio hang, cap nhat so luong, nguoc lai tao moi
            if ($existingItem) {
                $existingItem->quantity = $newQuantity;
                $existingItem->save();
                $savedItem = $existingItem;
                $created = false;
                // Nếu sản phẩm chưa tồn tại trong giỏ hàng, tạo mới dòng sản phẩm
            } else {
                $savedItem = CartItem::create([
                    'cart_id' => $cart->id,
                    'product_id' => $product->id,
                    'product_variant_id' => $variant?->id,
                    'variant_key' => $variantKey,
                    'quantity' => $newQuantity,
                    'is_selected' => true,
                ]);
                $created = true;
            }

            // Cập nhật lại giỏ hàng và trả về thông tin giỏ hàng cùng dòng sản phẩm vừa thêm/cập nhật
            $hydratedCart = $this->hydrateCart($this->loadCartRelations($cart->refresh()));
            $hydratedItem = $hydratedCart->items->firstWhere('id', $savedItem->id) ?? $savedItem;

            // Trả về thông tin giỏ hàng, dòng sản phẩm và trạng thái tạo mới hay cập nhật
            return [
                'cart' => $hydratedCart,
                'item' => $hydratedItem,
                'created' => $created,
            ];
        });
    }

    // Cập nhật số lượng sản phẩm trong giỏ hàng (kiểm tra đúng chủ sở hữu).
    public function updateItem(User $user, CartItem $cartItem, int $quantity): array
    {
        $cart = $this->getOrCreateCart($user);

        if ((int) $cartItem->cart_id !== (int) $cart->id) {
            abort(404, 'Không tìm thấy sản phẩm trong giỏ hàng.');
        }

        return DB::transaction(function () use ($cart, $cartItem, $quantity): array {
            $lockedItem = CartItem::query()->whereKey($cartItem->id)->lockForUpdate()->first();

            if (! $lockedItem || (int) $lockedItem->cart_id !== (int) $cart->id) {
                abort(404, 'Không tìm thấy sản phẩm trong giỏ hàng.');
            }

            $product = $this->resolveTargetProduct((int) $lockedItem->product_id);
            $variant = $this->resolveTargetVariant($product, $lockedItem->product_variant_id);
            $stockAvailable = $this->resolveStockAvailable($product, $variant);
            $this->assertStockSufficient($quantity, $stockAvailable);

            $lockedItem->quantity = $quantity;
            $lockedItem->save();

            $hydratedCart = $this->hydrateCart($this->loadCartRelations($cart->refresh()));
            $hydratedItem = $hydratedCart->items->firstWhere('id', $lockedItem->id) ?? $lockedItem;

            return [
                'cart' => $hydratedCart,
                'item' => $hydratedItem,
            ];
        });
    }

    // Xóa 1 sản phẩm khỏi giỏ hàng 
    public function removeItem(User $user, CartItem $cartItem): Cart
    {
        $cart = $this->getOrCreateCart($user);

        if ((int) $cartItem->cart_id !== (int) $cart->id) {
            abort(404, 'Không tìm thấy sản phẩm trong giỏ hàng.');
        }

        $cartItem->delete();

        return $this->hydrateCart($this->loadCartRelations($cart->refresh()));
    }

    // Xóa toàn bộ sản phẩm trong giỏ hàng.
    public function clearCart(User $user): Cart
    {
        return DB::transaction(function () use ($user): Cart {
            $cart = $this->getOrCreateCart($user);

            CartItem::query()->where('cart_id', $cart->id)->delete();

            if ($cart->voucher_id !== null) {
                $cart->voucher_id = null;
                $cart->save();
            }

            return $this->hydrateCart($this->loadCartRelations($cart->refresh()));
        });
    }

    /**
     * Lưu toàn bộ giỏ hàng hiện tại thành đơn hàng (hóa đơn), trừ tồn kho và làm trống giỏ hàng.
     *
     * @param  array<string, mixed>  $data
     */
    public function checkout(User $user, array $data): Order
    {
        return DB::transaction(function () use ($user, $data): Order {
            $cart = $this->getOrCreateCart($user);

            $cartItems = CartItem::query()
                ->where('cart_id', $cart->id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($cartItems->isEmpty()) {
                throw ValidationException::withMessages([
                    'cart' => ['Giỏ hàng đang trống, không thể tạo đơn hàng.'],
                ]);
            }

            $subtotal = 0.0;
            $preparedLines = [];
            $hasVariantsTable = $this->hasProductVariantsTable();

            foreach ($cartItems as $cartItem) {
                $product = Product::query()->whereKey($cartItem->product_id)->lockForUpdate()->first();
                if (! $product || (int) $product->status !== 1) {
                    throw ValidationException::withMessages([
                        'cart' => ['Một số sản phẩm trong giỏ không còn kinh doanh, vui lòng kiểm tra lại giỏ hàng.'],
                    ]);
                }

                $variant = $this->resolveTargetVariant($product, $cartItem->product_variant_id);
                if ($variant && $hasVariantsTable) {
                    $variant = ProductVariant::query()->whereKey($variant->id)->lockForUpdate()->first();
                }

                $quantity = (int) $cartItem->quantity;
                $stockAvailable = $this->resolveStockAvailable($product, $variant);
                $this->assertStockSufficient($quantity, $stockAvailable);

                $originalPrice = $variant ? (float) $variant->price : (float) $product->price;
                $unitPrice = $variant ? $variant->effectivePrice() : $product->effectivePrice();
                $lineTotal = round($unitPrice * $quantity, 2);
                $subtotal += $lineTotal;

                $thumbnail = ($variant && ! empty($variant->image_url))
                    ? $variant->image_url
                    : $product->getAttribute('thumbnail');

                $preparedLines[] = [
                    'product' => $product,
                    'variant' => $variant,
                    'quantity' => $quantity,
                    'original_price' => $originalPrice,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                    'thumbnail' => $thumbnail,
                ];
            }

            $voucher = null;
            $discountAmount = 0.0;
            $voucherCode = isset($data['voucher_code']) ? trim((string) $data['voucher_code']) : '';
            if ($voucherCode !== '') {
                [$voucher, $discountAmount] = $this->resolveCheckoutVoucher($user, $voucherCode, $subtotal);
            }

            $shippingFee = round((float) ($data['shipping_fee'] ?? 0), 2);
            $totalAmount = max(0.0, round($subtotal + $shippingFee - $discountAmount, 2));
            $paymentMethod = (string) ($data['payment_method'] ?? 'cod');
            $now = now();

            $order = Order::create([
                'user_id' => $user->id,
                'voucher_id' => $voucher?->id,
                'voucher_code' => $voucher?->code,
                'order_code' => $this->generateOrderCode(),
                'receiver_name' => (string) $data['receiver_name'],
                'receiver_phone' => (string) $data['receiver_phone'],
                'receiver_email' => $data['receiver_email'] ?? $user->email,
                'shipping_address' => (string) $data['shipping_address'],
                'subtotal' => $subtotal,
                'shipping_fee' => $shippingFee,
                'discount_amount' => $discountAmount,
                'total_amount' => $totalAmount,
                'payment_method' => $paymentMethod,
                'payment_status' => Order::PAYMENT_UNPAID,
                'order_status' => Order::STATUS_PENDING,
                'note' => $data['note'] ?? null,
            ]);

            $hasProductStock = Schema::hasColumn('products', 'stock');
            $hasProductSoldCount = Schema::hasColumn('products', 'sold_count');

            foreach ($preparedLines as $line) {
                /** @var Product $product */
                $product = $line['product'];
                /** @var ProductVariant|null $variant */
                $variant = $line['variant'];
                $quantity = (int) $line['quantity'];

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'product_variant_id' => $variant?->id,
                    'product_name' => $product->name,
                    'product_thumbnail' => $line['thumbnail'],
                    'variant_sku' => $variant?->sku ?? $product->getAttribute('sku'),
                    'variant_label' => $variant?->displayLabel(),
                    'quantity' => $quantity,
                    'original_price' => $line['original_price'],
                    'unit_price' => $line['unit_price'],
                    'line_total' => $line['line_total'],
                ]);

                if ($variant) {
                    $variant->stock = max(0, (int) $variant->stock - $quantity);
                    $variant->save();
                }

                if ($hasProductStock) {
                    $product->stock = max(0, (int) $product->stock - $quantity);
                }
                if ($hasProductSoldCount) {
                    $product->sold_count = (int) $product->sold_count + $quantity;
                }
                if ($hasProductStock || $hasProductSoldCount) {
                    $product->save();
                }
            }

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'user_id' => $user->id,
                'from_status' => null,
                'status' => Order::STATUS_PENDING,
                'actor_role' => (string) ($user->getAttribute('role') ?: 'customer'),
                'note' => 'Khách hàng đặt đơn hàng mới từ giỏ hàng.',
                'created_at' => $now,
            ]);

            if (Schema::hasTable('payments')) {
                DB::table('payments')->insert([
                    'order_id' => $order->id,
                    'provider' => $paymentMethod,
                    'transaction_code' => null,
                    'amount' => $totalAmount,
                    'status' => 'pending',
                    'payload' => null,
                    'paid_at' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            if ($voucher) {
                $voucher->used_count = (int) $voucher->used_count + 1;
                $voucher->save();

                if (Schema::hasTable('voucher_usages')) {
                    DB::table('voucher_usages')->insert([
                        'voucher_id' => $voucher->id,
                        'user_id' => $user->id,
                        'order_id' => $order->id,
                        'discount_amount' => $discountAmount,
                        'used_at' => $now,
                    ]);
                }
            }

            CartItem::query()->where('cart_id', $cart->id)->delete();
            $cart->voucher_id = null;
            $cart->save();

            $relations = [
                'user',
                'cancelledBy',
                'voucher',
                'items.product' => fn ($query) => $query->withTrashed(),
                'items.variant',
                'statusHistories.user',
            ];

            if (Schema::hasTable('payments')) {
                $relations[] = 'latestPayment';
            }

            return $order->load($relations)->loadCount('items');
        });
    }

    // Tính giá hiện tại, trạng thái khả dụng cho từng dòng và tổng số lượng / tổng tiền giỏ hàng.
    public function hydrateCart(Cart $cart): Cart
    {
        if (! $cart->relationLoaded('items')) {
            $this->loadCartRelations($cart);
        }

        $hasVariantsTable = $this->hasProductVariantsTable();
        $activeVariantProductIds = [];

        if ($hasVariantsTable && $cart->items->isNotEmpty()) {
            $productIds = $cart->items->pluck('product_id')->unique()->values()->all();
            $activeVariantProductIds = ProductVariant::query()
                ->whereIn('product_id', $productIds)
                ->active()
                ->pluck('product_id')
                ->unique()
                ->flip()
                ->all();
        }

        $totalItems = $cart->items->count();
        $totalQuantity = 0;
        $totalAmount = 0.0;

        foreach ($cart->items as $item) {
            /** @var Product|null $product */
            $product = $item->product;
            /** @var ProductVariant|null $variant */
            $variant = $hasVariantsTable ? $item->variant : null;

            $quantity = (int) $item->quantity;
            $totalQuantity += $quantity;

            $hasActiveVariants = $product !== null && isset($activeVariantProductIds[$product->id]);
            $stockAvailable = $product !== null ? $this->resolveStockAvailable($product, $variant) : 0;

            $warning = null;
            $isAvailable = true;

            if (! $product || $product->trashed() || (int) $product->status !== 1) {
                $isAvailable = false;
                $warning = 'Sản phẩm hiện không còn kinh doanh.';
            } elseif ($item->product_variant_id !== null && (! $variant || $variant->trashed() || (int) $variant->status !== 1 || (int) $variant->product_id !== (int) $product->id)) {
                $isAvailable = false;
                $warning = 'Phân loại sản phẩm này hiện không còn khả dụng.';
            } elseif ($item->product_variant_id === null && $hasActiveVariants) {
                $isAvailable = false;
                $warning = 'Sản phẩm này đã có phân loại, vui lòng chọn lại màu sắc / kích cỡ.';
            } elseif ($stockAvailable <= 0) {
                $isAvailable = false;
                $warning = 'Sản phẩm hiện đã hết hàng.';
            } elseif ($quantity > $stockAvailable) {
                $isAvailable = false;
                $warning = "Số lượng trong giỏ vượt quá tồn kho hiện có (chỉ còn {$stockAvailable} sản phẩm).";
            }

            $originalPrice = 0.0;
            $salePrice = null;

            if ($variant) {
                $originalPrice = (float) $variant->price;
                $variantSale = $variant->sale_price !== null ? (float) $variant->sale_price : 0.0;
                $salePrice = $variantSale > 0 ? $variantSale : null;
            } elseif ($product) {
                $originalPrice = (float) $product->price;
                $productSale = $product->sale_price !== null ? (float) $product->sale_price : 0.0;
                $salePrice = $productSale > 0 ? $productSale : null;
            }

            $unitPrice = $variant
                ? $variant->effectivePrice()
                : ($product ? $product->effectivePrice() : 0.0);

            $lineTotal = $unitPrice * $quantity;

            if ($isAvailable) {
                $totalAmount += $lineTotal;
            }

            $thumbnail = ($variant && ! empty($variant->image_url))
                ? $variant->image_url
                : ($product?->thumbnail ?? null);

            $item->setAttribute('cart_computed', [
                'name' => $product?->name ?? 'Sản phẩm không còn tồn tại',
                'slug' => $product?->slug,
                'thumbnail' => $thumbnail,
                'original_price' => $this->formatMoney($originalPrice),
                'sale_price' => $salePrice !== null ? $this->formatMoney($salePrice) : null,
                'unit_price' => $this->formatMoney($unitPrice),
                'line_total' => $this->formatMoney($lineTotal),
                'stock_available' => $stockAvailable,
                'is_available' => $isAvailable,
                'warning' => $warning,
                'product' => $this->formatProductSnapshot($product),
                'variant' => $this->formatVariantSnapshot($variant),
            ]);
        }

        $cart->setAttribute('cart_summary', [
            'total_items' => $totalItems,
            'total_quantity' => $totalQuantity,
            'total_amount' => $this->formatMoney($totalAmount),
        ]);

        return $cart;
    }

    private function getOrCreateCart(User $user): Cart
    {
        return Cart::firstOrCreate(['user_id' => $user->id]);
    }

    private function loadCartRelations(Cart $cart): Cart
    {
        $relations = [
            'items.product' => fn ($query) => $query->withTrashed(),
            'items.product.category' => fn ($query) => $query->withTrashed(),
            'items.product.brand' => fn ($query) => $query->withTrashed(),
        ];

        if ($this->hasProductVariantsTable()) {
            $relations['items.variant'] = fn ($query) => $query->withTrashed();
        }

        return $cart->load($relations);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function formatProductSnapshot(?Product $product): ?array
    {
        if (! $product) {
            return null;
        }

        $productSale = $product->sale_price !== null ? (float) $product->sale_price : 0.0;

        return [
            'id' => $product->id,
            'category_id' => $product->category_id,
            'brand_id' => $product->brand_id,
            'name' => $product->name,
            'slug' => $product->slug,
            'sku' => $product->getAttribute('sku'),
            'material' => $product->getAttribute('material'),
            'gender' => $product->getAttribute('gender'),
            'price' => $this->formatMoney((float) $product->price),
            'sale_price' => $productSale > 0 ? $this->formatMoney($productSale) : null,
            'stock' => (int) ($product->getAttribute('stock') ?? 0),
            'sold_count' => (int) ($product->getAttribute('sold_count') ?? 0),
            'thumbnail' => $product->getAttribute('thumbnail'),
            'description' => $product->getAttribute('description'),
            'is_featured' => (int) ($product->getAttribute('is_featured') ?? 0),
            'status' => (int) $product->status,
            'category' => $product->category ? [
                'id' => $product->category->id,
                'name' => $product->category->name,
                'slug' => $product->category->slug,
            ] : null,
            'brand' => $product->brand ? [
                'id' => $product->brand->id,
                'name' => $product->brand->name,
                'slug' => $product->brand->slug,
            ] : null,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function formatVariantSnapshot(?ProductVariant $variant): ?array
    {
        if (! $variant) {
            return null;
        }

        $variantSale = $variant->sale_price !== null ? (float) $variant->sale_price : 0.0;

        return [
            'id' => $variant->id,
            'color' => $variant->color,
            'size' => $variant->size,
            'sku' => $variant->sku,
            'label' => $variant->displayLabel(),
            'price' => $this->formatMoney((float) $variant->price),
            'sale_price' => $variantSale > 0 ? $this->formatMoney($variantSale) : null,
            'stock' => (int) ($variant->stock ?? 0),
            'image_url' => $variant->image_url,
        ];
    }

    private function resolveTargetProduct(int $productId): Product
    {
        $product = Product::query()->active()->find($productId);

        if (! $product) {
            throw ValidationException::withMessages([
                'product_id' => ['Sản phẩm không tồn tại hoặc đã ngừng kinh doanh.'],
            ]);
        }

        return $product;
    }

    private function resolveTargetVariant(Product $product, ?int $variantId): ?ProductVariant
    {
        if (! $this->hasProductVariantsTable()) {
            if ($variantId !== null) {
                throw ValidationException::withMessages([
                    'product_variant_id' => ['Biến thể sản phẩm không tồn tại.'],
                ]);
            }

            return null;
        }

        $hasActiveVariants = ProductVariant::query()
            ->where('product_id', $product->id)
            ->active()
            ->exists();

        if ($variantId !== null) {
            $variant = ProductVariant::query()
                ->where('product_id', $product->id)
                ->active()
                ->find($variantId);

            if (! $variant) {
                throw ValidationException::withMessages([
                    'product_variant_id' => ['Biến thể sản phẩm không tồn tại hoặc không thuộc sản phẩm này.'],
                ]);
            }

            return $variant;
        }

        if ($hasActiveVariants) {
            throw ValidationException::withMessages([
                'product_variant_id' => ['Vui lòng chọn phân loại (màu sắc / kích cỡ) cho sản phẩm này.'],
            ]);
        }

        return null;
    }

    private function resolveStockAvailable(Product $product, ?ProductVariant $variant): int
    {
        if ($variant !== null) {
            return (int) ($variant->stock ?? 0);
        }

        if (Schema::hasColumn('products', 'stock')) {
            return (int) ($product->stock ?? 0);
        }

        return 999999;
    }

    private function assertStockSufficient(int $requestedQuantity, int $stockAvailable): void
    {
        if ($stockAvailable <= 0) {
            throw ValidationException::withMessages([
                'quantity' => ['Sản phẩm hiện đã hết hàng.'],
            ]);
        }

        if ($requestedQuantity > $stockAvailable) {
            throw ValidationException::withMessages([
                'quantity' => ["Số lượng vượt quá tồn kho hiện có (chỉ còn {$stockAvailable} sản phẩm)."],
            ]);
        }
    }

    private function hasProductVariantsTable(): bool
    {
        return Schema::hasTable('product_variants');
    }

    private function formatMoney(float $amount): string
    {
        return number_format($amount, 2, '.', '');
    }

    /**
     * @return array{0: Voucher, 1: float}
     */
    private function resolveCheckoutVoucher(User $user, string $voucherCode, float $subtotal): array
    {
        if (! Schema::hasTable('vouchers')) {
            throw ValidationException::withMessages([
                'voucher_code' => ['Hệ thống hiện chưa hỗ trợ mã giảm giá.'],
            ]);
        }

        $voucher = Voucher::query()
            ->where('code', $voucherCode)
            ->when(Schema::hasColumn('vouchers', 'deleted_at'), fn ($q) => $q->whereNull('deleted_at'))
            ->lockForUpdate()
            ->first();

        if (! $voucher || (int) $voucher->is_active !== 1) {
            throw ValidationException::withMessages([
                'voucher_code' => ['Mã giảm giá không tồn tại hoặc đã ngừng áp dụng.'],
            ]);
        }

        $now = now();
        if (($voucher->start_date && $now->lt($voucher->start_date))
            || ($voucher->end_date && $now->gt($voucher->end_date))) {
            throw ValidationException::withMessages([
                'voucher_code' => ['Mã giảm giá chưa tới thời gian áp dụng hoặc đã hết hạn.'],
            ]);
        }

        $minOrderValue = (float) $voucher->min_order_value;
        if ($subtotal < $minOrderValue) {
            throw ValidationException::withMessages([
                'voucher_code' => ['Giá trị đơn hàng chưa đạt mức tối thiểu để áp dụng mã giảm giá này.'],
            ]);
        }

        if ($voucher->usage_limit !== null && (int) $voucher->used_count >= (int) $voucher->usage_limit) {
            throw ValidationException::withMessages([
                'voucher_code' => ['Mã giảm giá đã hết lượt sử dụng.'],
            ]);
        }

        $perUserLimit = $voucher->getAttribute('per_user_limit');
        if ($perUserLimit !== null && Schema::hasTable('voucher_usages')) {
            $usedByUser = DB::table('voucher_usages')
                ->where('voucher_id', $voucher->id)
                ->where('user_id', $user->id)
                ->count();

            if ($usedByUser >= (int) $perUserLimit) {
                throw ValidationException::withMessages([
                    'voucher_code' => ['Bạn đã dùng hết số lượt cho phép của mã giảm giá này.'],
                ]);
            }
        }

        $discountValue = (float) $voucher->discount_value;
        if ($voucher->discount_type === 'percent') {
            $discount = round($subtotal * ($discountValue / 100), 2);
            if ($voucher->max_discount !== null) {
                $discount = min($discount, (float) $voucher->max_discount);
            }
        } else {
            $discount = $discountValue;
        }

        $discount = min($subtotal, max(0.0, round($discount, 2)));

        return [$voucher, $discount];
    }

    private function generateOrderCode(): string
    {
        do {
            $code = 'ORD' . now()->format('YmdHis') . Str::upper(Str::random(4));
        } while (Order::query()->where('order_code', $code)->exists());

        return $code;
    }
}
