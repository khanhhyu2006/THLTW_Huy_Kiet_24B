<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ProductController extends Controller
{
    // GET /api/admin/products?page=&per_page=&keyword=&category_id=&brand_id=&status=&all=
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Product::with(['category', 'brand'])
            ->when(Schema::hasColumn('products', 'deleted_at'), fn ($q) => $q->whereNull('deleted_at'))
            ->when($request->filled('keyword'), fn ($q) => $q->where('name', 'like', '%' . $request->input('keyword') . '%'))
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->integer('category_id')))
            ->when($request->filled('brand_id'), fn ($q) => $q->where('brand_id', $request->integer('brand_id')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->integer('status')))
            ->orderByDesc('id');

        // ?all=1 -> trả toàn bộ danh sách không phân trang.
        if ($request->boolean('all')) {
            return ProductResource::collection($query->get());
        }

        // Giới hạn per_page trong khoảng 1..50, mặc định 10.
        $perPage = max(1, min($request->integer('per_page', 10), 50));

        $products = $query->paginate($perPage)->withQueryString();

        return ProductResource::collection($products);
    }

    // POST /api/admin/products
    public function store(ProductRequest $request): JsonResponse
    {
        $product = Product::create($request->validated());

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

    // PUT /api/admin/products/{product}
    public function update(ProductRequest $request, Product $product): ProductResource
    {
        $product->update($request->validated());

        return (new ProductResource($product->refresh()->load(['category', 'brand'])))
            ->additional(['message' => 'Cập nhật sản phẩm thành công.']);
    }

    // DELETE /api/admin/products/{product}
    public function destroy(Product $product): JsonResponse
    {
        // Không xóa sản phẩm đang có trong đơn hàng (khóa ngoại order_items.product_id).
        if (Schema::hasTable('order_items')
            && DB::table('order_items')->where('product_id', $product->id)->exists()) {
            return response()->json(
                ['message' => 'Không thể xóa: sản phẩm đang có trong đơn hàng.'],
                422
            );
        }

        // Không xóa sản phẩm đã phát sinh phiếu nhập/xuất kho (khóa ngoại stock_transaction_items.product_id).
        if (Schema::hasTable('stock_transaction_items')
            && DB::table('stock_transaction_items')->where('product_id', $product->id)->exists()) {
            return response()->json(
                ['message' => 'Không thể xóa: sản phẩm đang có trong phiếu nhập/xuất kho.'],
                422
            );
        }

        $product->delete();

        return response()->json(['message' => 'Đã xóa sản phẩm.']);
    }

    
}