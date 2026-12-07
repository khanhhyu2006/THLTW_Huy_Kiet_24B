<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\BrandRequest;
use App\Http\Resources\BrandResource;
use App\Models\Brand;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BrandController extends Controller
{
    // GET /api/admin/brands?page=&per_page=&keyword=&status=&all=
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Brand::withCount($this->productsCountConstraint())
            ->when(Schema::hasColumn('brands', 'deleted_at'), fn ($q) => $q->whereNull('deleted_at'))
            ->when($request->filled('keyword'), fn ($q) => $q->where('name', 'like', '%' . $request->input('keyword') . '%'))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->integer('status')))
            ->orderByDesc('id');

        // ?all=1 -> trả toàn bộ danh sách không phân trang (dùng cho ô chọn thương hiệu).
        if ($request->boolean('all')) {
            return BrandResource::collection($query->get());
        }

        // Giới hạn per_page trong khoảng 1..50, mặc định 10.
        $perPage = max(1, min($request->integer('per_page', 10), 50));

        $brands = $query->paginate($perPage)->withQueryString();

        return BrandResource::collection($brands);
    }

    // POST /api/admin/brands
    public function store(BrandRequest $request): JsonResponse
    {
        $brand = Brand::create($this->filterBrandColumns($request->validated()));

        return (new BrandResource($brand->refresh()->loadCount($this->productsCountConstraint())))
            ->additional(['message' => 'Thêm thương hiệu thành công.'])
            ->response()
            ->setStatusCode(201);
    }

    // GET /api/admin/brands/{brand}
    public function show(Brand $brand): BrandResource
    {
        $this->abortIfSoftDeleted($brand);

        $brand->loadCount($this->productsCountConstraint());

        return new BrandResource($brand);
    }

    // PUT/PATCH /api/admin/brands/{brand}
    public function update(BrandRequest $request, Brand $brand): BrandResource
    {
        $this->abortIfSoftDeleted($brand);

        $brand->update($                                                                                                                                                                                                                                                                                    this->filterBrandColumns($request->validated()));

        return (new BrandResource($brand->refresh()->loadCount($this->productsCountConstraint())))
            ->additional(['message' => 'Cập nhật thương hiệu thành công.']);
    }

    // DELETE /api/admin/brands/{brand}
    public function destroy(Brand $brand): JsonResponse
    {
        $this->abortIfSoftDeleted($brand);

        // Không xóa thương hiệu đang có sản phẩm liên quan (khóa ngoại products.brand_id).
        if (Schema::hasTable('products')
            && DB::table('products')->where('brand_id', $brand->id)->exists()) {
            return response()->json(
                ['message' => 'Không thể xóa: thương hiệu đang có sản phẩm liên quan.'],
                422
            );
        }

        $brand->delete();

        return response()->json(['message' => 'Đã xóa thương hiệu.']);
    }

    // Giữ lại các cột thực sự tồn tại trên bảng brands để tương thích cả migration lẫn CSDL quanly_phukien.
    private function filterBrandColumns(array $validated): array
    {
        return Arr::only($validated, Schema::getColumnListing('brands'));
    }

    // Đếm sản phẩm thuộc thương hiệu và bỏ qua bản ghi đã xóa mềm nếu bảng products có cột deleted_at.
    private function productsCountConstraint(): array
    {
        return [
            'products' => fn ($query) => $query->when(
                Schema::hasColumn('products', 'deleted_at'),
                fn ($q) => $q->whereNull('deleted_at')
            ),
        ];
    }

    // Trả 404 nếu thương hiệu đã bị xóa mềm trong CSDL có cột deleted_at.
    private function abortIfSoftDeleted(Brand $brand): void
    {
        if (Schema::hasColumn('brands', 'deleted_at') && $brand->getAttribute('deleted_at') !== null) {
            abort(404);
        }
    }
}
