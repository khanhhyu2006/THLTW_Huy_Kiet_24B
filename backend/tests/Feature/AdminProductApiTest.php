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
                    'created_at',
                    'updated_at',
                    'deleted_at',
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

    public function test_admin_products_destroy_soft_deletes_and_hides_from_active_and_public_endpoints(): void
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
        $unreferenced = Product::where('slug', 'tai-nghe-mau-3')->firstOrFail();
        $brand = Brand::where('slug', 'anker')->firstOrFail();

        DB::table('order_items')->insert(['product_id' => $inOrder->id]);
        DB::table('stock_transaction_items')->insert(['product_id' => $inStock->id]);

        // Xóa mềm cho phép ẩn cả sản phẩm đã từng nằm trong đơn hàng/phiếu kho mà không mất lịch sử.
        foreach ([$inOrder, $inStock, $unreferenced] as $product) {
            $this->deleteJson("/api/admin/products/{$product->id}")
                ->assertOk()
                ->assertJsonPath('message', 'Đã xóa mềm sản phẩm.');

            $this->assertSoftDeleted('products', ['id' => $product->id]);
        }

        // Sản phẩm đã xóa mềm không còn xuất hiện ở danh sách hoạt động, chi tiết/sửa/xóa và API công khai.
        $this->getJson('/api/admin/products')
            ->assertOk()
            ->assertJsonPath('meta.total', 13);

        $this->getJson("/api/admin/products/{$unreferenced->id}")->assertNotFound();
        $this->putJson("/api/admin/products/{$unreferenced->id}", [
            'category_id' => $unreferenced->category_id,
            'brand_id' => $unreferenced->brand_id,
            'name' => 'Không được cập nhật',
            'price' => 300000,
        ])->assertNotFound();
        $this->deleteJson("/api/admin/products/{$unreferenced->id}")->assertNotFound();

        $this->getJson('/api/products')
            ->assertOk()
            ->assertJsonPath('meta.total', 12);
        $this->getJson("/api/products/{$unreferenced->slug}")->assertNotFound();
        $this->getJson("/api/products/id/{$unreferenced->id}")->assertNotFound();

        // Số lượng sản phẩm của thương hiệu không tính các sản phẩm đã xóa mềm.
        $this->assertSame(13, $brand->products()->count());

        // Không cho phép tạo trùng slug với sản phẩm đang nằm trong thùng rác (tránh lỗi unique CSDL).
        $this->postJson('/api/admin/products', [
            'category_id' => $unreferenced->category_id,
            'brand_id' => $unreferenced->brand_id,
            'name' => 'Sản phẩm trùng slug thùng rác',
            'slug' => $unreferenced->slug,
            'price' => 250000,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['slug']);
    }

    public function test_admin_products_trashed_lists_and_filters_soft_deleted_products(): void
    {
        $category = Category::where('slug', 'tai-nghe')->firstOrFail();
        $brand = Brand::where('slug', 'anker')->firstOrFail();

        $first = Product::where('slug', 'tai-nghe-mau-1')->firstOrFail();
        $second = Product::where('slug', 'tai-nghe-mau-16')->firstOrFail();

        $first->delete();
        DB::table('products')->where('id', $first->id)->update(['deleted_at' => now()->subMinute()]);
        $second->delete();

        $this->getJson('/api/admin/products/trashed')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.slug', 'tai-nghe-mau-16')
            ->assertJsonPath('data.1.slug', 'tai-nghe-mau-1')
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
                    'deleted_at',
                ]],
            ]);

        $this->getJson("/api/admin/products/trashed?keyword=mẫu+16&category_id={$category->id}&brand_id={$brand->id}&status=0")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'tai-nghe-mau-16');

        $this->getJson('/api/admin/products/trashed?all=1')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson('/api/admin/products/trashed?per_page=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.per_page', 1);

        // Hỗ trợ cả alias /api/admin/products/trash.
        $this->getJson('/api/admin/products/trash')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_admin_products_show_trashed_returns_only_soft_deleted_product(): void
    {
        $active = Product::where('slug', 'tai-nghe-mau-14')->firstOrFail();
        $trashed = Product::where('slug', 'tai-nghe-mau-15')->firstOrFail();
        $trashed->delete();

        // Sản phẩm đã xóa mềm không hiện ở route show thường, nhưng xem được qua route thùng rác.
        $this->getJson("/api/admin/products/{$trashed->id}")->assertNotFound();

        $this->getJson("/api/admin/products/trashed/{$trashed->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $trashed->id)
            ->assertJsonPath('data.slug', 'tai-nghe-mau-15')
            ->assertJsonPath('data.category.id', $trashed->category_id)
            ->assertJsonPath('data.brand.id', $trashed->brand_id)
            ->assertJsonStructure([
                'data' => ['id', 'name', 'slug', 'price', 'category', 'brand', 'deleted_at'],
            ]);

        // Hỗ trợ cả alias /api/admin/products/trash/{product}.
        $this->getJson("/api/admin/products/trash/{$trashed->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $trashed->id);

        // Vẫn hiển thị đầy đủ category & brand kể cả khi danh mục/thương hiệu cũng đã xóa mềm.
        $trashed->category()->delete();
        $trashed->brand()->delete();

        $this->getJson("/api/admin/products/trashed/{$trashed->id}")
            ->assertOk()
            ->assertJsonPath('data.category.id', $trashed->category_id)
            ->assertJsonPath('data.brand.id', $trashed->brand_id);

        // Sản phẩm chưa xóa mềm hoặc không tồn tại -> 404.
        $this->getJson("/api/admin/products/trashed/{$active->id}")
            ->assertNotFound()
            ->assertJsonPath('message', 'Không tìm thấy sản phẩm trong thùng rác.');

        $this->getJson('/api/admin/products/trashed/999999')->assertNotFound();
        $this->getJson('/api/admin/products/trashed/abc')->assertNotFound();
    }

    public function test_admin_products_restore_recovers_soft_deleted_product(): void
    {
        $active = Product::where('slug', 'tai-nghe-mau-13')->firstOrFail();
        $viaPost = Product::where('slug', 'tai-nghe-mau-15')->firstOrFail();
        $viaPatch = Product::where('slug', 'tai-nghe-mau-14')->firstOrFail();

        $viaPost->delete();
        $viaPatch->delete();

        // Khôi phục bằng POST.
        $this->postJson("/api/admin/products/{$viaPost->id}/restore")
            ->assertOk()
            ->assertJsonPath('message', 'Khôi phục sản phẩm thành công.')
            ->assertJsonPath('data.id', $viaPost->id)
            ->assertJsonPath('data.deleted_at', null)
            ->assertJsonPath('data.category.id', $viaPost->category_id)
            ->assertJsonPath('data.brand.id', $viaPost->brand_id);

        $this->assertNotSoftDeleted('products', ['id' => $viaPost->id]);
        $this->getJson("/api/admin/products/{$viaPost->id}")->assertOk();
        $this->getJson("/api/products/{$viaPost->slug}")->assertOk();

        // Khôi phục bằng PATCH.
        $this->patchJson("/api/admin/products/{$viaPatch->id}/restore")
            ->assertOk()
            ->assertJsonPath('message', 'Khôi phục sản phẩm thành công.')
            ->assertJsonPath('data.deleted_at', null);

        $this->assertNotSoftDeleted('products', ['id' => $viaPatch->id]);

        $this->getJson('/api/admin/products/trashed')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        // Sản phẩm chưa xóa mềm -> 422; không tồn tại hoặc ID sai định dạng -> 404.
        $this->postJson("/api/admin/products/{$active->id}/restore")
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Sản phẩm chưa bị xóa mềm.');

        $this->postJson('/api/admin/products/999999/restore')->assertNotFound();
        $this->postJson('/api/admin/products/abc/restore')->assertNotFound();
    }

    public function test_admin_products_force_delete_blocks_referenced_products_and_permanently_deletes_unreferenced(): void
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

        $inOrder->delete();
        $inStock->delete();
        $deletable->delete();

        $this->deleteJson("/api/admin/products/{$inOrder->id}/force")
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Không thể xóa vĩnh viễn: sản phẩm đang có trong đơn hàng.');
        $this->assertSoftDeleted('products', ['id' => $inOrder->id]);

        $this->deleteJson("/api/admin/products/{$inStock->id}/force")
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Không thể xóa vĩnh viễn: sản phẩm đang có trong phiếu nhập/xuất kho.');
        $this->assertSoftDeleted('products', ['id' => $inStock->id]);

        $this->deleteJson("/api/admin/products/{$deletable->id}/force")
            ->assertOk()
            ->assertJsonPath('message', 'Đã xóa vĩnh viễn sản phẩm.');
        $this->assertDatabaseMissing('products', ['id' => $deletable->id]);

        // Gọi xóa vĩnh viễn lại lần nữa hoặc ID không tồn tại -> 404.
        $this->deleteJson("/api/admin/products/{$deletable->id}/force")->assertNotFound();
        $this->deleteJson('/api/admin/products/999999/force')->assertNotFound();
        $this->deleteJson('/api/admin/products/abc/force')->assertNotFound();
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
