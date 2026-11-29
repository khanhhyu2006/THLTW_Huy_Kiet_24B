<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BrandResource;
use App\Models\Brand;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Schema;

class BrandController extends Controller
{
    private const DEFAULT_PER_PAGE = 12;

    private const MAX_PER_PAGE = 100;

    // Phân trang danh sách thương hiệu đang hiển thị.
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = $this->resolvePerPage($request);

        $brands = $this->visibleBrands()
            ->when(Schema::hasColumn('brands', 'sort_order'), fn ($query) => $query->orderBy('sort_order'))
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();

        return BrandResource::collection($brands);
    }

    // Tra thương hiệu công khai theo slug.
    public function show(string $slug): BrandResource
    {
        $brand = $this->visibleBrands()->where('slug', $slug)->firstOrFail();

        return new BrandResource($brand);
    }

    // Tra thương hiệu công khai bằng khóa chính.
    public function showById(string $id): BrandResource
    {
        $brand = $this->visibleBrands()->findOrFail($id);

        return new BrandResource($brand);
    }

    // Dùng chung bộ lọc hiển thị cho danh sách và chi tiết thương hiệu.
    private function visibleBrands(): Builder
    {
        return Brand::active()
            ->when(Schema::hasColumn('brands', 'deleted_at'), fn ($query) => $query->whereNull('deleted_at'));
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
