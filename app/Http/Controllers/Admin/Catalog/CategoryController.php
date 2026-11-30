<?php

namespace App\Http\Controllers\Admin\Catalog;

use App\Enums\CategoryViewMode;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Catalog\CategoryRequest;
use App\Models\Category;
use App\Services\Catalog\CategoryTreeCache;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function __construct(protected CategoryTreeCache $treeCache) {}

    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('products.view'), 403);

        return Inertia::render('Admin/Categories/Index', [
            'tree' => $this->treeCache->tree(activeOnly: false),
            'options' => [
                'parents' => $this->treeCache->flatOptions(),
                'view_modes' => CategoryViewMode::options(),
            ],
        ]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['view_mode'] = $data['view_mode'] ?? CategoryViewMode::Grid->value;

        Category::query()->create($data);

        return back()->with('success', 'Category created.');
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $data = $request->validated();

        $category->update($data);

        return back()->with('success', 'Category updated.');
    }

    public function destroy(Request $request, Category $category): RedirectResponse
    {
        abort_unless($request->user()?->can('products.delete'), 403);

        $reassignTo = $request->filled('reassign_to') ? $request->integer('reassign_to') : null;
        $hasChildren = $category->children()->exists();
        $hasProducts = DB::table('category_product')->where('category_id', $category->id)->exists();

        if (($hasChildren || $hasProducts) && $reassignTo === null) {
            return back()->withErrors([
                'category' => 'Cannot delete a category that has child categories or products without reassigning them.',
            ]);
        }

        if ($reassignTo !== null) {
            if ($reassignTo === (int) $category->id || in_array($reassignTo, $category->descendantIds(), true)) {
                return back()->withErrors([
                    'reassign_to' => 'Cannot reassign to the deleted category or its descendants.',
                ]);
            }

            $target = Category::query()->find($reassignTo);
            if ($target === null) {
                return back()->withErrors(['reassign_to' => 'Selected replacement category does not exist.']);
            }
        }

        DB::transaction(function () use ($category, $reassignTo): void {
            if ($reassignTo !== null) {
                foreach ($category->children()->get() as $child) {
                    $child->update(['parent_id' => $reassignTo]);
                }

                $productIds = DB::table('category_product')
                    ->where('category_id', $category->id)
                    ->pluck('product_id');

                foreach ($productIds as $productId) {
                    $exists = DB::table('category_product')
                        ->where('category_id', $reassignTo)
                        ->where('product_id', $productId)
                        ->exists();

                    if (! $exists) {
                        DB::table('category_product')->insert([
                            'category_id' => $reassignTo,
                            'product_id' => $productId,
                            'is_primary' => false,
                        ]);
                    }
                }

                DB::table('category_product')->where('category_id', $category->id)->delete();
            }

            $category->delete();
        });

        return back()->with('success', 'Category deleted.');
    }

    public function reorder(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('products.edit'), 403);

        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer', 'exists:categories,id'],
            'items.*.parent_id' => ['nullable', 'integer', 'exists:categories,id'],
            'items.*.sort_order' => ['required', 'integer', 'min:0'],
        ]);

        // Guard against cycles across the proposed tree before persisting
        $parentMap = Category::query()->pluck('parent_id', 'id')->all();
        foreach ($validated['items'] as $item) {
            $parentMap[(int) $item['id']] = $item['parent_id'] !== null ? (int) $item['parent_id'] : null;
        }

        foreach ($parentMap as $id => $parentId) {
            $visited = [$id];
            $cursor = $parentId;
            while ($cursor !== null) {
                if (in_array($cursor, $visited, true)) {
                    throw ValidationException::withMessages([
                        'items' => 'Invalid category hierarchy: circular parent relationship detected.',
                    ]);
                }
                $visited[] = $cursor;
                $cursor = $parentMap[$cursor] ?? null;
            }
        }

        DB::transaction(function () use ($validated, $parentMap): void {
            foreach ($validated['items'] as $item) {
                Category::query()
                    ->where('id', (int) $item['id'])
                    ->update([
                        'parent_id' => $item['parent_id'] !== null ? (int) $item['parent_id'] : null,
                        'sort_order' => (int) $item['sort_order'],
                    ]);
            }

            // Recompute depth & path top-down cleanly for all categories
            $categories = Category::query()->get()->keyBy('id');

            foreach ($categories as $category) {
                $chain = [(int) $category->id];
                $cursor = $parentMap[(int) $category->id] ?? null;

                while ($cursor !== null && isset($categories[$cursor])) {
                    array_unshift($chain, (int) $cursor);
                    $cursor = $parentMap[(int) $cursor] ?? null;
                }

                $path = implode('/', $chain);
                $depth = count($chain) - 1;

                Category::query()
                    ->where('id', $category->id)
                    ->update([
                        'path' => $path,
                        'depth' => $depth,
                    ]);
            }
        });

        $this->treeCache->forget();

        return back()->with('success', 'Categories reordered.');
    }
}
