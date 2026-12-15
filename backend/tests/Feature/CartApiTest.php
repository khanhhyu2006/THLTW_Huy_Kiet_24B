<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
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
        if (! Schema::hasColumn('users', 'status')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->tinyInteger('status')->default(1);
            });
        }

        Schema::table('products', function (Blueprint $table): void {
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
    }
}
