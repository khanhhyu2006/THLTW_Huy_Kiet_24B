<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CartApiTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    private Brand $brand;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ensureExtendedSchemaForTests();

        $this->category = Category::create([
            'name' => 'Giày Sneaker',
            'slug' => 'giay-sneaker',
            'status' => 1,
        ]);

        $this->brand = Brand::create([
            'name' => 'Nike',
            'slug' => 'nike',
            'status' => 1,
        ]);
    }

    public function test_cart_endpoints_require_authentication_and_reject_locked_users(): void
    {
        $this->getJson('/api/cart')->assertUnauthorized();
        $this->postJson('/api/cart/items', ['product_id' => 1])->assertUnauthorized();
        $this->patchJson('/api/cart/items/1', ['quantity' => 2])->assertUnauthorized();
        $this->deleteJson('/api/cart/items/1')->assertUnauthorized();
        $this->deleteJson('/api/cart')->assertUnauthorized();

        $lockedUser = User::factory()->create([
            'email' => 'locked-cart@example.com',
            'status' => 0,
        ]);
        $token = $lockedUser->createToken('auth-token')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/cart')
            ->assertForbidden()
            ->assertJsonPath('message', 'Tài khoản đã bị khóa.');
    }

    public function test_get_empty_cart(): void
    {
        [, $token] = $this->createAuthenticatedUser();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/cart')
            ->assertOk()
            ->assertJsonCount(0, 'data.items')
            ->assertJsonPath('data.total_items', 0)
            ->assertJsonPath('data.total_quantity', 0)
            ->assertJsonPath('data.total_amount', '0.00');
    }

    public function test_add_item_without_variant_accumulates_quantity_and_validates_stock(): void
    {
        [$user, $token] = $this->createAuthenticatedUser();

        $product = Product::create([
            'category_id' => $this->category->id,
            'brand_id' => $this->brand->id,
            'name' => 'Túi Đeo Chéo Gabine',
            'slug' => 'tui-deo-cheo-gabine',
            'material' => 'Da PU vân mịn',
            'gender' => 'nu',
            'price' => 1890000,
            'sale_price' => 1690000,
            'stock' => 5,
            'thumbnail' => 'products/gabine.jpg',
            'description' => 'Túi đeo chéo dáng yên ngựa sang trọng.',
            'status' => 1,
        ]);

        // Thêm lần 1 -> 201 Created.
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/cart/items', [
                'product_id' => $product->id,
                'quantity' => 2,
            ])
            ->assertCreated()
            ->assertJsonPath('message', 'Đã thêm sản phẩm vào giỏ hàng.')
            ->assertJsonPath('item.original_price', '1890000.00')
            ->assertJsonPath('item.sale_price', '1690000.00')
            ->assertJsonPath('item.unit_price', '1690000.00')
            ->assertJsonPath('item.quantity', 2)
            ->assertJsonPath('item.line_total', '3380000.00')
            ->assertJsonPath('item.product.name', 'Túi Đeo Chéo Gabine')
            ->assertJsonPath('item.product.material', 'Da PU vân mịn')
            ->assertJsonPath('item.product.gender', 'nu')
            ->assertJsonPath('item.product.price', '1890000.00')
            ->assertJsonPath('item.product.sale_price', '1690000.00')
            ->assertJsonPath('item.product.description', 'Túi đeo chéo dáng yên ngựa sang trọng.')
            ->assertJsonPath('item.product.category.name', 'Giày Sneaker')
            ->assertJsonPath('item.product.brand.name', 'Nike')
            ->assertJsonPath('data.total_quantity', 2)
            ->assertJsonPath('data.total_amount', '3380000.00');

        // Kiểm tra GET /api/cart trả đầy đủ thông tin sản phẩm.
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/cart')
            ->assertOk()
            ->assertJsonPath('data.items.0.product.id', $product->id)
            ->assertJsonPath('data.items.0.product.name', 'Túi Đeo Chéo Gabine')
            ->assertJsonPath('data.items.0.product.thumbnail', 'products/gabine.jpg')
            ->assertJsonPath('data.items.0.product.stock', 5)
            ->assertJsonPath('data.items.0.product.category.slug', 'giay-sneaker')
            ->assertJsonPath('data.items.0.product.brand.slug', 'nike');

        // Thêm trùng -> 200 OK và cộng dồn thành 4.
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/cart/items', [
                'product_id' => $product->id,
                'quantity' => 2,
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Đã cập nhật số lượng sản phẩm trong giỏ hàng.')
            ->assertJsonPath('item.quantity', 4)
            ->assertJsonPath('data.total_items', 1)
            ->assertJsonPath('data.total_amount', '6760000.00');

        // Thêm vượt tồn kho -> 422.
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/cart/items', [
                'product_id' => $product->id,
                'quantity' => 2,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['quantity']);

        $this->assertDatabaseHas('cart_items', [
            'cart_id' => $user->cart->id,
            'product_id' => $product->id,
            'variant_key' => 0,
            'quantity' => 4,
        ]);
    }

    public function test_add_item_with_variants_requires_valid_variant(): void
    {
        [, $token] = $this->createAuthenticatedUser();

        $shoes = Product::create([
            'category_id' => $this->category->id,
            'brand_id' => $this->brand->id,
            'name' => 'Giày Nike Air Force 1',
            'slug' => 'giay-nike-air-force-1',
            'price' => 2950000,
            'stock' => 20,
            'status' => 1,
        ]);

        $variant39 = ProductVariant::create([
            'product_id' => $shoes->id,
            'color' => 'Trắng',
            'size' => '39',
            'sku' => 'NIKE-AF1-39',
            'price' => 2950000,
            'sale_price' => 2650000,
            'stock' => 6,
            'image_url' => 'products/af1-white.jpg',
            'status' => 1,
        ]);

        // Quên chọn biến thể -> 422.
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/cart/items', [
                'product_id' => $shoes->id,
                'quantity' => 1,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['product_variant_id']);

        // Chọn đúng biến thể -> 201.
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/cart/items', [
                'product_id' => $shoes->id,
                'product_variant_id' => $variant39->id,
                'quantity' => 2,
            ])
            ->assertCreated()
            ->assertJsonPath('item.product_variant_id', $variant39->id)
            ->assertJsonPath('item.variant.label', 'Trắng / 39')
            ->assertJsonPath('item.unit_price', '2650000.00')
            ->assertJsonPath('item.line_total', '5300000.00');
    }

    public function test_update_item_quantity_validates_stock_and_protects_ownership(): void
    {
        [, $token] = $this->createAuthenticatedUser('buyer@example.com');
        [, $otherToken] = $this->createAuthenticatedUser('intruder@example.com');

        $product = Product::create([
            'category_id' => $this->category->id,
            'brand_id' => $this->brand->id,
            'name' => 'Ví Da Nam',
            'slug' => 'vi-da-nam',
            'price' => 500000,
            'stock' => 5,
            'status' => 1,
        ]);

        $itemId = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/cart/items', [
                'product_id' => $product->id,
                'quantity' => 2,
            ])
            ->json('item.id');

        // Người dùng khác không thể sửa hoặc xóa dòng giỏ hàng này -> 404.
        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$otherToken)
            ->patchJson("/api/cart/items/{$itemId}", ['quantity' => 1])
            ->assertNotFound();

        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$otherToken)
            ->deleteJson("/api/cart/items/{$itemId}")
            ->assertNotFound();

        // Quay lại đúng chủ giỏ hàng: thiếu quantity -> 422; vượt tồn kho -> 422; hợp lệ -> 200.
        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->patchJson("/api/cart/items/{$itemId}", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['quantity']);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->patchJson("/api/cart/items/{$itemId}", ['quantity' => 10])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['quantity']);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson("/api/cart/items/{$itemId}", ['quantity' => 4])
            ->assertOk()
            ->assertJsonPath('message', 'Cập nhật giỏ hàng thành công.')
            ->assertJsonPath('item.quantity', 4)
            ->assertJsonPath('data.total_quantity', 4)
            ->assertJsonPath('data.total_amount', '2000000.00');
    }

    public function test_remove_item_clear_cart_and_soft_deleted_product_handling(): void
    {
        [$user, $token] = $this->createAuthenticatedUser();

        $p1 = Product::create([
            'category_id' => $this->category->id,
            'brand_id' => $this->brand->id,
            'name' => 'Sản phẩm 1',
            'slug' => 'san-pham-1',
            'price' => 100000,
            'stock' => 10,
            'status' => 1,
        ]);

        $p2 = Product::create([
            'category_id' => $this->category->id,
            'brand_id' => $this->brand->id,
            'name' => 'Sản phẩm 2',
            'slug' => 'san-pham-2',
            'price' => 200000,
            'stock' => 10,
            'status' => 1,
        ]);

        $item1Id = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/cart/items', ['product_id' => $p1->id, 'quantity' => 2])
            ->json('item.id');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/cart/items', ['product_id' => $p2->id, 'quantity' => 1])
            ->assertCreated();

        // Xóa mềm p2 -> GET /api/cart vẫn trả 200, đánh dấu unavailable và không cộng p2 vào total_amount.
        $p2->delete();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/cart')
            ->assertOk()
            ->assertJsonPath('data.total_items', 2)
            ->assertJsonPath('data.total_amount', '200000.00')
            ->assertJsonPath('data.items.1.is_available', false);

        // Xóa 1 sản phẩm (p1).
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->deleteJson("/api/cart/items/{$item1Id}")
            ->assertOk()
            ->assertJsonPath('message', 'Đã xóa sản phẩm khỏi giỏ hàng.')
            ->assertJsonPath('data.total_items', 1);

        $this->assertDatabaseMissing('cart_items', ['id' => $item1Id]);

        // Xóa toàn bộ giỏ hàng.
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->deleteJson('/api/cart')
            ->assertOk()
            ->assertJsonPath('message', 'Đã xóa toàn bộ giỏ hàng.')
            ->assertJsonPath('data.total_items', 0)
            ->assertJsonPath('data.total_quantity', 0)
            ->assertJsonPath('data.total_amount', '0.00');

        $this->assertSame(0, CartItem::where('cart_id', $user->cart->id)->count());
    }

    public function test_checkout_saves_cart_to_order_deducts_stock_clears_cart_and_appears_in_orders_list(): void
    {
        [$user, $token] = $this->createAuthenticatedUser();

        // Giỏ hàng rỗng -> 422.
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/cart/checkout', [
                'receiver_name' => 'Nguyễn Khánh Huy',
                'receiver_phone' => '0909123456',
                'shipping_address' => '123 Lê Lợi, Q1, TP.HCM',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['cart']);

        $bag = Product::create([
            'category_id' => $this->category->id,
            'brand_id' => $this->brand->id,
            'name' => 'Túi Đeo Chéo Gabine',
            'slug' => 'tui-gabine-checkout',
            'price' => 1890000,
            'sale_price' => 1690000,
            'stock' => 10,
            'status' => 1,
        ]);

        $shoes = Product::create([
            'category_id' => $this->category->id,
            'brand_id' => $this->brand->id,
            'name' => 'Giày Nike Dunk',
            'slug' => 'giay-nike-dunk-checkout',
            'price' => 3200000,
            'stock' => 15,
            'status' => 1,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $shoes->id,
            'color' => 'Trắng Đen',
            'size' => '39',
            'sku' => 'DUNK-CHK-39',
            'price' => 3200000,
            'sale_price' => 2890000,
            'stock' => 8,
            'status' => 1,
        ]);

        Voucher::create([
            'code' => 'SALE10',
            'name' => 'Giảm 10%',
            'discount_type' => 'percent',
            'discount_value' => 10,
            'max_discount' => 200000,
            'min_order_value' => 500000,
            'usage_limit' => 10,
            'used_count' => 0,
            'start_date' => '2026-01-01 00:00:00',
            'end_date' => '2027-12-31 23:59:59',
            'is_active' => 1,
        ]);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/cart/items', ['product_id' => $bag->id, 'quantity' => 2])
            ->assertCreated();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/cart/items', [
                'product_id' => $shoes->id,
                'product_variant_id' => $variant->id,
                'quantity' => 1,
            ])
            ->assertCreated();

        // Mã giảm giá không tồn tại -> 422.
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/cart/checkout', [
                'receiver_name' => 'Nguyễn Khánh Huy',
                'receiver_phone' => '0909123456',
                'shipping_address' => '123 Lê Lợi, Q1, TP.HCM',
                'voucher_code' => 'KHONGTONTAI',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['voucher_code']);

        // Checkout hợp lệ: subtotal = (1,690,000 * 2) + 2,890,000 = 6,270,000; giảm tối đa 200,000; ship 30,000 -> total 6,100,000.
        $checkoutRes = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/cart/checkout', [
                'receiver_name' => 'Nguyễn Khánh Huy',
                'receiver_phone' => '0909123456',
                'shipping_address' => '123 Lê Lợi, Q1, TP.HCM',
                'payment_method' => 'cod',
                'shipping_fee' => 30000,
                'voucher_code' => 'SALE10',
                'note' => 'Giao giờ hành chính',
            ]);

        $checkoutRes->assertCreated()
            ->assertJsonPath('message', 'Đặt hàng thành công.')
            ->assertJsonPath('data.user_id', $user->id)
            ->assertJsonPath('data.voucher_code', 'SALE10')
            ->assertJsonPath('data.subtotal', '6270000.00')
            ->assertJsonPath('data.shipping_fee', '30000.00')
            ->assertJsonPath('data.discount_amount', '200000.00')
            ->assertJsonPath('data.total_amount', '6100000.00')
            ->assertJsonPath('data.order_status', 'pending')
            ->assertJsonPath('data.items_count', 2);

        $orderId = $checkoutRes->json('data.id');

        // Giỏ hàng đã được làm trống sau khi lưu đơn.
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/cart')
            ->assertOk()
            ->assertJsonPath('data.total_items', 0);

        // Tồn kho & lượt bán được cập nhật đúng.
        $this->assertSame(8, (int) $bag->fresh()->stock);
        $this->assertSame(2, (int) $bag->fresh()->sold_count);
        $this->assertSame(7, (int) $variant->fresh()->stock);
        $this->assertSame(14, (int) $shoes->fresh()->stock);
        $this->assertSame(1, (int) Voucher::where('code', 'SALE10')->value('used_count'));

        // Xem được ngay trong danh sách hóa đơn GET /api/orders.
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/orders')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $orderId)
            ->assertJsonPath('data.0.total_amount', '6100000.00');
    }

    public function test_checkout_via_post_orders_auto_fills_user_profile(): void
    {
        $user = User::factory()->create([
            'name' => 'Khách Hàng Hồ Sơ',
            'email' => 'profile-checkout@example.com',
            'phone' => '0911223344',
            'address' => '88 Pasteur, Q1, TP.HCM',
            'status' => 1,
        ]);
        $token = $user->createToken('auth-token')->plainTextToken;

        $product = Product::create([
            'category_id' => $this->category->id,
            'brand_id' => $this->brand->id,
            'name' => 'Ví Da Nam',
            'slug' => 'vi-da-nam-orders',
            'price' => 450000,
            'stock' => 5,
            'status' => 1,
        ]);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/cart/items', ['product_id' => $product->id, 'quantity' => 2])
            ->assertCreated();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/orders', [])
            ->assertCreated()
            ->assertJsonPath('data.receiver_name', 'Khách Hàng Hồ Sơ')
            ->assertJsonPath('data.receiver_phone', '0911223344')
            ->assertJsonPath('data.shipping_address', '88 Pasteur, Q1, TP.HCM')
            ->assertJsonPath('data.total_amount', '900000.00');
    }

    /**
     * @return array{0: User, 1: string}
     */
    private function createAuthenticatedUser(string $email = 'customer@example.com'): array
    {
        $user = User::factory()->create([
            'email' => $email,
            'status' => 1,
        ]);

        $token = $user->createToken('auth-token')->plainTextToken;

        return [$user, $token];
    }

    private function ensureExtendedSchemaForTests(): void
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
            if (! Schema::hasColumn('products', 'material')) {
                $table->string('material', 100)->nullable();
            }
            if (! Schema::hasColumn('products', 'gender')) {
                $table->string('gender', 20)->default('unisex');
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
            if (! Schema::hasColumn('products', 'description')) {
                $table->longText('description')->nullable();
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
    }
}
