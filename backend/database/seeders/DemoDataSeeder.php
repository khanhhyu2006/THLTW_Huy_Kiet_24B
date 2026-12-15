<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    // Nạp đầy đủ dữ liệu mẫu (idempotent) phục vụ test Postman cho Cart, Order, Voucher, Inventory và CMS.
    public function run(): void
    {
        DB::transaction(function (): void {
            [$admin, $customer1, $customer2] = $this->seedUsersAndAddresses();
            $variants = $this->seedProductExtras();
            $vouchers = $this->seedVouchers();
            $orders = $this->seedOrders($customer1, $customer2, $variants, $vouchers);
            $this->seedReviewsAndWishlists($customer1, $orders['completed']);
            $this->seedStockTransactions($admin, $orders['shipping'], $variants['NIKE-DUNK-39']);
            $this->seedCms($admin);
        });
    }

    /**
     * @return array{0: User, 1: User, 2: User}
     */
    private function seedUsersAndAddresses(): array
    {
        $admin = User::query()->where('email', 'admin@aura.vn')->first();
        if (! $admin) {
            $admin = User::create([
                'name' => 'Quản trị viên Aura',
                'email' => 'admin@aura.vn',
                'password' => Hash::make('123456'),
                'phone' => '0901000001',
                'address' => '123 Lê Lợi, Phường Bến Thành, Quận 1, TP.HCM',
                'role' => User::ROLE_ADMIN,
                'status' => 1,
            ]);
            $admin->forceFill(['email_verified_at' => now()])->save();
        }

        $customer1 = User::query()->find(1)
            ?? User::query()->where('role', 'customer')->orderBy('id')->firstOrFail();

        $customer2 = User::query()->whereKeyNot($customer1->id)->where('role', 'customer')->orderBy('id')->first()
            ?? $customer1;

        if (DB::table('user_addresses')->where('user_id', $customer1->id)->count() === 0) {
            DB::table('user_addresses')->insert([
                [
                    'user_id' => $customer1->id,
                    'receiver_name' => $customer1->name,
                    'receiver_phone' => $customer1->phone ?: '0909123456',
                    'province' => 'TP. Hồ Chí Minh',
                    'district' => 'Quận 1',
                    'ward' => 'Phường Bến Nghé',
                    'address_detail' => '123 Nguyễn Huệ',
                    'is_default' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'user_id' => $customer1->id,
                    'receiver_name' => $customer1->name,
                    'receiver_phone' => $customer1->phone ?: '0909123456',
                    'province' => 'Hà Nội',
                    'district' => 'Quận Thanh Xuân',
                    'ward' => 'Phường Thượng Đình',
                    'address_detail' => '45 Nguyễn Trãi',
                    'is_default' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        }

        if ($customer2->id !== $customer1->id
            && DB::table('user_addresses')->where('user_id', $customer2->id)->count() === 0) {
            DB::table('user_addresses')->insert([
                'user_id' => $customer2->id,
                'receiver_name' => $customer2->name,
                'receiver_phone' => $customer2->phone ?: '0908765432',
                'province' => 'TP. Hồ Chí Minh',
                'district' => 'Quận 3',
                'ward' => 'Phường Võ Thị Sáu',
                'address_detail' => '88 Pasteur',
                'is_default' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return [$admin, $customer1, $customer2];
    }

    /**
     * @return array<string, ProductVariant>
     */
    private function seedProductExtras(): array
    {
        $productMetadata = [
            1 => ['sku' => 'NIKE-AF1-07', 'sold_count' => 18, 'thumbnail' => 'products/nike-af1.jpg'],
            3 => ['sku' => 'CK-HEEL-01', 'sold_count' => 9, 'thumbnail' => 'products/ck-heels.jpg'],
            4 => ['sku' => 'PEDRO-LOAFER-01', 'sold_count' => 7, 'thumbnail' => 'products/pedro-loafer.jpg'],
            5 => ['sku' => 'CK-GABINE-01', 'sold_count' => 22, 'thumbnail' => 'products/ck-gabine.jpg'],
            6 => ['sku' => 'PEDRO-BAG-01', 'sold_count' => 6, 'thumbnail' => 'products/pedro-crossbody.jpg'],
            7 => ['sku' => 'CK-TOTE-01', 'sold_count' => 11, 'thumbnail' => 'products/ck-tote.jpg'],
            8 => ['sku' => 'PNJ-RING-925', 'sold_count' => 25, 'thumbnail' => 'products/pnj-ring.jpg'],
            9 => ['sku' => 'PANDORA-BRACE-01', 'sold_count' => 15, 'thumbnail' => 'products/pandora-bracelet.jpg'],
            13 => ['sku' => 'NIKE-DUNK-PANDA', 'sold_count' => 12, 'thumbnail' => 'products/nike-dunk-panda.jpg'],
        ];

        foreach ($productMetadata as $productId => $meta) {
            $product = Product::query()->find($productId);
            if (! $product) {
                continue;
            }

            if (empty($product->sku)) {
                $product->sku = $meta['sku'];
            }
            if ((int) $product->sold_count === 0) {
                $product->sold_count = $meta['sold_count'];
            }
            if (empty($product->thumbnail)) {
                $product->thumbnail = $meta['thumbnail'];
            }
            $product->save();

            if (DB::table('product_images')->where('product_id', $product->id)->count() === 0) {
                DB::table('product_images')->insert([
                    'product_id' => $product->id,
                    'image_url' => $meta['thumbnail'],
                    'alt_text' => $product->name,
                    'is_primary' => 1,
                    'sort_order' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        // Tạo biến thể cho các sản phẩm 3, 4, 13 (giữ sản phẩm 1, 5, 6, 7, 8, 9 ở dạng không biến thể để test cả 2 luồng).
        $variantDefinitions = [
            'CK-HEEL-BLK-36' => ['product_id' => 3, 'color' => 'Đen', 'size' => '36', 'price' => 1390000, 'sale_price' => 1190000, 'stock' => 12, 'image_url' => 'products/ck-heels.jpg'],
            'CK-HEEL-CRM-37' => ['product_id' => 3, 'color' => 'Kem', 'size' => '37', 'price' => 1390000, 'sale_price' => 1190000, 'stock' => 13, 'image_url' => 'products/ck-heels.jpg'],
            'PEDRO-LOAF-BLK-41' => ['product_id' => 4, 'color' => 'Đen', 'size' => '41', 'price' => 2490000, 'sale_price' => null, 'stock' => 10, 'image_url' => 'products/pedro-loafer.jpg'],
            'PEDRO-LOAF-BRN-42' => ['product_id' => 4, 'color' => 'Nâu Bò', 'size' => '42', 'price' => 2490000, 'sale_price' => null, 'stock' => 10, 'image_url' => 'products/pedro-loafer.jpg'],
            'NIKE-DUNK-39' => ['product_id' => 13, 'color' => 'Trắng Đen', 'size' => '39', 'price' => 3200000, 'sale_price' => 2890000, 'stock' => 14, 'image_url' => 'products/nike-dunk-panda.jpg'],
            'NIKE-DUNK-41' => ['product_id' => 13, 'color' => 'Trắng Đen', 'size' => '41', 'price' => 3200000, 'sale_price' => 2890000, 'stock' => 16, 'image_url' => 'products/nike-dunk-panda.jpg'],
        ];

        $variants = [];
        foreach ($variantDefinitions as $sku => $attrs) {
            $variants[$sku] = ProductVariant::firstOrCreate(
                ['sku' => $sku],
                $attrs + ['status' => 1]
            );
        }

        return $variants;
    }

    /**
     * @return array<string, Voucher>
     */
    private function seedVouchers(): array
    {
        $welcome10 = Voucher::firstOrCreate(
            ['code' => 'WELCOME10'],
            [
                'name' => 'Ưu đãi thành viên mới 10%',
                'description' => 'Giảm 10% tối đa 200.000đ cho đơn hàng từ 500.000đ.',
                'discount_type' => 'percent',
                'discount_value' => 10,
                'max_discount' => 200000,
                'min_order_value' => 500000,
                'usage_limit' => 100,
                'per_user_limit' => 1,
                'used_count' => 1,
                'start_date' => '2026-11-01 00:00:00',
                'end_date' => '2027-12-31 23:59:59',
                'is_active' => 1,
            ]
        );

        $aura150k = Voucher::firstOrCreate(
            ['code' => 'AURA150K'],
            [
                'name' => 'Giảm thẳng 150.000đ',
                'description' => 'Áp dụng cho hóa đơn từ 1.500.000đ trên toàn hệ thống.',
                'discount_type' => 'fixed',
                'discount_value' => 150000,
                'max_discount' => 150000,
                'min_order_value' => 1500000,
                'usage_limit' => 50,
                'per_user_limit' => 1,
                'used_count' => 1,
                'start_date' => '2026-11-15 00:00:00',
                'end_date' => '2027-12-31 23:59:59',
                'is_active' => 1,
            ]
        );

        $expired = Voucher::firstOrCreate(
            ['code' => 'EXPIRED2025'],
            [
                'name' => 'Khuyến mãi cuối năm 2025',
                'description' => 'Chương trình đã kết thúc.',
                'discount_type' => 'percent',
                'discount_value' => 20,
                'max_discount' => 300000,
                'min_order_value' => 1000000,
                'usage_limit' => 200,
                'per_user_limit' => 1,
                'used_count' => 45,
                'start_date' => '2025-12-01 00:00:00',
                'end_date' => '2025-12-31 23:59:59',
                'is_active' => 0,
            ]
        );

        return [
            'WELCOME10' => $welcome10,
            'AURA150K' => $aura150k,
            'EXPIRED2025' => $expired,
        ];
    }

    /**
     * @param  array<string, ProductVariant>  $variants
     * @param  array<string, Voucher>  $vouchers
     * @return array{pending: Order, shipping: Order, completed: Order, cancelled: Order}
     */
    private function seedOrders(User $customer1, User $customer2, array $variants, array $vouchers): array
    {
        $p1 = Product::query()->findOrFail(1);
        $p5 = Product::query()->findOrFail(5);
        $p8 = Product::query()->findOrFail(8);
        $p9 = Product::query()->findOrFail(9);
        $p13 = Product::query()->findOrFail(13);
        $p3 = Product::query()->findOrFail(3);

        // 1. Đơn PENDING (khách 1 - COD - dùng để test khách hủy hoặc admin xác nhận).
        $orderPending = Order::firstOrCreate(
            ['order_code' => 'ORD20261215001'],
            [
                'user_id' => $customer1->id,
                'voucher_id' => null,
                'voucher_code' => null,
                'receiver_name' => $customer1->name,
                'receiver_phone' => $customer1->phone ?: '0909123456',
                'receiver_email' => $customer1->email,
                'shipping_address' => '123 Nguyễn Huệ, Quận 1, TP.HCM',
                'subtotal' => 4340000,
                'shipping_fee' => 30000,
                'discount_amount' => 0,
                'total_amount' => 4370000,
                'payment_method' => 'cod',
                'payment_status' => Order::PAYMENT_UNPAID,
                'order_status' => Order::STATUS_PENDING,
                'note' => 'Giao trong giờ hành chính.',
            ]
        );

        if ($orderPending->items()->count() === 0) {
            OrderItem::create([
                'order_id' => $orderPending->id,
                'product_id' => $p1->id,
                'product_variant_id' => null,
                'product_name' => $p1->name,
                'product_thumbnail' => $p1->thumbnail,
                'variant_sku' => $p1->sku,
                'variant_label' => null,
                'quantity' => 1,
                'original_price' => $p1->price,
                'unit_price' => 2650000,
                'line_total' => 2650000,
            ]);
            OrderItem::create([
                'order_id' => $orderPending->id,
                'product_id' => $p5->id,
                'product_variant_id' => null,
                'product_name' => $p5->name,
                'product_thumbnail' => $p5->thumbnail,
                'variant_sku' => $p5->sku,
                'variant_label' => null,
                'quantity' => 1,
                'original_price' => $p5->price,
                'unit_price' => 1690000,
                'line_total' => 1690000,
            ]);
            OrderStatusHistory::create([
                'order_id' => $orderPending->id,
                'user_id' => $customer1->id,
                'from_status' => null,
                'status' => Order::STATUS_PENDING,
                'actor_role' => 'customer',
                'note' => 'Khách hàng đặt đơn hàng mới.',
                'created_at' => now()->subHours(2),
            ]);
        }

        $this->ensurePayment($orderPending, 'cod', null, 'pending', null);

        // 2. Đơn SHIPPING (khách 1 - VNPay đã thanh toán - có biến thể + voucher WELCOME10).
        $dunk39 = $variants['NIKE-DUNK-39'];
        $orderShipping = Order::firstOrCreate(
            ['order_code' => 'ORD20261214002'],
            [
                'user_id' => $customer1->id,
                'voucher_id' => $vouchers['WELCOME10']->id,
                'voucher_code' => 'WELCOME10',
                'receiver_name' => $customer1->name,
                'receiver_phone' => $customer1->phone ?: '0909123456',
                'receiver_email' => $customer1->email,
                'shipping_address' => '45 Nguyễn Trãi, Thanh Xuân, Hà Nội',
                'subtotal' => 2890000,
                'shipping_fee' => 0,
                'discount_amount' => 200000,
                'total_amount' => 2690000,
                'payment_method' => 'vnpay',
                'payment_status' => Order::PAYMENT_PAID,
                'order_status' => Order::STATUS_SHIPPING,
                'shipping_provider' => 'GHN',
                'tracking_code' => 'GHN889911',
                'paid_at' => now()->subDays(1),
                'shipped_at' => now()->subHours(12),
                'note' => 'Gọi trước khi giao hàng.',
            ]
        );

        if ($orderShipping->items()->count() === 0) {
            OrderItem::create([
                'order_id' => $orderShipping->id,
                'product_id' => $p13->id,
                'product_variant_id' => $dunk39->id,
                'product_name' => $p13->name,
                'product_thumbnail' => $dunk39->image_url,
                'variant_sku' => $dunk39->sku,
                'variant_label' => $dunk39->displayLabel(),
                'quantity' => 1,
                'original_price' => $dunk39->price,
                'unit_price' => 2890000,
                'line_total' => 2890000,
            ]);
            OrderStatusHistory::create([
                'order_id' => $orderShipping->id,
                'user_id' => $customer1->id,
                'from_status' => null,
                'status' => Order::STATUS_PENDING,
                'actor_role' => 'customer',
                'note' => 'Khách hàng đặt đơn hàng mới.',
                'created_at' => now()->subDays(1),
            ]);
            OrderStatusHistory::create([
                'order_id' => $orderShipping->id,
                'user_id' => null,
                'from_status' => Order::STATUS_PENDING,
                'status' => Order::STATUS_CONFIRMED,
                'actor_role' => 'admin',
                'note' => 'Admin xác nhận đơn hàng.',
                'created_at' => now()->subHours(20),
            ]);
            OrderStatusHistory::create([
                'order_id' => $orderShipping->id,
                'user_id' => null,
                'from_status' => Order::STATUS_CONFIRMED,
                'status' => Order::STATUS_SHIPPING,
                'actor_role' => 'admin',
                'note' => 'Đã bàn giao cho GHN (GHN889911).',
                'created_at' => now()->subHours(12),
            ]);
        }

        $this->ensurePayment($orderShipping, 'vnpay', 'VNP20261214002', 'paid', now()->subDays(1));
        DB::table('voucher_usages')->updateOrInsert(
            ['order_id' => $orderShipping->id],
            [
                'voucher_id' => $vouchers['WELCOME10']->id,
                'user_id' => $customer1->id,
                'discount_amount' => 200000,
                'used_at' => now()->subDays(1),
            ]
        );

        // 3. Đơn COMPLETED (khách 1 - dùng để test thống kê, lịch sử hoàn tất và reviews).
        $orderCompleted = Order::firstOrCreate(
            ['order_code' => 'ORD20261210003'],
            [
                'user_id' => $customer1->id,
                'voucher_id' => $vouchers['AURA150K']->id,
                'voucher_code' => 'AURA150K',
                'receiver_name' => $customer1->name,
                'receiver_phone' => $customer1->phone ?: '0909123456',
                'receiver_email' => $customer1->email,
                'shipping_address' => '123 Nguyễn Huệ, Quận 1, TP.HCM',
                'subtotal' => 3550000,
                'shipping_fee' => 0,
                'discount_amount' => 150000,
                'total_amount' => 3400000,
                'payment_method' => 'vnpay',
                'payment_status' => Order::PAYMENT_PAID,
                'order_status' => Order::STATUS_COMPLETED,
                'shipping_provider' => 'GHTK',
                'tracking_code' => 'GHTK556677',
                'paid_at' => now()->subDays(5),
                'shipped_at' => now()->subDays(4),
                'delivered_at' => now()->subDays(3),
                'completed_at' => now()->subDays(2),
                'note' => 'Gói quà giúp mình nhé.',
            ]
        );

        if ($orderCompleted->items()->count() === 0) {
            OrderItem::create([
                'order_id' => $orderCompleted->id,
                'product_id' => $p8->id,
                'product_variant_id' => null,
                'product_name' => $p8->name,
                'product_thumbnail' => $p8->thumbnail,
                'variant_sku' => $p8->sku,
                'variant_label' => null,
                'quantity' => 2,
                'original_price' => $p8->price,
                'unit_price' => 680000,
                'line_total' => 1360000,
            ]);
            OrderItem::create([
                'order_id' => $orderCompleted->id,
                'product_id' => $p9->id,
                'product_variant_id' => null,
                'product_name' => $p9->name,
                'product_thumbnail' => $p9->thumbnail,
                'variant_sku' => $p9->sku,
                'variant_label' => null,
                'quantity' => 1,
                'original_price' => $p9->price,
                'unit_price' => 2190000,
                'line_total' => 2190000,
            ]);

            $timeline = [
                [null, Order::STATUS_PENDING, 'customer', 'Khách hàng đặt đơn hàng mới.', 5],
                [Order::STATUS_PENDING, Order::STATUS_CONFIRMED, 'admin', 'Admin xác nhận đơn hàng.', 5],
                [Order::STATUS_CONFIRMED, Order::STATUS_SHIPPING, 'admin', 'Đã bàn giao GHTK.', 4],
                [Order::STATUS_SHIPPING, Order::STATUS_DELIVERED, 'admin', 'Đơn hàng đã giao thành công.', 3],
                [Order::STATUS_DELIVERED, Order::STATUS_COMPLETED, 'customer', 'Khách xác nhận đã nhận hàng.', 2],
            ];
            foreach ($timeline as [$from, $to, $role, $note, $daysAgo]) {
                OrderStatusHistory::create([
                    'order_id' => $orderCompleted->id,
                    'user_id' => $role === 'customer' ? $customer1->id : null,
                    'from_status' => $from,
                    'status' => $to,
                    'actor_role' => $role,
                    'note' => $note,
                    'created_at' => now()->subDays($daysAgo),
                ]);
            }
        }

        $this->ensurePayment($orderCompleted, 'vnpay', 'VNP20261210003', 'paid', now()->subDays(5));
        DB::table('voucher_usages')->updateOrInsert(
            ['order_id' => $orderCompleted->id],
            [
                'voucher_id' => $vouchers['AURA150K']->id,
                'user_id' => $customer1->id,
                'discount_amount' => 150000,
                'used_at' => now()->subDays(5),
            ]
        );

        // 4. Đơn CANCELLED (khách 2 - dùng để test /orders/cancelled và kiểm tra quyền sở hữu).
        $heel36 = $variants['CK-HEEL-BLK-36'];
        $orderCancelled = Order::firstOrCreate(
            ['order_code' => 'ORD20261212004'],
            [
                'user_id' => $customer2->id,
                'voucher_id' => null,
                'voucher_code' => null,
                'receiver_name' => $customer2->name,
                'receiver_phone' => $customer2->phone ?: '0908765432',
                'receiver_email' => $customer2->email,
                'shipping_address' => '88 Pasteur, Quận 3, TP.HCM',
                'subtotal' => 1190000,
                'shipping_fee' => 30000,
                'discount_amount' => 0,
                'total_amount' => 1220000,
                'payment_method' => 'cod',
                'payment_status' => Order::PAYMENT_UNPAID,
                'order_status' => Order::STATUS_CANCELLED,
                'cancel_reason' => 'Khách đổi ý chọn mẫu khác',
                'cancelled_by' => $customer2->id,
                'cancelled_at' => now()->subDays(3),
                'note' => 'Hủy trước khi đóng gói.',
            ]
        );

        if ($orderCancelled->items()->count() === 0) {
            OrderItem::create([
                'order_id' => $orderCancelled->id,
                'product_id' => $p3->id,
                'product_variant_id' => $heel36->id,
                'product_name' => $p3->name,
                'product_thumbnail' => $heel36->image_url,
                'variant_sku' => $heel36->sku,
                'variant_label' => $heel36->displayLabel(),
                'quantity' => 1,
                'original_price' => $heel36->price,
                'unit_price' => 1190000,
                'line_total' => 1190000,
            ]);
            OrderStatusHistory::create([
                'order_id' => $orderCancelled->id,
                'user_id' => $customer2->id,
                'from_status' => null,
                'status' => Order::STATUS_PENDING,
                'actor_role' => 'customer',
                'note' => 'Khách hàng đặt đơn hàng mới.',
                'created_at' => now()->subDays(3)->subHours(1),
            ]);
            OrderStatusHistory::create([
                'order_id' => $orderCancelled->id,
                'user_id' => $customer2->id,
                'from_status' => Order::STATUS_PENDING,
                'status' => Order::STATUS_CANCELLED,
                'actor_role' => 'customer',
                'note' => 'Khách đổi ý chọn mẫu khác',
                'created_at' => now()->subDays(3),
            ]);
        }

        return [
            'pending' => $orderPending,
            'shipping' => $orderShipping,
            'completed' => $orderCompleted,
            'cancelled' => $orderCancelled,
        ];
    }

    private function ensurePayment(Order $order, string $provider, ?string $transactionCode, string $status, mixed $paidAt): void
    {
        if (DB::table('payments')->where('order_id', $order->id)->exists()) {
            return;
        }

        DB::table('payments')->insert([
            'order_id' => $order->id,
            'provider' => $provider,
            'transaction_code' => $transactionCode,
            'amount' => $order->total_amount,
            'status' => $status,
            'payload' => $transactionCode ? json_encode(['gateway' => $provider, 'code' => $transactionCode]) : null,
            'paid_at' => $paidAt,
            'created_at' => $order->created_at ?? now(),
            'updated_at' => now(),
        ]);
    }

    private function seedReviewsAndWishlists(User $customer1, Order $completedOrder): void
    {
        $completedItems = $completedOrder->items()->get();
        foreach ($completedItems as $item) {
            DB::table('reviews')->updateOrInsert(
                ['order_item_id' => $item->id],
                [
                    'user_id' => $customer1->id,
                    'product_id' => $item->product_id,
                    'order_id' => $completedOrder->id,
                    'rating' => 5,
                    'comment' => 'Sản phẩm chính hãng, đóng gói cẩn thận, giao hàng nhanh!',
                    'images' => null,
                    'status' => 1,
                    'created_at' => now()->subDay(),
                    'updated_at' => now()->subDay(),
                ]
            );
        }

        foreach ([1, 5, 13] as $productId) {
            if (Product::query()->whereKey($productId)->exists()) {
                DB::table('wishlists')->insertOrIgnore([
                    'user_id' => $customer1->id,
                    'product_id' => $productId,
                    'created_at' => now(),
                ]);
            }
        }
    }

    private function seedStockTransactions(User $admin, Order $shippingOrder, ProductVariant $dunk39): void
    {
        if (! DB::table('stock_transactions')->where('code', 'PN20261201001')->exists()) {
            $importId = DB::table('stock_transactions')->insertGetId([
                'user_id' => $admin->id,
                'order_id' => null,
                'code' => 'PN20261201001',
                'type' => 'import',
                'supplier_name' => 'Nhà phân phối Nike Việt Nam',
                'reason' => 'Nhập hàng định kỳ tháng 12',
                'note' => 'Kiểm đủ tem nhãn chính hãng.',
                'total_amount' => 36000000,
                'created_at' => now()->subDays(10),
                'updated_at' => now()->subDays(10),
            ]);

            DB::table('stock_transaction_items')->insert([
                'stock_transaction_id' => $importId,
                'product_id' => 1,
                'product_variant_id' => null,
                'quantity' => 20,
                'unit_price' => 1800000,
                'line_total' => 36000000,
                'created_at' => now()->subDays(10),
                'updated_at' => now()->subDays(10),
            ]);
        }

        if (! DB::table('stock_transactions')->where('code', 'PX20261214001')->exists()) {
            $exportId = DB::table('stock_transactions')->insertGetId([
                'user_id' => $admin->id,
                'order_id' => $shippingOrder->id,
                'code' => 'PX20261214001',
                'type' => 'export',
                'supplier_name' => null,
                'reason' => 'Xuất kho theo đơn hàng ' . $shippingOrder->order_code,
                'note' => 'Giao qua GHN',
                'total_amount' => 2890000,
                'created_at' => now()->subHours(12),
                'updated_at' => now()->subHours(12),
            ]);

            DB::table('stock_transaction_items')->insert([
                'stock_transaction_id' => $exportId,
                'product_id' => $dunk39->product_id,
                'product_variant_id' => $dunk39->id,
                'quantity' => 1,
                'unit_price' => 2890000,
                'line_total' => 2890000,
                'created_at' => now()->subHours(12),
                'updated_at' => now()->subHours(12),
            ]);
        }
    }

    private function seedCms(User $admin): void
    {
        if (DB::table('banners')->count() === 0) {
            DB::table('banners')->insert([
                ['title' => 'Bộ Sưu Tập Sneaker 2026', 'subtitle' => 'Nike & Adidas chính hãng - Giảm đến 15%', 'image_url' => 'banners/banner-sneaker-2026.jpg', 'link_url' => '/products?category=giay-sneaker', 'position' => 'home_slider', 'sort_order' => 1, 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
                ['title' => 'Túi Xách Công Sở Thanh Lịch', 'subtitle' => 'Charles & Keith & Pedro New Arrivals', 'image_url' => 'banners/banner-tuixach.jpg', 'link_url' => '/products?category=tui-xach', 'position' => 'home_slider', 'sort_order' => 2, 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
                ['title' => 'Trang Sức Bạc 925 Tinh Xảo', 'subtitle' => 'Quà tặng ý nghĩa từ PNJ & Pandora', 'image_url' => 'banners/banner-trangsuc.jpg', 'link_url' => '/products?category=trang-suc', 'position' => 'home_promo', 'sort_order' => 1, 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
            ]);
        }

        if (DB::table('menus')->count() === 0) {
            $now = now();
            DB::table('menus')->insert([
                ['parent_id' => null, 'name' => 'Trang chủ', 'url' => '/', 'position' => 'header', 'sort_order' => 1, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
                ['parent_id' => null, 'name' => 'Sản phẩm', 'url' => '/products', 'position' => 'header', 'sort_order' => 2, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
                ['parent_id' => null, 'name' => 'Bài viết', 'url' => '/posts', 'position' => 'header', 'sort_order' => 3, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
                ['parent_id' => null, 'name' => 'Liên hệ', 'url' => '/contact', 'position' => 'header', 'sort_order' => 4, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
                ['parent_id' => null, 'name' => 'Chính sách đổi trả', 'url' => '/pages/chinh-sach-doi-tra', 'position' => 'footer', 'sort_order' => 1, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
            ]);
        }

        foreach ([
            ['title' => 'Giới thiệu về Aura Accessories', 'slug' => 'gioi-thieu', 'content' => '<p>Aura Accessories chuyên cung cấp giày dép, túi xách và trang sức chính hãng.</p>'],
            ['title' => 'Chính sách đổi trả & bảo hành', 'slug' => 'chinh-sach-doi-tra', 'content' => '<p>Hỗ trợ đổi size hoặc hoàn tiền trong vòng 7 ngày kể từ ngày nhận hàng.</p>'],
            ['title' => 'Hướng dẫn mua hàng & thanh toán', 'slug' => 'huong-dan-mua-hang', 'content' => '<p>Hỗ trợ thanh toán COD và thanh toán trực tuyến VNPay.</p>'],
        ] as $page) {
            DB::table('pages')->updateOrInsert(
                ['slug' => $page['slug']],
                $page + ['status' => 1, 'created_at' => now(), 'updated_at' => now()]
            );
        }

        $topicIds = [];
        foreach ([
            ['name' => 'Xu hướng thời trang', 'slug' => 'xu-huong-thoi-trang', 'description' => 'Cập nhật xu hướng phối giày, túi xách và phụ kiện mới nhất.'],
            ['name' => 'Mẹo bảo quản phụ kiện', 'slug' => 'meo-bao-quan-phu-kien', 'description' => 'Hướng dẫn vệ sinh giày da, túi xách và trang sức bạc 925.'],
            ['name' => 'Khuyến mãi & Sự kiện', 'slug' => 'khuyen-mai-su-kien', 'description' => 'Thông tin các chương trình ưu đãi tại Aura Accessories.'],
        ] as $topic) {
            DB::table('topics')->updateOrInsert(
                ['slug' => $topic['slug']],
                $topic + ['status' => 1, 'created_at' => now(), 'updated_at' => now()]
            );
            $topicIds[$topic['slug']] = (int) DB::table('topics')->where('slug', $topic['slug'])->value('id');
        }

        foreach ([
            ['topic_id' => $topicIds['xu-huong-thoi-trang'], 'title' => '5 Cách Phối Sneaker Trắng Năng Động', 'slug' => '5-cach-phoi-sneaker-trang', 'excerpt' => 'Sneaker trắng luôn dễ phối trong mọi dịp.', 'content' => '<p>Kết hợp sneaker trắng với quần jeans hoặc blazer.</p>', 'thumbnail' => 'posts/phoi-sneaker-trang.jpg', 'views' => 320],
            ['topic_id' => $topicIds['meo-bao-quan-phu-kien'], 'title' => 'Bí Quyết Bảo Quản Trang Sức Bạc 925', 'slug' => 'bi-quyet-bao-quan-bac-925', 'excerpt' => 'Giữ trang sức bạc luôn sáng bóng như mới.', 'content' => '<p>Lau nhẹ bằng khăn mềm và bảo quản nơi khô ráo.</p>', 'thumbnail' => 'posts/bao-quan-bac-925.jpg', 'views' => 215],
            ['topic_id' => $topicIds['khuyen-mai-su-kien'], 'title' => 'Ưu Đãi Cuối Năm: Mã WELCOME10 Giảm 10%', 'slug' => 'uu-dai-cuoi-nam-welcome10', 'excerpt' => 'Nhập mã WELCOME10 cho đơn từ 500.000đ.', 'content' => '<p>Giảm ngay 10% tối đa 200.000đ cho đơn đầu tiên.</p>', 'thumbnail' => 'posts/uu-dai-cuoi-nam.jpg', 'views' => 180],
        ] as $post) {
            DB::table('posts')->updateOrInsert(
                ['slug' => $post['slug']],
                $post + ['user_id' => $admin->id, 'status' => 1, 'published_at' => now(), 'created_at' => now(), 'updated_at' => now()]
            );
        }

        if (DB::table('contacts')->count() === 0) {
            DB::table('contacts')->insert([
                ['name' => 'Hoàng Thị Lan', 'email' => 'lan.hoang@gmail.com', 'phone' => '0944556677', 'subject' => 'Tư vấn chọn size giày Nike AF1', 'message' => 'Chân 38.5 nên chọn size 39 phải không ạ?', 'reply_content' => null, 'replied_by' => null, 'status' => 'pending', 'replied_at' => null, 'created_at' => now(), 'updated_at' => now()],
                ['name' => 'Vũ Quốc Đạt', 'email' => 'dat.vu@gmail.com', 'phone' => '0977889900', 'subject' => 'Hỏi về gói quà Pandora', 'message' => 'Shop có hỗ trợ hộp quà kèm thiệp viết tay không?', 'reply_content' => 'Dạ có hỗ trợ miễn phí hộp quà chính hãng và thiệp ạ.', 'replied_by' => $admin->id, 'status' => 'replied', 'replied_at' => now(), 'created_at' => now(), 'updated_at' => now()],
            ]);
        }

        if (DB::table('settings')->count() === 0) {
            DB::table('settings')->insert([
                'site_name' => 'Aura Accessories',
                'logo' => 'settings/logo.png',
                'favicon' => 'settings/favicon.ico',
                'email' => 'cskh@aura.vn',
                'phone' => '1900 6868',
                'address' => '123 Lê Lợi, Phường Bến Thành, Quận 1, TP.HCM',
                'facebook_url' => 'https://facebook.com/aura.accessories',
                'instagram_url' => 'https://instagram.com/aura.accessories',
                'youtube_url' => 'https://youtube.com/@auraaccessories',
                'meta_title' => 'Aura Accessories - Giày dép, Túi xách & Trang sức chính hãng',
                'meta_description' => 'Hệ thống bán lẻ giày sneaker, túi xách thời trang và trang sức bạc 925 chính hãng.',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
