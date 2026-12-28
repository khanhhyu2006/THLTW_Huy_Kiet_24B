<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    // GET /api/admin/products?page=&per_page=&keyword=&category_id=&brand_id=&status=&all=
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Product::with(['category', 'brand'])->orderBy('id');

        return $this->respondFilteredList($request, $query);
    }

    // GET /api/admin/products/trashed?page=&per_page=&keyword=&category_id=&brand_id=&status=&all=
    public function trashed(Request $request): AnonymousResourceCollection
    {
        $query = Product::onlyTrashed()
            ->with([
                'category' => fn ($q) => $q->withTrashed(),
                'brand' => fn ($q) => $q->withTrashed(),
            ])
            ->orderByDesc('deleted_at')
            ->orderByDesc('id');

        return $this->respondFilteredList($request, $query);
    }

    // GET /api/admin/products/trashed/{product} (xem chi tiết sản phẩm trong thùng rác)
    public function showTrashed(Product $product): JsonResponse|ProductResource
    {
        if (! $product->trashed()) {
            return response()->json(
                ['message' => 'Không tìm thấy sản phẩm trong thùng rác.'],
                404
            );
        }

        $product->load([
            'category' => fn ($q) => $q->withTrashed(),
            'brand' => fn ($q) => $q->withTrashed(),
        ]);

        return new ProductResource($product);
    }

    // POST /api/admin/products
    public function store(ProductRequest $request): JsonResponse
    {
        $data = $request->validated();
        if ($request->hasFile('thumbnail')) {
            $data['thumbnail'] = $request->file('thumbnail')->store('products', 'public');
        }

        $product = Product::create($data);

        return (new ProductResource($product->refresh()->load(['category', 'brand'])))
            ->additional(['message' => 'Thêm sản phẩm thành công.'])
            ->response()
            ->setStatusCode(201);
    }

    // GET /api/admin/products/{product}
    public function show(Product $product): ProductResource
    {
        $product->load(['category', 'brand']);

        return new ProductResource($product);
    }

    // PUT/PATCH /api/admin/products/{product}
    public function update(ProductRequest $request, Product $product): ProductResource
    {
        $data = $request->validated();
        if ($request->hasFile('thumbnail')) {
            if ($product->thumbnail && Storage::disk('public')->exists($product->thumbnail)) {
                Storage::disk('public')->delete($product->thumbnail);
            }
            $data['thumbnail'] = $request->file('thumbnail')->store('products', 'public');
        } else {
            unset($data['thumbnail']);
        }

        $product->update($data);

        return (new ProductResource($product->refresh()->load(['category', 'brand'])))
            ->additional(['message' => 'Cập nhật sản phẩm thành công.']);
    }

    // DELETE /api/admin/products/{product} (xóa mềm - chuyển vào thùng rác)
    public function destroy(Product $product): JsonResponse
    {
        $product->delete();

        return response()->json(['message' => 'Đã xóa mềm sản phẩm.']);
    }

    // POST/PATCH /api/admin/products/{product}/restore (khôi phục từ thùng rác)
    public function restore(Product $product): JsonResponse|ProductResource
    {
        if (! $product->trashed()) {
            return response()->json(
                ['message' => 'Sản phẩm chưa bị xóa mềm.'],
                422
            );
        }

        $product->restore();

        return (new ProductResource($product->refresh()->load(['category', 'brand'])))
            ->additional(['message' => 'Khôi phục sản phẩm thành công.']);
    }

    // DELETE /api/admin/products/{product}/force (xóa vĩnh viễn khỏi CSDL)
    public function forceDelete(Product $product): JsonResponse
    {
        // Không xóa vĩnh viễn sản phẩm đang có trong đơn hàng (khóa ngoại order_items.product_id).
        if (Schema::hasTable('order_items')
            && DB::table('order_items')->where('product_id', $product->id)->exists()) {
            return response()->json(
                ['message' => 'Không thể xóa vĩnh viễn: sản phẩm đang có trong đơn hàng.'],
                422
            );
        }

        // Không xóa vĩnh viễn sản phẩm đã phát sinh phiếu nhập/xuất kho (khóa ngoại stock_transaction_items.product_id).
        if (Schema::hasTable('stock_transaction_items')
            && DB::table('stock_transaction_items')->where('product_id', $product->id)->exists()) {
            return response()->json(
                ['message' => 'Không thể xóa vĩnh viễn: sản phẩm đang có trong phiếu nhập/xuất kho.'],
                422
            );
        }

        if ($product->thumbnail && Storage::disk('public')->exists($product->thumbnail)) {
            Storage::disk('public')->delete($product->thumbnail);
        }

        $product->forceDelete();

        return response()->json(['message' => 'Đã xóa vĩnh viễn sản phẩm.']);
    }

    // Dùng chung bộ lọc và phân trang cho danh sách hoạt động và thùng rác.
    private function respondFilteredList(Request $request, Builder $query): AnonymousResourceCollection
    {
        $query
            ->when($request->filled('keyword'), fn ($q) => $q->where('name', 'like', '%' . $request->input('keyword') . '%'))
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->integer('category_id')))
            ->when($request->filled('brand_id'), fn ($q) => $q->where('brand_id', $request->integer('brand_id')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->integer('status')));

        // ?all=1 -> trả toàn bộ danh sách không phân trang.
        if ($request->boolean('all')) {
            return ProductResource::collection($query->get());
        }

        // Giới hạn per_page trong khoảng 1..50, mặc định 10.
        $perPage = max(1, min($request->integer('per_page', 10), 50));

        $products = $query->paginate($perPage)->withQueryString();

        return ProductResource::collection($products);
    }

    
}