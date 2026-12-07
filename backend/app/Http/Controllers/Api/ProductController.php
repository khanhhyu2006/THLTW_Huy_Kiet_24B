<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Schema;

class ProductController extends Controller
{
    private const DEFAULT_PER_PAGE = 12;

    private const MAX_PER_PAGE = 100;

    // Lấy sản phẩm đang hiển thị, mới nhất trước, mặc định 12 mục mỗi trang.
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = $this->resolvePerPage($request);

        $products = $this->visibleProducts()
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        return ProductResource::collection($products);
    }

    // Tra sản phẩm công khai theo slug.
    public function show(string $slug): ProductResource
    {
        return new ProductResource($this->visibleProducts()->where('slug', $slug)->firstOrFail());
    }

    // Tra sản phẩm công khai bằng khóa chính.
    public function showById(string $id): ProductResource
    {
        return new ProductResource($this->visibleProducts()->findOrFail($id));
    }

    // Dùng chung bộ lọc hiển thị cho danh sách và chi tiết.
    private function visibleProducts(): Builder
    {
        return Product::active()
            ->when(Schema::hasColumn('products', 'deleted_at'), fn ($query) => $query->whereNull('deleted_at'));
    }

    // Đọc tham số per_page an toàn, mặc định 12 mục mỗi trang.
    private function resolvePerPage(Request $request): int
    {
        $perPage = (int) $request->query('per_page', self::DEFAULT_PER_PAGE);

        if ($perPage < 1) {
            return self::DEFAULT_PER_PAGE;
        } 

        return min($perPage, self::MAX_PER_PAGE);
    }
}
