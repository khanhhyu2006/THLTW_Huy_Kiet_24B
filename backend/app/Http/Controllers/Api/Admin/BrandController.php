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
            // ko lay nhung thuong hieu da xoa mem (soft delete)
            ->when(method_exists(Brand::class, 'bootSoftDeletes'), fn ($q) => $q->whereNull('deleted_at'))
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

        $brand->update($this->filterBrandColumns($request->validated()));

        return (new BrandResource($brand->refresh()->loadCount($this->productsCountConstraint())))
            ->additional(['message' => 'Cập nhật thương hiệu thành công.']);
    }

    

    // xoa mem thuong hieu (soft delete)
    public function softDelete(Brand $brand): JsonResponse
    {
        // Kiểm tra xem thương hiệu có sản phẩm liên quan hay không trước khi xóa.
       if ($brand->products()->exists()) {
            return response()->json(['message' => 'Không thể xóa thương hiệu này vì vẫn còn sản phẩm liên quan.'], 400);
        }
        $brand->delete();

        return response()->json(['message' => 'Thương hiệu đã được xóa thành công.']);
    }
    // danh sach cac thuong hieu da xoa mem
    public function trash(Request $request): AnonymousResourceCollection
    {
        // Lấy danh sách các thương hiệu đã bị xóa mềm (soft deleted)
        $query =Brand ::onlyTrashed() 
            ->withCount($this->productsCountConstraint())
            ->when($request->filled('keyword'), fn ($q) => $q 
            ->where('name', 'like', '%' . $request->input('keyword') . '%')) 
            ->orderByDesc('deleted_at');
            $perPage = max(1, min($request->integer('per_page', 10), 50));
        $brands = $query->paginate($perPage)->withQueryString();
        return BrandResource::collection($query->paginate($perPage)->withQueryString());


    }
    // khoi phuc thuong hieu da xoa mem
    public function restore(int $id): JsonResponse
    {
        $brand = Brand::onlyTrashed()->find($id);
        $Brand = response();
        if (!$brand) {
            return response()->json(['message' => 'Không tìm thấy thương hiệu đã xóa mềm.'], 404);
        }

        $brand->restore();

        return response()->json(['message' => 'Thương hiệu đã được khôi phục thành công.']);

    }
    // xoa vinh vien thuong hieu (force delete)
    public function destroy(int $id): JsonResponse
    {
        $brand = Brand::onlyTrashed()->find($id);

        if (!$brand) {
            return response()->json(['message' => 'Không tìm thấy thương hiệu đã xóa mềm.'], 404);
        }

        // Kiểm tra xem thương hiệu có sản phẩm liên quan hay không trước khi xóa vĩnh viễn.
        if ($brand->products()->exists()) {
            return response()->json(['message' => 'Không thể xóa vĩnh viễn thương hiệu này vì vẫn còn sản phẩm liên quan.'], 400);
        }

        $brand->forceDelete();

        return response()->json(['message' => 'Thương hiệu đã được xóa vĩnh viễn thành công.']);
    }

    private function filterBrandColumns(array $validated): array
    {
        return Arr::only($validated, Schema::getColumnListing('brands'));
    }

    private function productsCountConstraint(): array
    {
        return [
            'products' => fn ($query) => $query->when(
                Schema::hasColumn('products', 'deleted_at'),
                fn ($q) => $q->whereNull('deleted_at')
            ),
        ];
    }

    private function abortIfSoftDeleted(Brand $brand): void
    {
        if (Schema::hasColumn('brands', 'deleted_at') && $brand->getAttribute('deleted_at') !== null) {
            abort(404);
        }
    }
}
