<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PaymentApiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $customer;

    private User $otherCustomer;

    private Product $product;

    private Voucher $voucher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ensureFullSchemaForPaymentTests();
        $this->seedFixtures();
    }

    public function test_payment_endpoints_require_auth_and_enforce_roles_and_ownership(): void
    {
        $this->getJson('/api/payments')->assertUnauthorized();
        $this->getJson('/api/orders/1/payment')->assertUnauthorized();
        $this->getJson('/api/admin/payments')->assertUnauthorized();
        $this->postJson('/api/admin/orders/1/payment/confirm')->assertUnauthorized();

        $order = $this->checkoutSampleOrder($this->otherCustomer, 'bank_transfer');

        Sanctum::actingAs($this->customer);
        $this->getJson('/api/admin/payments')->assertForbidden();
        $this->postJson("/api/admin/orders/{$order->id}/payment/confirm")->assertForbidden();
        $this->getJson("/api/orders/{$order->id}/payment")->assertForbidden();

        // Tài khoản bị khóa bị chặn 403.
        $locked = User::factory()->create(['email' => 'locked-pay@example.com', 'status' => 0]);
        Sanctum::actingAs($locked);
        $this->getJson('/api/payments')
            ->assertForbidden()
            ->assertJsonPath('message', 'Tài khoản đã bị khóa.');
    }

    public function test_checkout_creates_payment_and_customer_can_view_own_payments(): void
    {
        $order = $this->checkoutSampleOrder($this->customer, 'bank_transfer', 'ONCE10');

        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'provider' => 'bank_transfer',
            'status' => Payment::STATUS_PENDING,
            'amount' => $order->total_amount,
        ]);

        $this->assertDatabaseHas('voucher_usages', [
            'voucher_id' => $this->voucher->id,
            'user_id' => $this->customer->id,
            'order_id' => $order->id,
        ]);

        Sanctum::actingAs($this->customer);

        $this->getJson('/api/payments')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.order_id', $order->id)
            ->assertJsonPath('data.0.provider', 'bank_transfer')
            ->assertJsonPath('data.0.status', 'pending')
            ->assertJsonPath('data.0.status_label', 'Chờ thanh toán');

        $this->getJson("/api/orders/{$order->id}/payment")
            ->assertOk()
            ->assertJsonPath('data.order_id', $order->id)
            ->assertJsonPath('data.order.order_code', $order->order_code);
    }

    public function test_admin_can_list_filter_and_confirm_payment_with_duplicate_code_check(): void
    {
        $order1 = $this->checkoutSampleOrder($this->customer, 'bank_transfer');
        $order2 = $this->checkoutSampleOrder($this->otherCustomer, 'vnpay');

        Sanctum::actingAs($this->admin);

        // Xác nhận thanh toán cho order1 kèm mã giao dịch.
        $confirmRes = $this->postJson("/api/admin/orders/{$order1->id}/payment/confirm", [
            'payment_status' => 'paid',
            'transaction_code' => 'VCB-20261221-001',
            'note' => 'Đã nhận đủ tiền chuyển khoản Vietcombank.',
        ]);

        $confirmRes->assertOk()
            ->assertJsonPath('message', 'Cập nhật xác nhận thanh toán thành công.')
            ->assertJsonPath('payment.status', 'paid')
            ->assertJsonPath('payment.transaction_code', 'VCB-20261221-001')
            ->assertJsonPath('order.payment_status', 'paid');

        $this->assertNotNull($order1->fresh()->paid_at);
        $this->assertNotNull($order1->fresh()->latestPayment->paid_at);

        // Không cho trùng mã giao dịch với đơn hàng khác.
        $this->postJson("/api/admin/orders/{$order2->id}/payment/confirm", [
            'payment_status' => 'paid',
            'transaction_code' => 'VCB-20261221-001',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['transaction_code']);

        // Danh sách admin kèm summary và bộ lọc.
        $this->getJson('/api/admin/payments')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('summary.total', 2)
            ->assertJsonPath('summary.paid', 1)
            ->assertJsonPath('summary.pending', 1)
            ->assertJsonPath('summary.total_paid_amount', '1000000.00');

        $this->getJson('/api/admin/payments?keyword=VCB-20261221-001')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.order_id', $order1->id);

        // Cập nhật trực tiếp theo payment id.
        $payment2Id = (int) $order2->latestPayment->id;
        $this->patchJson("/api/admin/payments/{$payment2Id}", [
            'status' => 'failed',
            'note' => 'Giao dịch VNPay hết hạn.',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'failed')
            ->assertJsonPath('order.payment_status', 'failed');
    }

    public function test_order_status_syncs_payment_and_cancel_refunds_and_restores_voucher_usage(): void
    {
        // Đơn COD: chuyển sang completed -> payments tự động đồng bộ thành paid.
        $codOrder = $this->checkoutSampleOrder($this->otherCustomer, 'cod');
        Sanctum::actingAs($this->admin);

        foreach (['confirmed', 'shipping', 'delivered', 'completed'] as $status) {
            $this->patchJson("/api/admin/orders/{$codOrder->id}/status", [
                'order_status' => $status,
            ])->assertOk();
        }

        $this->assertSame('paid', $codOrder->fresh()->payment_status);
        $this->assertSame('paid', $codOrder->fresh()->latestPayment->status);
        $this->assertNotNull($codOrder->fresh()->latestPayment->paid_at);

        // Đơn dùng voucher ONCE10 (per_user_limit = 1) đã xác nhận thanh toán -> hủy đơn sẽ:
        // 1. Chuyển orders.payment_status và payments.status sang refunded
        // 2. Xóa voucher_usages và giảm vouchers.used_count về 0
        // 3. Cho phép chính khách hàng đó dùng lại ONCE10 ở đơn mới!
        $voucherOrder = $this->checkoutSampleOrder($this->customer, 'bank_transfer', 'ONCE10');
        Sanctum::actingAs($this->admin);

        $this->postJson("/api/admin/orders/{$voucherOrder->id}/payment/confirm", [
            'payment_status' => 'paid',
            'transaction_code' => 'BANK-REFUND-01',
        ])->assertOk();

        // Trước khi hủy, khách không thể dùng lại ONCE10.
        $this->app['auth']->forgetGuards();
        Sanctum::actingAs($this->customer);
        $this->postJson('/api/cart/items', ['product_id' => $this->product->id, 'quantity' => 1])->assertCreated();
        $this->postJson('/api/cart/checkout', ['voucher_code' => 'ONCE10'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['voucher_code']);

        // Admin hủy đơn -> hoàn tiền + xóa voucher_usages.
        $this->app['auth']->forgetGuards();
        Sanctum::actingAs($this->admin);
        $this->postJson("/api/admin/orders/{$voucherOrder->id}/cancel", [
            'cancel_reason' => 'Khách đổi ý sau khi chuyển khoản',
        ])->assertOk();

        $this->assertSame('refunded', $voucherOrder->fresh()->payment_status);
        $this->assertSame('refunded', $voucherOrder->fresh()->latestPayment->status);
        $this->assertSame(0, (int) $this->voucher->fresh()->used_count);
        $this->assertDatabaseMissing('voucher_usages', ['order_id' => $voucherOrder->id]);

        // Không cho phép xác nhận paid lại cho đơn đã hủy.
        $this->postJson("/api/admin/orders/{$voucherOrder->id}/payment/confirm", [
            'payment_status' => 'paid',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['payment_status']);

        // Sau khi hủy, khách dùng lại được ONCE10 cho đơn mới!
        $this->app['auth']->forgetGuards();
        Sanctum::actingAs($this->customer);
        $this->postJson('/api/cart/checkout', ['voucher_code' => 'ONCE10'])
            ->assertCreated()
            ->assertJsonPath('data.voucher_code', 'ONCE10')
            ->assertJsonPath('data.discount_amount', '100000.00');
    }

    private function checkoutSampleOrder(User $user, string $paymentMethod, ?string $voucherCode = null): Order
    {
        $this->app['auth']->forgetGuards();
        Sanctum::actingAs($user);

        $this->postJson('/api/cart/items', [
            'product_id' => $this->product->id,
            'quantity' => 1,
        ])->assertCreated();

        $payload = ['payment_method' => $paymentMethod];
        if ($voucherCode !== null) {
            $payload['voucher_code'] = $voucherCode;
        }

        $res = $this->postJson('/api/cart/checkout', $payload)->assertCreated();

        return Order::query()->findOrFail((int) $res->json('data.id'));
    }

    private function seedFixtures(): void
    {
        $this->admin = User::factory()->create([
            'name' => 'Admin',
            'email' => 'admin-pay@example.com',
            'role' => User::ROLE_ADMIN,
            'status' => 1,
        ]);

        $this->customer = User::factory()->create([
            'name' => 'Khách 1',
            'email' => 'cust1-pay@example.com',
            'phone' => '0901111222',
            'address' => '123 Lê Lợi, Q1, TP.HCM',
            'role' => 'customer',
            'status' => 1,
        ]);

        $this->otherCustomer = User::factory()->create([
            'name' => 'Khách 2',
            'email' => 'cust2-pay@example.com',
            'phone' => '0903333444',
            'address' => '45 Nguyễn Trãi, Hà Nội',
            'role' => 'customer',
            'status' => 1,
        ]);

        $category = Category::create(['name' => 'Túi xách', 'slug' => 'tui-xach', 'status' => 1]);
        $brand = Brand::create(['name' => 'Pedro', 'slug' => 'pedro', 'status' => 1]);

        $this->product = Product::create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'Túi Da Test Payment',
            'slug' => 'tui-da-test-payment',
            'price' => 1000000,
            'stock' => 20,
            'status' => 1,
        ]);

        $this->voucher = Voucher::create([
            'code' => 'ONCE10',
            'name' => 'Giảm 10% dùng 1 lần',
            'discount_type' => 'percent',
            'discount_value' => 10,
            'max_discount' => 200000,
            'min_order_value' => 500000,
            'usage_limit' => 50,
            'per_user_limit' => 1,
            'used_count' => 0,
            'start_date' => '2026-01-01 00:00:00',
            'end_date' => '2027-12-31 23:59:59',
            'is_active' => 1,
        ]);
    }

    private function ensureFullSchemaForPaymentTests(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'phone')) {
                $table->string('phone', 15)->nullable();
            }
            if (! Schema::hasColumn('users', 'address')) {
                $table->string('address', 255)->nullable();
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
                $table->string('thumbnail', 255)->nullable();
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
                $table->string('image_url', 255)->nullable();
                $table->boolean('status')->default(true);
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
                $table->unsignedInteger('per_user_limit')->default(1);
                $table->unsignedInteger('used_count')->default(0);
                $table->dateTime('start_date');
                $table->dateTime('end_date');
                $table->tinyInteger('is_active')->default(1);
                $table->timestamps();
                $table->softDeletes();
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

        if (! Schema::hasTable('payments')) {
            Schema::create('payments', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('order_id')->constrained()->cascadeOnDelete();
                $table->string('provider', 30)->default('cod');
                $table->string('transaction_code', 100)->nullable()->unique();
                $table->decimal('amount', 12, 2);
                $table->string('status', 20)->default('pending');
                $table->longText('payload')->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('voucher_usages')) {
            Schema::create('voucher_usages', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('voucher_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
                $table->decimal('discount_amount', 12, 2)->default(0);
                $table->timestamp('used_at')->useCurrent();
            });
        }
    }
}
