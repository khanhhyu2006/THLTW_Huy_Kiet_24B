<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class CategoryController extends Controller
{
    // GET api/admin/categories 
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Category::with('parent')
            ->when($request->filled('keyword'), fn($q) =>
                $q->where('name', 'like', '%' . $request->input('keyword') . '%')
            )
            ->when($request->filled('status'), fn($q) =>
                $q->where('status', $request->input('status'))
            )
            // ko lay nhung danh muc da xoa mem (soft delete)
            ->when(method_exists(Category::class, 'bootSoftDeletes'), fn($q) => $q->whereNull('deleted_at'))
            ->orderBy('id', 'desc');

        // ?all=1 -> trả toàn bộ (dùng cho ô chọn danh mục cha)
        if ($request->boolean('all')) {
            return CategoryResource::collection($query->get());
        }

        // Giới hạn phân trang
        $perPage = max(1, min($request->integer('per_page', 12), 100));
        $categories = $query->paginate($perPage)->withQueryString();

        return CategoryResource::collection($categories);
    }

    // GET api/admin/categories/{category}
    public function show(Category $category): CategoryResource
    {
        $category->load([
            'parent',
            'children' => fn($q) => $q->orderBy('id'),
        ]);

        return new CategoryResource($category);
    }

    // POST api/admin/categories
    public function store(CategoryRequest $request): JsonResponse
    {
        $category = Category::create($request->validated());

        return (new CategoryResource($category->load('parent')))
            ->additional(['message' => 'Danh mục đã được tạo thành công.'])
            ->response()
            ->setStatusCode(201);
    }

    // PUT api/admin/categories/{category}
    public function update(CategoryRequest $request, Category $category): JsonResponse
    {
        $category->update($request->validated());

        return (new CategoryResource($category->load('parent')))
            ->additional(['message' => 'Danh mục đã được cập nhật thành công.'])
            ->response();
    }
    // xoa mem danh mục (soft delete)
    public function softDelete(Category $category): JsonResponse
    {
        // Không xóa danh mục cha khi còn danh mục con
        if ($category->children()->exists()) {
            return response()->json(['message' => 'Không thể xóa danh mục vì nó có danh mục con.'], 400);
        }

        // Không xóa danh mục khi còn sản phẩm
        if (DB::table('products')->where('category_id', $category->id)->exists()) {
            return response()->json(['message' => 'Không thể xóa danh mục vì nó có sản phẩm liên quan.'], 400);
        }


        $category->delete();

        return response()->json(['message' => 'Danh mục đã được xóa mềm thành công.'], 200);
    }

    // danh sach danh muc da xoa mem
    public function trash(Request $request): AnonymousResourceCollection
    {
        $query = Category::onlyTrashed() 
            ->with('parent') 
            ->when($request->filled('keyword'), fn($q) => 
                $q->where('name', 'like', '%' . $request->input('keyword') . '%') 
            )
            ->orderBy('deleted_at', 'desc'); 

        // Giới hạn phân trang
        $perPage = max(1, min($request->integer('per_page', 12), 100));
        $categories = $query->paginate($perPage)->withQueryString(); 

        return CategoryResource::collection($categories);
    }
    // khôi phục danh mục đã xóa mềm
    public function restore(int $id): JsonResponse
    {
        $category = Category::onlyTrashed()->findOrFail($id);  
        if(category->parent_id) 
            {
                $trashParent = Category::onlyTrashed()->find($category->parent_id); 
                if($trashParent) 
                {
                    $trashParent->restore();
                }
            }
                $category->restore(); 
                return (new CategoryResource($category->load('parent')))
                    ->additional(['message' => 'Danh mục đã được khôi phục thành công.']) 
                    ->response(); // 
    }

    // DELETE api/admin/categories/{category} xoa vĩnh viễn danh mục
    public function destroy(int $id): JsonResponse
    {
        $category = Category::onlyTrashed()->findOrfail($id);  
        // Không xóa danh mục cha khi còn danh mục con
        if ($category->children()->withTrashed()->exists()) {
            return response()->json(['message' => 'Không thể xóa danh mục vĩnh viễn vì nó có danh mục con.'], 400);
        }
        // Không xóa danh mục khi còn sản phẩm
        if (DB::table('products')->where('category_id', $category->id)->exists()) {
            return response()->json(['message' => 'Không thể xóa danh mục vĩnh viễn vì nó có sản phẩm liên quan.'], 400);
        }
        // Xóa vĩnh viễn danh mục
        $category->forceDelete(); 

        return response()->json(['message' => 'Danh mục đã được xóa vĩnh viễn thành công.'], 200);
    }
}