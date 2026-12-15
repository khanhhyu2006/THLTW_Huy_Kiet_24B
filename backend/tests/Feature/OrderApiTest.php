<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrderApiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $customer;

    private User $otherCustomer;

    private Product $productA;

    private Product $productB;

    private ProductVariant $variantA;

    private ProductVariant $variantB;

    private Voucher $voucher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ensureOrderSchema();
        $this->seedOrderFixtures();
    }

    public function test_order_endpoints_require_authentication_and_admin_role(): void
    {
        $this->getJson('/api/orders')->assertUnauthorized();
        $this->getJson('/api/admin/orders')->assertUnauthorized();
        $this->getJson('/api/admin/order-items')->assertUnauthorized();
        $this->getJson('/api/admin/order-status-histories')->assertUnauthorized();

        Sanctum::actingAs($this->customer);

        $this->getJson('/api/admin/orders')
            ->assertForbidden()
            ->assertJsonPath('message', 'Bạn không có quyền truy cập.');
        $this->getJson('/api/admin/orders/cancelled')->assertForbidden();
        $this->getJson('/api/admin/order-items')->assertForbidden();
        $this->getJson('/api/admin/order-status-histories')->assertForbidden();
    }

    public function test_admin_orders_index_returns_full_fields_filters_summary_and_pagination(): void
    {
        $pendingOrder = $this->createSampleOrder(
            user: $this->customer,
            orderCode: 'ORD-2026-001',
            orderStatus: Order::STATUS_PENDING,
            paymentMethod: 'cod',
            paymentStatus: Order::PAYMENT_UNPAID,
            voucher: $this->voucher,
            createdAt: '2026-12-10 10:00:00',
        );

        $this->createSampleOrder(
            user: $this->otherCustomer,
            orderCode: 'ORD-2026-002',
            orderStatus: Order::STATUS_COMPLETED,
            paymentMethod: 'vnpay',
            paymentStatus: Order::PAYMENT_PAID,
            voucher: null,
            createdAt: '2026-12-12 15:00:00',
        );

        $this->createSampleOrder(
            user: $this->customer,
            orderCode: 'ORD-2026-003',
            orderStatus: Order::STATUS_CANCELLED,
            paymentMethod: 'cod',
            paymentStatus: Order::PAYMENT_UNPAID,
            voucher: null,
            cancelReason: 'Khách đổi ý',
            createdAt: '2026-12-14 09:00:00',
        );

        Sanctum::actingAs($this->admin);

        $this->getJson('/api/admin/orders?per_page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('summary.total', 3)
            ->assertJsonPath('summary.pending', 1)
            ->assertJsonPath('summary.delivered', 0)
            ->assertJsonPath('summary.completed', 1)
            ->assertJsonPath('summary.cancelled', 1)
            ->assertJsonPath('data.0.order_code', 'ORD-2026-003')
            ->assertJsonStructure([
                'data' => [[
                    'id',
                    'user_id',
                    'voucher_id',
                    'voucher_code',
                    'order_code',
                    'receiver_name',
                    'receiver_phone',
                    'receiver_email',
                    'shipping_address',
                    'subtotal',
                    'shipping_fee',
                    'discount_amount',
                    'total_amount',
                    'payment_method',
                    'payment_method_label',
                    'payment_status',
                    'payment_status_label',
                    'order_status',
                    'order_status_label',
                    'allowed_next_statuses',
                    'shipping_provider',
                    'tracking_code',
                    'note',
                    'cancel_reason',
                    'cancelled_by',
                    'cancelled_at',
                    'paid_at',
                    'shipped_at',
                    'delivered_at',
                    'completed_at',
                    'items_count',
                    'total_quantity',
                    'created_at',
                    'updated_at',
                    'user' => ['id', 'name', 'email', 'phone', 'address', 'role', 'status'],
                    'cancelled_by_user',
                    'items' => [[
                        'id',
                        'order_id',
                        'product_id',
                        'product_variant_id',
                        'product_name',
                        'product_thumbnail',
                        'variant_sku',
                        'variant_label',
                        'quantity',
                        'original_price',
                        'unit_price',
                        'line_total',
                    ]],
                    'status_histories' => [[
                        'id',
                        'order_id',
                        'user_id',
                        'from_status',
                        'from_status_label',
                        'status',
                        'status_label',
                        'actor_role',
                        'note',
                        'created_at',
                    ]],
                ]],
                'summary' => ['total', 'pending', 'confirmed', 'shipping', 'delivered', 'completed', 'cancelled'],
            ]);

        // Lọc theo keyword, order_status, payment_status, payment_method, khoảng ngày & all=1.
        $this->getJson("/api/admin/orders?keyword={$pendingOrder->order_code}&order_status=pending&payment_status=unpaid&payment_method=cod&from_date=2026-12-09&to_date=2026-12-11")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $pendingOrder->id)
            ->assertJsonPath('data.0.voucher_code', 'WELCOME10')
            ->assertJsonPath('data.0.items_count', 2)
            ->assertJsonPath('data.0.total_quantity', 3);

        $this->getJson('/api/admin/orders?all=1')
            ->assertOk()
            ->assertJsonCount(3, 'data');
    }

    public function test_admin_can_view_order_detail_order_items_and_order_status_histories(): void
    {
        $order = $this->createSampleOrder(
            user: $this->customer,
            orderCode: 'ORD-DETAIL-01',
            orderStatus: Order::STATUS_CONFIRMED,
            paymentMethod: 'vnpay',
            paymentStatus: Order::PAYMENT_PAID,
            voucher: $this->voucher,
        );

        $firstItem = $order->items()->orderBy('id')->firstOrFail();

        Sanctum::actingAs($this->admin);

        // Xem chi tiết theo ID và theo order_code.
        $this->getJson("/api/admin/orders/{$order->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $order->id)
            ->assertJsonPath('data.order_code', 'ORD-DETAIL-01')
            ->assertJsonPath('data.voucher.code', 'WELCOME10')
            ->assertJsonCount(2, 'data.items')
            ->assertJsonCount(2, 'data.status_histories');

        $this->getJson('/api/admin/orders/code/ORD-DETAIL-01')
            ->assertOk()
            ->assertJsonPath('data.id', $order->id);

        // Xem danh sách order_items của đơn hàng và toàn bộ order_items.
        $this->getJson("/api/admin/orders/{$order->id}/items")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('order.order_code', 'ORD-DETAIL-01')
            ->assertJsonPath('data.0.product_name', $this->productA->name)
            ->assertJsonPath('data.0.product_thumbnail', 'products/nike-af1.jpg')
            ->assertJsonPath('data.0.variant_sku', $this->variantA->sku)
            ->assertJsonPath('data.0.original_price', '2950000.00')
            ->assertJsonPath('data.0.variant.sku', $this->variantA->sku);

        $this->getJson('/api/admin/order-items?keyword=NIKE-AF1-WHT-39')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.order.order_code', 'ORD-DETAIL-01');

        $this->getJson("/api/admin/order-items/{$firstItem->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $firstItem->id)
            ->assertJsonPath('data.product.id', $this->productA->id);

        // Xem lịch sử trạng thái của đơn hàng và toàn bộ bảng order_status_histories.
        $this->getJson("/api/admin/orders/{$order->id}/histories")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('order.order_code', 'ORD-DETAIL-01')
            ->assertJsonPath('data.0.status', Order::STATUS_PENDING)
            ->assertJsonPath('data.1.from_status', Order::STATUS_PENDING)
            ->assertJsonPath('data.1.from_status_label', 'Chờ xác nhận')
            ->assertJsonPath('data.1.status', Order::STATUS_CONFIRMED)
            ->assertJsonPath('data.1.status_label', 'Đã xác nhận')
            ->assertJsonPath('data.1.actor_role', 'admin');

        $this->getJson("/api/admin/order-status-histories?order_id={$order->id}&status=confirmed&actor_role=admin")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.user.id', $this->admin->id);
    }

    public function test_admin_can_update_order_status_workflow_and_blocks_invalid_transitions(): void
    {
        $order = $this->createSampleOrder(
            user: $this->customer,
            orderCode: 'ORD-FLOW-01',
            orderStatus: Order::STATUS_PENDING,
            paymentMethod: 'cod',
            paymentStatus: Order::PAYMENT_UNPAID,
        );

        Sanctum::actingAs($this->admin);

        // Không được nhảy cóc từ pending -> completed.
        $this->patchJson("/api/admin/orders/{$order->id}/status", [
            'order_status' => Order::STATUS_COMPLETED,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['order_status']);

        // pending -> confirmed
        $this->patchJson("/api/admin/orders/{$order->id}/status", [
            'order_status' => Order::STATUS_CONFIRMED,
            'note' => 'Đã gọi xác nhận với khách.',
        ])
            ->assertOk()
            ->assertJsonPath('message', 'Cập nhật trạng thái đơn hàng thành công.')
            ->assertJsonPath('data.order_status', Order::STATUS_CONFIRMED)
            ->assertJsonPath('data.order_status_label', 'Đã xác nhận');

        // confirmed -> shipping (kèm đơn vị vận chuyển & mã vận đơn)
        $shippingRes = $this->putJson("/api/admin/orders/{$order->id}", [
            'order_status' => Order::STATUS_SHIPPING,
            'shipping_provider' => 'GHN',
            'tracking_code' => 'GHN123456789',
            'note' => 'Giao cho GHN.',
        ])
            ->assertOk()
            ->assertJsonPath('data.order_status', Order::STATUS_SHIPPING)
            ->assertJsonPath('data.shipping_provider', 'GHN')
            ->assertJsonPath('data.tracking_code', 'GHN123456789');

        $this->assertNotNull($shippingRes->json('data.shipped_at'));

        // shipping -> delivered
        $deliveredRes = $this->patchJson("/api/admin/orders/{$order->id}/status", [
            'order_status' => Order::STATUS_DELIVERED,
            'note' => 'Shipper đã giao tới địa chỉ nhận.',
        ])
            ->assertOk()
            ->assertJsonPath('data.order_status', Order::STATUS_DELIVERED)
            ->assertJsonPath('data.order_status_label', 'Đã giao hàng');

        $this->assertNotNull($deliveredRes->json('data.delivered_at'));

        // delivered -> completed (COD tự chuyển payment_status -> paid và ghi paid_at, completed_at)
        $completedRes = $this->patchJson("/api/admin/orders/{$order->id}/status", [
            'order_status' => Order::STATUS_COMPLETED,
            'note' => 'Khách đã nhận hàng.',
        ])
            ->assertOk()
            ->assertJsonPath('data.order_status', Order::STATUS_COMPLETED)
            ->assertJsonPath('data.payment_status', Order::PAYMENT_PAID)
            ->assertJsonCount(5, 'data.status_histories');

        $this->assertNotNull($completedRes->json('data.paid_at'));
        $this->assertNotNull($completedRes->json('data.completed_at'));

        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'user_id' => $this->admin->id,
            'from_status' => Order::STATUS_DELIVERED,
            'status' => Order::STATUS_COMPLETED,
            'actor_role' => 'admin',
            'note' => 'Khách đã nhận hàng.',
        ]);

        // Đơn đã hoàn tất không thể chuyển trạng thái khác hoặc hủy.
        $this->patchJson("/api/admin/orders/{$order->id}/status", [
            'order_status' => Order::STATUS_CANCELLED,
            'cancel_reason' => 'Thử hủy sau khi hoàn tất',
        ])->assertUnprocessable();
    }

    public function test_admin_cancel_order_restores_inventory_and_voucher_and_lists_cancelled_orders(): void
    {
        $order = $this->createSampleOrder(
            user: $this->customer,
            orderCode: 'ORD-CANCEL-ADM',
            orderStatus: Order::STATUS_CONFIRMED,
            paymentMethod: 'vnpay',
            paymentStatus: Order::PAYMENT_PAID,
            voucher: $this->voucher,
        );

        $initialProductAStock = $this->productA->stock;
        $initialVariantAStock = $this->variantA->stock;
        $initialProductASold = $this->productA->sold_count;
        $initialVoucherUsed = $this->voucher->used_count;

        Sanctum::actingAs($this->admin);

        $cancelRes = $this->postJson("/api/admin/orders/{$order->id}/cancel", [
            'cancel_reason' => 'Khách hàng yêu cầu hủy qua hotline',
            'note' => 'Hoàn tiền về ví VNPay trong 24h.',
        ])
            ->assertOk()
            ->assertJsonPath('message', 'Hủy đơn hàng thành công.')
            ->assertJsonPath('data.order_status', Order::STATUS_CANCELLED)
            ->assertJsonPath('data.payment_status', Order::PAYMENT_REFUNDED)
            ->assertJsonPath('data.cancel_reason', 'Khách hàng yêu cầu hủy qua hotline')
            ->assertJsonPath('data.cancelled_by', $this->admin->id)
            ->assertJsonPath('data.cancelled_by_user.id', $this->admin->id);

        $this->assertNotNull($cancelRes->json('data.cancelled_at'));

        // Kiểm tra hoàn tồn kho, sold_count và voucher.used_count.
        $this->assertSame($initialProductAStock + 1, $this->productA->fresh()->stock);
        $this->assertSame($initialVariantAStock + 1, $this->variantA->fresh()->stock);
        $this->assertSame(max(0, $initialProductASold - 1), $this->productA->fresh()->sold_count);
        $this->assertSame(max(0, $initialVoucherUsed - 1), $this->voucher->fresh()->used_count);

        // Đơn xuất hiện trong danh sách đơn hàng đã hủy.
        $this->getJson('/api/admin/orders/cancelled')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $order->id)
            ->assertJsonPath('data.0.cancel_reason', 'Khách hàng yêu cầu hủy qua hotline');

        // Hủy lại lần 2 -> bị chặn 422 và không cộng dồn kho.
        $this->postJson("/api/admin/orders/{$order->id}/cancel", [
            'cancel_reason' => 'Hủy lặp lại',
        ])->assertUnprocessable();

        $this->assertSame($initialProductAStock + 1, $this->productA->fresh()->stock);

        // Hỗ trợ hủy qua PATCH /status với order_status = cancelled.
        $secondOrder = $this->createSampleOrder(
            user: $this->otherCustomer,
            orderCode: 'ORD-CANCEL-PATCH',
            orderStatus: Order::STATUS_PENDING,
            paymentMethod: 'cod',
            paymentStatus: Order::PAYMENT_UNPAID,
        );

        $this->patchJson("/api/admin/orders/{$secondOrder->id}/status", [
            'order_status' => Order::STATUS_CANCELLED,
            'cancel_reason' => 'Hết hàng tồn kho thực tế',
        ])
            ->assertOk()
            ->assertJsonPath('data.order_status', Order::STATUS_CANCELLED)
            ->assertJsonPath('data.cancel_reason', 'Hết hàng tồn kho thực tế')
            ->assertJsonPath('data.cancelled_by', $this->admin->id);
    }

    public function test_customer_can_view_own_orders_and_cancel_only_pending_order(): void
    {
        $ownPending = $this->createSampleOrder(
            user: $this->customer,
            orderCode: 'ORD-MY-001',
            orderStatus: Order::STATUS_PENDING,
            paymentMethod: 'cod',
            paymentStatus: Order::PAYMENT_UNPAID,
        );

        $ownShipping = $this->createSampleOrder(
            user: $this->customer,
            orderCode: 'ORD-MY-002',
            orderStatus: Order::STATUS_SHIPPING,
            paymentMethod: 'cod',
            paymentStatus: Order::PAYMENT_UNPAID,
        );

        $strangerOrder = $this->createSampleOrder(
            user: $this->otherCustomer,
            orderCode: 'ORD-OTHER-001',
            orderStatus: Order::STATUS_PENDING,
            paymentMethod: 'cod',
            paymentStatus: Order::PAYMENT_UNPAID,
        );

        Sanctum::actingAs($this->customer);

        // Chỉ thấy đơn của chính mình.
        $this->getJson('/api/orders')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson("/api/orders/{$ownPending->id}")
            ->assertOk()
            ->assertJsonPath('data.order_code', 'ORD-MY-001')
            ->assertJsonCount(2, 'data.items');

        $this->getJson("/api/orders/{$ownPending->id}/items")
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson("/api/orders/{$ownPending->id}/histories")
            ->assertOk()
            ->assertJsonCount(1, 'data');

        // Không được xem hoặc hủy đơn của người khác.
        $this->getJson("/api/orders/{$strangerOrder->id}")->assertForbidden();
        $this->postJson("/api/orders/{$strangerOrder->id}/cancel", [
            'cancel_reason' => 'Thử hủy đơn người khác',
        ])->assertForbidden();

        // Không được hủy đơn đã đang giao.
        $this->postJson("/api/orders/{$ownShipping->id}/cancel", [
            'cancel_reason' => 'Không muốn nhận nữa',
        ])->assertUnprocessable();

        $stockBefore = $this->productB->stock;

        // Hủy đơn ở trạng thái pending -> thành công và hoàn tồn kho.
        $this->postJson("/api/orders/{$ownPending->id}/cancel", [
            'cancel_reason' => 'Đặt nhầm size giày',
        ])
            ->assertOk()
            ->assertJsonPath('data.order_status', Order::STATUS_CANCELLED)
            ->assertJsonPath('data.cancel_reason', 'Đặt nhầm size giày')
            ->assertJsonPath('data.cancelled_by', $this->customer->id);

        $this->assertSame($stockBefore + 2, $this->productB->fresh()->stock);

        $this->getJson('/api/orders/cancelled')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $ownPending->id);
    }

    private function ensureOrderSchema(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'phone')) {
                $table->string('phone', 15)->nullable();
            }
            if (! Schema::hasColumn('users', 'address')) {
                $table->string('address')->nullable();
            }
            if (! Schema::hasColumn('users', 'role')) {
                $table->string('role', 20)->default('customer');
            }
            if (! Schema::hasColumn('users', 'status')) {
                $table->tinyInteger('status')->default(1);
            }
        });

        Schema::table('products', function (Blueprint $table): void {
            if (! Schema::hasColumn('products', 'sku')) {
                $table->string('sku', 50)->nullable();
            }
            if (! Schema::hasColumn('products', 'sale_price')) {
                $table->decimal('sale_price', 12, 2)->nullable();
            }
            if (! Schema::hasColumn('products', 'stock')) {
                $table->unsignedInteger('stock')->default(0);
            }
            if (! Schema::hasColumn('products', 'sold_count')) {
                $table->unsignedInteger('sold_count')->default(0);
            }
            if (! Schema::hasColumn('products', 'thumbnail')) {
                $table->string('thumbnail')->nullable();
            }
        });

        if (! Schema::hasTable('product_variants')) {
            Schema::create('product_variants', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('product_id')->constrained()->cascadeOnDelete();
                $table->string('color', 50)->nullable();
                $table->string('size', 30)->nullable();
                $table->string('sku', 50)->nullable()->unique();
                $table->decimal('price', 12, 2);
                $table->decimal('sale_price', 12, 2)->nullable();
                $table->unsignedInteger('stock')->default(0);
                $table->string('image_url')->nullable();
                $table->tinyInteger('status')->default(1);
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('vouchers')) {
            Schema::create('vouchers', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 50)->unique();
                $table->string('name', 150)->nullable();
                $table->text('description')->nullable();
                $table->string('discount_type', 20);
                $table->decimal('discount_value', 12, 2);
                $table->decimal('max_discount', 12, 2)->nullable();
                $table->decimal('min_order_value', 12, 2)->default(0);
                $table->unsignedInteger('usage_limit')->nullable();
                $table->unsignedInteger('used_count')->default(0);
                $table->dateTime('start_date');
                $table->dateTime('end_date');
                $table->tinyInteger('is_active')->default(1);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('orders')) {
            Schema::create('orders', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('voucher_id')->nullable()->constrained()->nullOnDelete();
                $table->string('voucher_code', 50)->nullable();
                $table->string('order_code', 30)->unique();
                $table->string('receiver_name', 100);
                $table->string('receiver_phone', 15);
                $table->string('receiver_email', 150)->nullable();
                $table->text('shipping_address');
                $table->decimal('subtotal', 12, 2);
                $table->decimal('shipping_fee', 12, 2)->default(0);
                $table->decimal('discount_amount', 12, 2)->default(0);
                $table->decimal('total_amount', 12, 2);
                $table->string('payment_method', 30)->default('cod');
                $table->string('payment_status', 20)->default('unpaid');
                $table->string('order_status', 30)->default('pending');
                $table->string('shipping_provider', 50)->nullable();
                $table->string('tracking_code', 100)->nullable();
                $table->text('note')->nullable();
                $table->string('cancel_reason', 255)->nullable();
                $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('cancelled_at')->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->timestamp('shipped_at')->nullable();
                $table->timestamp('delivered_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('order_items')) {
            Schema::create('order_items', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('order_id')->constrained()->cascadeOnDelete();
                $table->foreignId('product_id')->constrained()->restrictOnDelete();
                $table->foreignId('product_variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
                $table->string('product_name', 255);
                $table->string('product_thumbnail', 255)->nullable();
                $table->string('variant_sku', 50)->nullable();
                $table->string('variant_label', 120)->nullable();
                $table->unsignedInteger('quantity');
                $table->decimal('original_price', 12, 2)->nullable();
                $table->decimal('unit_price', 12, 2);
                $table->decimal('line_total', 12, 2)->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('order_status_histories')) {
            Schema::create('order_status_histories', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('order_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->string('from_status', 30)->nullable();
                $table->string('status', 30);
                $table->string('actor_role', 20)->default('system');
                $table->string('note', 255)->nullable();
                $table->timestamp('created_at')->nullable();
            });
        }
    }

    private function seedOrderFixtures(): void
    {
        $this->admin = User::factory()->create([
            'name' => 'Quản trị viên Aura',
            'email' => 'admin@aura.vn',
            'phone' => '0901000001',
            'address' => 'TP.HCM',
            'role' => User::ROLE_ADMIN,
            'status' => 1,
        ]);

        $this->customer = User::factory()->create([
            'name' => 'Nguyễn Khánh Huy',
            'email' => 'huy@gmail.com',
            'phone' => '0909123456',
            'address' => 'Hà Nội',
            'role' => 'customer',
            'status' => 1,
        ]);

        $this->otherCustomer = User::factory()->create([
            'name' => 'Trần Thanh Kiệt',
            'email' => 'kiet@gmail.com',
            'phone' => '0908765432',
            'address' => 'TP.HCM',
            'role' => 'customer',
            'status' => 1,
        ]);

        $category = Category::create([
            'name' => 'Giày Sneaker',
            'slug' => 'giay-sneaker',
            'status' => 1,
        ]);

        $brand = Brand::create([
            'name' => 'Nike',
            'slug' => 'nike',
            'status' => 1,
        ]);

        $this->productA = Product::create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'Giày Nike Air Force 1',
            'slug' => 'giay-nike-af1',
            'sku' => 'NIKE-AF1',
            'price' => 2950000,
            'sale_price' => 2650000,
            'stock' => 20,
            'sold_count' => 10,
            'thumbnail' => 'products/nike-af1.jpg',
            'status' => 1,
        ]);

        $this->productB = Product::create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'Nhẫn Bạc Ý 925 PNJ',
            'slug' => 'nhan-bac-925-pnj',
            'sku' => 'PNJ-RING',
            'price' => 750000,
            'sale_price' => 680000,
            'stock' => 30,
            'sold_count' => 15,
            'thumbnail' => 'products/pnj-ring.jpg',
            'status' => 1,
        ]);

        $this->variantA = ProductVariant::create([
            'product_id' => $this->productA->id,
            'color' => 'Trắng',
            'size' => '39',
            'sku' => 'NIKE-AF1-WHT-39',
            'price' => 2950000,
            'sale_price' => 2650000,
            'stock' => 20,
            'status' => 1,
        ]);

        $this->variantB = ProductVariant::create([
            'product_id' => $this->productB->id,
            'color' => 'Bạc Trắng',
            'size' => '10',
            'sku' => 'PNJ-RING-SZ10',
            'price' => 750000,
            'sale_price' => 680000,
            'stock' => 30,
            'status' => 1,
        ]);

        $this->voucher = Voucher::create([
            'code' => 'WELCOME10',
            'name' => 'Giảm 10%',
            'discount_type' => 'percent',
            'discount_value' => 10,
            'max_discount' => 200000,
            'min_order_value' => 500000,
            'usage_limit' => 100,
            'used_count' => 2,
            'start_date' => '2026-11-01 00:00:00',
            'end_date' => '2027-12-31 23:59:59',
            'is_active' => 1,
        ]);
    }

    private function createSampleOrder(
        User $user,
        string $orderCode,
        string $orderStatus,
        string $paymentMethod,
        string $paymentStatus,
        ?Voucher $voucher = null,
        ?string $cancelReason = null,
        string $createdAt = '2026-12-14 10:00:00',
    ): Order {
        $subtotal = 2650000 + (680000 * 2); // 4,010,000
        $shippingFee = 30000;
        $discountAmount = $voucher ? 200000 : 0;
        $totalAmount = $subtotal + $shippingFee - $discountAmount;

        $order = Order::create([
            'user_id' => $user->id,
            'voucher_id' => $voucher?->id,
            'voucher_code' => $voucher?->code,
            'order_code' => $orderCode,
            'receiver_name' => $user->name,
            'receiver_phone' => $user->phone ?? '0909000000',
            'receiver_email' => $user->email,
            'shipping_address' => $user->address ?? 'TP.HCM',
            'subtotal' => $subtotal,
            'shipping_fee' => $shippingFee,
            'discount_amount' => $discountAmount,
            'total_amount' => $totalAmount,
            'payment_method' => $paymentMethod,
            'payment_status' => $paymentStatus,
            'order_status' => $orderStatus,
            'cancel_reason' => $cancelReason,
            'cancelled_by' => $orderStatus === Order::STATUS_CANCELLED ? $this->admin->id : null,
            'cancelled_at' => $orderStatus === Order::STATUS_CANCELLED ? $createdAt : null,
            'paid_at' => $paymentStatus === Order::PAYMENT_PAID ? $createdAt : null,
            'note' => 'Giao giờ hành chính.',
        ]);

        // Gán created_at cụ thể để kiểm tra lọc theo ngày và sắp xếp.
        $order->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->save();

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $this->productA->id,
            'product_variant_id' => $this->variantA->id,
            'product_name' => $this->productA->name,
            'product_thumbnail' => $this->productA->thumbnail,
            'variant_sku' => $this->variantA->sku,
            'variant_label' => 'Trắng / 39',
            'quantity' => 1,
            'original_price' => $this->variantA->price,
            'unit_price' => 2650000,
            'line_total' => 2650000,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $this->productB->id,
            'product_variant_id' => $this->variantB->id,
            'product_name' => $this->productB->name,
            'product_thumbnail' => $this->productB->thumbnail,
            'variant_sku' => $this->variantB->sku,
            'variant_label' => 'Bạc Trắng / 10',
            'quantity' => 2,
            'original_price' => $this->variantB->price,
            'unit_price' => 680000,
            'line_total' => 1360000,
        ]);

        OrderStatusHistory::create([
            'order_id' => $order->id,
            'user_id' => $user->id,
            'from_status' => null,
            'status' => Order::STATUS_PENDING,
            'actor_role' => 'customer',
            'note' => 'Khách hàng đặt đơn hàng mới.',
            'created_at' => $createdAt,
        ]);

        if ($orderStatus !== Order::STATUS_PENDING) {
            OrderStatusHistory::create([
                'order_id' => $order->id,
                'user_id' => $this->admin->id,
                'from_status' => Order::STATUS_PENDING,
                'status' => $orderStatus,
                'actor_role' => 'admin',
                'note' => $cancelReason ?? 'Cập nhật trạng thái đơn hàng.',
                'created_at' => $createdAt,
            ]);
        }

        return $order;
    }
}
