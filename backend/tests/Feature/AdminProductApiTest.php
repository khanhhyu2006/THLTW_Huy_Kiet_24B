<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Database\Seeders\ApiPracticeSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminProductApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ApiPracticeSeeder::class);
    }

    public function test_admin_products_index_supports_pagination_filters_and_all(): void
    {
        $category = Category::where('slug', 'tai-nghe')->firstOrFail();
        $brand = Brand::where('slug', 'anker')->firstOrFail();

        $this->getJson('/api/admin/products')
            ->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('meta.total', 16)
            ->assertJsonPath('data.0.slug', 'tai-nghe-mau-16')
            ->assertJsonStructure([
                'data' => [[
                    'id',
                    'name',
                    'slug',
                    'price',
                    'category_id',
                    'brand_id',
                    'status',
                    'category' => ['id', 'name', 'slug'],
                    'brand' => ['id', 'name', 'slug'],
                ]],
            ]);

        $this->getJson("/api/admin/products?keyword=mẫu+16&category_id={$category->id}&brand_id={$brand->id}&status=0")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'tai-nghe-mau-16');

        $this->getJson('/api/admin/products?all=1')
            ->assertOk()
            ->assertJsonCount(16, 'data');

        $this->getJson('/api/admin/products?per_page=100')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 50);
    }

    public function test_admin_products_store_creates_product_and_validates_input(): void
    {
        $category = Category::where('slug', 'tai-nghe')->firstOrFail();
        $brand = Brand::where('slug', 'anker')->firstOrFail();

        $response = $this->postJson('/api/admin/products', [
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'Dây chuyền bạc 925',
            'price' => 890000,
            'status' => 1,
        ]);

        $response->assertCreated()
            ->assertJsonPath('message', 'Thêm sản phẩm thành công.')
            ->assertJsonPath('data.name', 'Dây chuyền bạc 925')
            ->assertJsonPath('data.slug', 'day-chuyen-bac-925')
            ->assertJsonPath('data.price', '890000.00')
            ->assertJsonPath('data.category.id', $category->id)
            ->assertJsonPath('data.brand.id', $brand->id);

        $this->assertDatabaseHas('products', [
            'slug' => 'day-chuyen-bac-925',
            'category_id' => $category->id,
            'brand_id' => $brand->id,
        ]);

        $this->postJson('/api/admin/products', [
            'category_id' => 999999,
            'brand_id' => 999999,
            'name' => 'Dây chuyền bạc 925',
            'price' => -10,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['category_id', 'brand_id', 'slug', 'price']);
    }

    public function test_admin_products_show_and_update_with_unique_slug_ignore(): void
    {
        $product = Product::where('slug', 'tai-nghe-mau-15')->firstOrFail();
        $otherProduct = Product::where('slug', 'tai-nghe-mau-14')->firstOrFail();

        $this->getJson("/api/admin/products/{$product->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $product->id)
            ->assertJsonPath('data.slug', 'tai-nghe-mau-15')
            ->assertJsonPath('data.category.id', $product->category_id)
            ->assertJsonPath('data.brand.id', $product->brand_id);

        $this->getJson('/api/admin/products/999999')->assertNotFound();

        // Giữ nguyên slug của chính sản phẩm đang sửa -> hợp lệ.
        $this->putJson("/api/admin/products/{$product->id}", [
            'category_id' => $product->category_id,
            'brand_id' => $product->brand_id,
            'name' => 'Tai nghe mẫu 15 (Đã cập nhật)',
            'slug' => $product->slug,
            'price' => 420000,
            'status' => 0,
        ])->assertOk()
            ->assertJsonPath('message', 'Cập nhật sản phẩm thành công.')
            ->assertJsonPath('data.name', 'Tai nghe mẫu 15 (Đã cập nhật)')
            ->assertJsonPath('data.slug', 'tai-nghe-mau-15')
            ->assertJsonPath('data.price', '420000.00')
            ->assertJsonPath('data.status', 0);

        // Dùng slug trùng với sản phẩm khác -> 422.
        $this->putJson("/api/admin/products/{$product->id}", [
            'category_id' => $product->category_id,
            'brand_id' => $product->brand_id,
            'name' => 'Trùng slug',
            'slug' => $otherProduct->slug,
            'price' => 420000,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['slug']);
    }

    public function test_admin_products_destroy_blocks_referenced_products_and_deletes_unreferenced(): void
    {
        Schema::create('order_items', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_id');
        });

        Schema::create('stock_transaction_items', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_id');
        });

        $inOrder = Product::where('slug', 'tai-nghe-mau-1')->firstOrFail();
        $inStock = Product::where('slug', 'tai-nghe-mau-2')->firstOrFail();
        $deletable = Product::where('slug', 'tai-nghe-mau-3')->firstOrFail();

        DB::table('order_items')->insert(['product_id' => $inOrder->id]);
        DB::table('stock_transaction_items')->insert(['product_id' => $inStock->id]);

        $this->deleteJson("/api/admin/products/{$inOrder->id}")
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Không thể xóa: sản phẩm đang có trong đơn hàng.');

        $this->deleteJson("/api/admin/products/{$inStock->id}")
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Không thể xóa: sản phẩm đang có trong phiếu nhập/xuất kho.');

        $this->deleteJson("/api/admin/products/{$deletable->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Đã xóa sản phẩm.');

        $this->assertDatabaseMissing('products', ['id' => $deletable->id]);
    }

    public function test_admin_products_work_with_extended_quanly_phukien_columns(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->string('material', 100)->nullable();
            $table->string('gender', 20)->default('unisex');
            $table->decimal('sale_price', 12, 2)->nullable();
            $table->unsignedInteger('stock')->default(0);
            $table->string('thumbnail', 255)->nullable();
            $table->longText('description')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->timestamp('deleted_at')->nullable();
        });

        $category = Category::where('slug', 'tai-nghe')->firstOrFail();
        $brand = Brand::where('slug', 'anker')->firstOrFail();

        $created = $this->postJson('/api/admin/products', [
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'Nhẫn bạc thời trang',
            'material' => 'Bạc 925',
            'gender' => 'nu',
            'price' => 750000,
            'sale_price' => 680000,
            'stock' => 25,
            'thumbnail' => 'products/ring.jpg',
            'description' => 'Mô tả ngắn',
            'is_featured' => 1,
            'status' => 1,
        ]);

        $created->assertCreated()
            ->assertJsonPath('data.slug', 'nhan-bac-thoi-trang')
            ->assertJsonPath('data.material', 'Bạc 925')
            ->assertJsonPath('data.gender', 'nu')
            ->assertJsonPath('data.sale_price', '680000.00')
            ->assertJsonPath('data.stock', 25)
            ->assertJsonPath('data.thumbnail', 'products/ring.jpg')
            ->assertJsonPath('data.description', 'Mô tả ngắn')
            ->assertJsonPath('data.is_featured', 1);

        $id = $created->json('data.id');

        // Đảm bảo API công khai vẫn chỉ trả 4 trường cơ bản.
        $this->getJson('/api/products/nhan-bac-thoi-trang')
            ->assertOk()
            ->assertExactJson([
                'data' => [
                    'id' => $id,
                    'name' => 'Nhẫn bạc thời trang',
                    'slug' => 'nhan-bac-thoi-trang',
                    'price' => '750000.00',
                ],
            ]);
    }
}
