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

class CatalogApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ApiPracticeSeeder::class);
    }

    public function test_categories_index_returns_paginated_active_categories_in_order(): void
    {
        for ($i = 1; $i <= 10; $i++) {
            Category::create([
                'name' => "Danh mục mở rộng $i",
                'slug' => "danh-muc-mo-rong-$i",
                'sort_order' => 100 + $i,
                'status' => 1,
            ]);
        }

        $page1 = $this->getJson('/api/categories');

        $page1->assertOk()
            ->assertJsonCount(12, 'data')
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.per_page', 12)
            ->assertJsonPath('meta.total', 14)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonStructure([
                'data' => [['id', 'name', 'slug']],
                'links' => ['first', 'last', 'prev', 'next'],
                'meta' => ['current_page', 'from', 'last_page', 'per_page', 'to', 'total'],
            ]);

        $slugsPage1 = collect($page1->json('data'))->pluck('slug')->all();
        $this->assertNotContains('danh-muc-an', $slugsPage1);
        $this->assertNotContains('phu-kien-an', $slugsPage1);
        $this->assertSame(['dien-thoai', 'sac-cap', 'phu-kien', 'tai-nghe'], array_slice($slugsPage1, 0, 4));

        $page2 = $this->getJson('/api/categories?page=2');

        $page2->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.current_page', 2);
    }

    public function test_categories_show_by_slug_and_id(): void
    {
        $active = Category::where('slug', 'phu-kien')->firstOrFail();
        $hidden = Category::where('slug', 'danh-muc-an')->firstOrFail();

        $this->getJson('/api/categories/phu-kien')
            ->assertOk()
            ->assertExactJson([
                'data' => [
                    'id' => $active->id,
                    'name' => 'Phụ kiện',
                    'slug' => 'phu-kien',
                ],
            ]);

        $this->getJson("/api/categories/id/{$active->id}")
            ->assertOk()
            ->assertExactJson([
                'data' => [
                    'id' => $active->id,
                    'name' => 'Phụ kiện',
                    'slug' => 'phu-kien',
                ],
            ]);

        $this->getJson('/api/categories/danh-muc-an')->assertNotFound();
        $this->getJson('/api/categories/khong-co-that')->assertNotFound();
        $this->getJson("/api/categories/id/{$hidden->id}")->assertNotFound();
        $this->getJson('/api/categories/id/999999')->assertNotFound();
        $this->getJson('/api/categories/id/abc')->assertNotFound();
    }

    public function test_brands_index_returns_paginated_active_brands_in_order(): void
    {
        $page1 = $this->getJson('/api/brands');

        $page1->assertOk()
            ->assertJsonCount(12, 'data')
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.per_page', 12)
            ->assertJsonPath('meta.total', 15)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('data.0.slug', 'anker')
            ->assertJsonPath('data.1.slug', 'samsung')
            ->assertJsonStructure([
                'data' => [['id', 'name', 'slug']],
                'links' => ['first', 'last', 'prev', 'next'],
                'meta' => ['current_page', 'from', 'last_page', 'per_page', 'to', 'total'],
            ]);

        $page2 = $this->getJson('/api/brands?page=2');

        $page2->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.total', 15);

        $allSlugs = array_merge(
            collect($page1->json('data'))->pluck('slug')->all(),
            collect($page2->json('data'))->pluck('slug')->all()
        );
        $this->assertNotContains('thuong-hieu-an', $allSlugs);
    }

    public function test_brands_index_supports_safe_custom_per_page(): void
    {
        $response = $this->getJson('/api/brands?per_page=5&page=2');

        $response->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.per_page', 5)
            ->assertJsonPath('meta.last_page', 3);

        $this->assertStringContainsString('per_page=5', (string) $response->json('links.next'));

        $this->getJson('/api/brands?per_page=0')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 12);

        $this->getJson('/api/brands?per_page=500')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 100);
    }

    public function test_brands_show_by_slug_and_id(): void
    {
        $active = Brand::where('slug', 'anker')->firstOrFail();
        $hidden = Brand::where('slug', 'thuong-hieu-an')->firstOrFail();

        $this->getJson('/api/brands/anker')
            ->assertOk()
            ->assertExactJson([
                'data' => [
                    'id' => $active->id,
                    'name' => 'Anker',
                    'slug' => 'anker',
                ],
            ]);

        $this->getJson("/api/brands/id/{$active->id}")
            ->assertOk()
            ->assertExactJson([
                'data' => [
                    'id' => $active->id,
                    'name' => 'Anker',
                    'slug' => 'anker',
                ],
            ]);

        $this->getJson('/api/brands/thuong-hieu-an')->assertNotFound();
        $this->getJson('/api/brands/khong-co-that')->assertNotFound();
        $this->getJson("/api/brands/id/{$hidden->id}")->assertNotFound();
        $this->getJson('/api/brands/id/999999')->assertNotFound();
        $this->getJson('/api/brands/id/abc')->assertNotFound();
    }

    public function test_brands_work_without_sort_order_column_and_exclude_soft_deleted(): void
    {
        Schema::table('brands', function (Blueprint $table): void {
            $table->dropIndex(['status', 'sort_order']);
            $table->dropColumn('sort_order');
            $table->timestamp('deleted_at')->nullable();
        });

        $deletedBrand = Brand::where('slug', 'anker')->firstOrFail();
        DB::table('brands')->where('id', $deletedBrand->id)->update(['deleted_at' => now()]);

        $response = $this->getJson('/api/brands');

        $response->assertOk()
            ->assertJsonPath('meta.total', 14)
            ->assertJsonPath('data.0.slug', 'samsung');

        $this->getJson('/api/brands/anker')->assertNotFound();
        $this->getJson("/api/brands/id/{$deletedBrand->id}")->assertNotFound();
    }

    public function test_products_index_returns_paginated_active_products_latest_first(): void
    {
        $page1 = $this->getJson('/api/products');

        $page1->assertOk()
            ->assertJsonCount(12, 'data')
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.per_page', 12)
            ->assertJsonPath('meta.total', 15)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('data.0.slug', 'tai-nghe-mau-15')
            ->assertJsonPath('data.0.price', '350000.00')
            ->assertJsonStructure([
                'data' => [['id', 'name', 'slug', 'price']],
                'links' => ['first', 'last', 'prev', 'next'],
                'meta' => ['current_page', 'from', 'last_page', 'per_page', 'to', 'total'],
            ]);

        $page2 = $this->getJson('/api/products?page=2');

        $page2->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('data.2.slug', 'tai-nghe-mau-1');

        $allSlugs = array_merge(
            collect($page1->json('data'))->pluck('slug')->all(),
            collect($page2->json('data'))->pluck('slug')->all()
        );
        $this->assertNotContains('tai-nghe-mau-16', $allSlugs);
    }

    public function test_products_index_supports_safe_custom_per_page(): void
    {
        $response = $this->getJson('/api/products?per_page=5&page=2');

        $response->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.per_page', 5)
            ->assertJsonPath('meta.last_page', 3);

        $this->assertStringContainsString('per_page=5', (string) $response->json('links.next'));

        $this->getJson('/api/products?per_page=-3')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 12);

        $this->getJson('/api/products?per_page=999')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 100);
    }

    public function test_products_show_by_slug_and_id(): void
    {
        $active = Product::where('slug', 'tai-nghe-mau-15')->firstOrFail();
        $hidden = Product::where('slug', 'tai-nghe-mau-16')->firstOrFail();

        $this->getJson('/api/products/tai-nghe-mau-15')
            ->assertOk()
            ->assertExactJson([
                'data' => [
                    'id' => $active->id,
                    'name' => 'Tai nghe mẫu 15',
                    'slug' => 'tai-nghe-mau-15',
                    'price' => '350000.00',
                ],
            ]);

        $this->getJson("/api/products/id/{$active->id}")
            ->assertOk()
            ->assertExactJson([
                'data' => [
                    'id' => $active->id,
                    'name' => 'Tai nghe mẫu 15',
                    'slug' => 'tai-nghe-mau-15',
                    'price' => '350000.00',
                ],
            ]);

        $this->getJson('/api/products/tai-nghe-mau-16')->assertNotFound();
        $this->getJson('/api/products/khong-co-that')->assertNotFound();
        $this->getJson("/api/products/id/{$hidden->id}")->assertNotFound();
        $this->getJson('/api/products/id/999999')->assertNotFound();
        $this->getJson('/api/products/id/abc')->assertNotFound();
    }

    public function test_products_exclude_soft_deleted_records_when_deleted_at_column_exists(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->timestamp('deleted_at')->nullable();
        });

        $deletedProduct = Product::where('slug', 'tai-nghe-mau-15')->firstOrFail();
        DB::table('products')->where('id', $deletedProduct->id)->update(['deleted_at' => now()]);

        $this->getJson('/api/products')
            ->assertOk()
            ->assertJsonPath('meta.total', 14)
            ->assertJsonPath('data.0.slug', 'tai-nghe-mau-14');

        $this->getJson('/api/products/tai-nghe-mau-15')->assertNotFound();
        $this->getJson("/api/products/id/{$deletedProduct->id}")->assertNotFound();
    }

    public function test_api_routes_always_return_json_errors_without_accept_header(): void
    {
        $response = $this->get('/api/brands/khong-co-that');

        $response->assertNotFound()
            ->assertHeader('content-type', 'application/json')
            ->assertJsonStructure(['message']);
    }

    public function test_api_practice_seeder_is_idempotent(): void
    {
        $this->seed(ApiPracticeSeeder::class);

        $this->assertSame(6, Category::count());
        $this->assertSame(16, Brand::count());
        $this->assertSame(16, Product::count());
    }
}
