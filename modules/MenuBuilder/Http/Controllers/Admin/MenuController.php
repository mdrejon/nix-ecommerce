<?php

namespace Modules\MenuBuilder\Http\Controllers\Admin;

use App\Enums\MenuItemType;
use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Services\Catalog\CategoryTreeCache;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Modules\CMS\Models\Page;
use Modules\MenuBuilder\Models\Menu;
use Modules\MenuBuilder\Models\MenuItem;
use Modules\MenuBuilder\Services\MenuCache;

class MenuController extends Controller
{
    public function __construct(
        protected MenuCache $menuCache,
        protected CategoryTreeCache $categoryTree,
    ) {}

    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('cms.view'), 403);

        $menus = Menu::query()->orderBy('id')->get();
        $location = (string) $request->input('location', $menus->first()?->location ?? 'header');
        $activeMenu = $menus->firstWhere('location', $location) ?? $menus->first();

        $nestedItems = [];
        if ($activeMenu !== null) {
            $flat = $activeMenu->items()->orderBy('sort_order')->orderBy('id')->get();
            $nestedItems = $this->nestItems($flat, null);
        }

        return Inertia::render('MenuBuilder::Admin/Menus/Builder', [
            'menus' => $menus,
            'menu' => $activeMenu ? [
                'id' => $activeMenu->id,
                'name' => $activeMenu->name,
                'location' => $activeMenu->location,
                'items' => $nestedItems,
            ] : null,
            'options' => [
                'types' => MenuItemType::options(),
                'pages' => Page::query()->whereNull('vendor_id')->active()->get(['id', 'title', 'slug', 'type']),
                'categories' => $this->categoryTree->flatOptions(),
                'brands' => Brand::query()->active()->orderBy('name')->get(['id', 'name', 'slug']),
                'routes' => [
                    ['name' => 'home', 'label' => 'Home'],
                    ['name' => 'account.dashboard', 'label' => 'Account Dashboard'],
                ],
            ],
        ]);
    }

    public function update(Request $request, Menu $menu): RedirectResponse
    {
        abort_unless($request->user()?->can('cms.edit'), 403);

        $validated = $request->validate([
            'items' => ['present', 'array'],
            'items.*.label' => ['required', 'string', 'max:150'],
            'items.*.type' => ['required', Rule::enum(MenuItemType::class)],
            'items.*.linkable_type' => ['nullable', 'string', 'max:100'],
            'items.*.linkable_id' => ['nullable', 'integer'],
            'items.*.url' => ['nullable', 'string', 'max:500'],
            'items.*.route_name' => ['nullable', 'string', 'max:100'],
            'items.*.target' => ['nullable', Rule::in(['_self', '_blank'])],
            'items.*.icon' => ['nullable', 'string', 'max:50'],
            'items.*.is_active' => ['boolean'],
            'items.*.children' => ['nullable', 'array'],
        ]);

        DB::transaction(function () use ($menu, $validated): void {
            $menu->items()->delete();
            $this->insertBranch($menu, null, $validated['items']);
        });

        $this->menuCache->forgetAll();

        return back()->with('success', 'Menu updated.');
    }

    /**
     * @param  list<array<string, mixed>>  $nodes
     */
    protected function insertBranch(Menu $menu, ?int $parentId, array $nodes): void
    {
        foreach (array_values($nodes) as $index => $node) {
            $linkableType = $node['linkable_type'] ?? $this->inferLinkableType((string) $node['type']);

            $created = MenuItem::query()->create([
                'menu_id' => $menu->id,
                'parent_id' => $parentId,
                'label' => $node['label'],
                'type' => $node['type'],
                'linkable_type' => $linkableType,
                'linkable_id' => $node['linkable_id'] ?? null,
                'url' => $node['url'] ?? null,
                'route_name' => $node['route_name'] ?? null,
                'target' => $node['target'] ?? '_self',
                'icon' => $node['icon'] ?? null,
                'is_active' => (bool) ($node['is_active'] ?? true),
                'sort_order' => $index,
            ]);

            if (! empty($node['children']) && is_array($node['children'])) {
                $this->insertBranch($menu, $created->id, $node['children']);
            }
        }
    }

    protected function inferLinkableType(string $type): ?string
    {
        return match ($type) {
            MenuItemType::Page->value => 'page',
            MenuItemType::Category->value => 'category',
            MenuItemType::Product->value => 'product',
            MenuItemType::Brand->value => 'brand',
            default => null,
        };
    }

    /**
     * @param  Collection<int, MenuItem>  $all
     * @return list<array<string, mixed>>
     */
    protected function nestItems($all, ?int $parentId): array
    {
        $branch = [];

        foreach ($all->where('parent_id', $parentId) as $item) {
            $branch[] = [
                'id' => $item->id,
                'label' => $item->label,
                'type' => $item->type?->value ?? 'custom',
                'linkable_type' => $item->linkable_type,
                'linkable_id' => $item->linkable_id,
                'url' => $item->url,
                'route_name' => $item->route_name,
                'target' => $item->target,
                'icon' => $item->icon,
                'is_active' => (bool) $item->is_active,
                'sort_order' => (int) $item->sort_order,
                'children' => $this->nestItems($all, $item->id),
            ];
        }

        return $branch;
    }
}
