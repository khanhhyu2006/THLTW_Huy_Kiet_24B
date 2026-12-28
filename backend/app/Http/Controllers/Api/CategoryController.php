<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Schema;

class CategoryController extends Controller
{
    // Phân trang toàn bộ danh mục công khai, hoặc trả cây cha-con khi truyền ?tree=1.
    public function index(Request $request): AnonymousResourceCollection
    {
        if ($request->boolean('tree')) {
            $tree = Category::active()
                ->whereNull('parent_id')
                ->with([
                    'children' => fn ($query) => $query
                        ->active()
                        ->when(Schema::hasColumn('categories', 'sort_order'), fn ($q) => $q->orderBy('sort_order'))
                        ->orderBy('id'),
                ])
                ->when(Schema::hasColumn('categories', 'sort_order'), fn ($query) => $query->orderBy('sort_order'))
                ->orderBy('id')
                ->get();

            return CategoryResource::collection($tree);
        }

        $categories = Category::active()
            ->when(Schema::hasColumn('categories', 'sort_order'), fn ($query) => $query->orderBy('sort_order'))
            ->orderBy('id')
            ->paginate(12);

        return CategoryResource::collection($categories);
    }

    // Tra danh mục công khai theo slug.
    public function show(string $slug): CategoryResource
    {
        $category = Category::active()->where('slug', $slug)->firstOrFail();

        return new CategoryResource($category);
    }

    // Tra danh muc bang id
    public function showById(string $id): CategoryResource
    {
        return new CategoryResource(Category::active()->findOrFail($id));
    }
}
