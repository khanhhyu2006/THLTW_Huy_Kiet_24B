<?php

namespace Tests\Feature;

use App\Models\Brand;
use Database\Seeders\ApiPracticeSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminBrandApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ApiPracticeSeeder::class);
    }

    public function test_admin_brands_index_supports_pagination_filters_and_all(): void
    {
        $this->getJson('/api/admin/brands')
            ->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('meta.total', 16)
            ->assertJsonPath('data.0.slug', 'thuong-hieu-an')
            ->assertJsonStructure([
                'data' => [[
                    'id',
                    'name',
                    'slug',
                    'sort_order',
                    'status',
                    'products_count',
                    'created_at',
                    'updated_at',
                ]],
            ]);

        $this->getJson('/api/admin/brands?keyword=Thương+hiệu+ẩn&status=0')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'thuong-hieu-an')
            ->assertJsonPath('data.0.status', 0)
            ->assertJsonPath('data.0.products_count', 0);

        $this->getJson('/api/admin/brands?keyword=Anker&status=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'anker')
            ->assertJsonPath('data.0.products_count', 16);

        $this->getJson('/api/admin/brands?all=1')
            ->assertOk()
            ->assertJsonCount(16, 'data');

        $this->getJson('/api/admin/brands?per_page=100')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 50);

        $this->getJson('/api/admin/brands?per_page=0')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 1);
    }

    public function test_admin_brands_store_creates_brand_and_validates_input(): void
    {
        $response = $this->postJson('/api/admin/brands', [
            'name' => 'PNJ Vàng Bạc',
            'sort_order' => 5,
            'status' => 1,
        ]);

        $response->assertCreated()
            ->assertJsonPath('message', 'Thêm thương hiệu thành công.')
            ->assertJsonPath('data.name', 'PNJ Vàng Bạc')
            ->assertJsonPath('data.slug', 'pnj-vang-bac')
            ->assertJsonPath('data.sort_order', 5)
            ->assertJsonPath('data.status', 1)
            ->assertJsonPath('data.products_count', 0);

        $this->assertDatabaseHas('brands', [
            'slug' => 'pnj-vang-bac',
            'sort_order' => 5,
            'status' => 1,
        ]);

        // Cho phép gửi slug riêng và tự chuẩn hóa.
        $this->postJson('/api/admin/brands', [
            'name' => 'DOJI',
            'slug' => '  Doji Official  ',
        ])->assertCreated()
            ->assertJsonPath('data.slug', 'doji-official')
            ->assertJsonPath('data.sort_order', 0)
            ->assertJsonPath('data.status', 1);

        // Kiểm tra dữ liệu không hợp lệ -> 422.
        $this->postJson('/api/admin/brands', [
            'name' => 'PNJ Vàng Bạc',
            'sort_order' => -1,
            'status' => 'invalid',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['slug', 'sort_order', 'status']);

        $this->postJson('/api/admin/brands', [
            'name' => '',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'slug']);
    }

    public function test_admin_brands_show_and_update_with_unique_slug_ignore(): void
    {
        $brand = Brand::where('slug', 'anker')->firstOrFail();
        $hiddenBrand = Brand::where('slug', 'thuong-hieu-an')->firstOrFail();
        $otherBrand = Brand::where('slug', 'samsung')->firstOrFail();

        $this->getJson("/api/admin/brands/{$brand->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $brand->id)
            ->assertJsonPath('data.slug', 'anker')
            ->assertJsonPath('data.products_count', 16);

        // Admin xem được cả thương hiệu đang ẩn.
        $this->getJson("/api/admin/brands/{$hiddenBrand->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $hiddenBrand->id)
            ->assertJsonPath('data.status', 0);

        $this->getJson('/api/admin/brands/999999')->assertNotFound();

        // Giữ nguyên slug của chính thương hiệu đang sửa -> hợp lệ.
        $this->putJson("/api/admin/brands/{$brand->id}", [
            'name' => 'Anker (Đã cập nhật)',
            'slug' => $brand->slug,
            'sort_order' => 99,
            'status' => 0,
        ])->assertOk()
            ->assertJsonPath('message', 'Cập nhật thương hiệu thành công.')
            ->assertJsonPath('data.name', 'Anker (Đã cập nhật)')
            ->assertJsonPath('data.slug', 'anker')
            ->assertJsonPath('data.sort_order', 99)
            ->assertJsonPath('data.status', 0);

        // Dùng slug trùng với thương hiệu khác -> 422.
        $this->putJson("/api/admin/brands/{$brand->id}", [
            'name' => 'Trùng slug',
            'slug' => $otherBrand->slug,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['slug']);
    }

    public function test_admin_brands_destroy_blocks_referenced_brands_and_deletes_unreferenced(): void
    {
        $referenced = Brand::where('slug', 'anker')->firstOrFail();
        $deletable = Brand::where('slug', 'samsung')->firstOrFail();

        $this->deleteJson("/api/admin/brands/{$referenced->id}")
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Không thể xóa: thương hiệu đang có sản phẩm liên quan.');

        $this->assertDatabaseHas('brands', ['id' => $referenced->id]);

        $this->deleteJson("/api/admin/brands/{$deletable->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Đã xóa thương hiệu.');

        $this->assertDatabaseMissing('brands', ['id' => $deletable->id]);
    }

    public function test_admin_brands_work_with_extended_quanly_phukien_columns_and_soft_delete(): void
    {
        Schema::table('brands', function (Blueprint $table): void {
            $table->dropIndex(['status', 'sort_order']);
            $table->dropColumn('sort_order');
            $table->string('logo', 255)->nullable();
            $table->text('description')->nullable();
            $table->timestamp('deleted_at')->nullable();
        });

        $created = $this->postJson('/api/admin/brands', [
            'name' => 'Swarovski',
            'logo' => 'brands/swarovski.png',
            'description' => 'Thương hiệu trang sức pha lê cao cấp',
            'sort_order' => 15,
            'status' => 1,
        ]);

        $created->assertCreated()
            ->assertJsonPath('data.slug', 'swarovski')
            ->assertJsonPath('data.logo', 'brands/swarovski.png')
            ->assertJsonPath('data.description', 'Thương hiệu trang sức pha lê cao cấp')
            ->assertJsonMissingPath('data.sort_order');

        $id = $created->json('data.id');

        // Đảm bảo API công khai vẫn chỉ trả 3 trường cơ bản.
        $this->getJson('/api/brands/swarovski')
            ->assertOk()
            ->assertExactJson([
                'data' => [
                    'id' => $id,
                    'name' => 'Swarovski',
                    'slug' => 'swarovski',
                ],
            ]);

        // Bản ghi xóa mềm bị loại khỏi danh sách và trả 404 trên show/update/destroy.
        DB::table('brands')->where('id', $id)->update(['deleted_at' => now()]);

        $this->getJson('/api/admin/brands?keyword=Swarovski')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->getJson("/api/admin/brands/{$id}")->assertNotFound();
        $this->putJson("/api/admin/brands/{$id}", ['name' => 'Swarovski 2'])->assertNotFound();
        $this->deleteJson("/api/admin/brands/{$id}")->assertNotFound();
    }
}
