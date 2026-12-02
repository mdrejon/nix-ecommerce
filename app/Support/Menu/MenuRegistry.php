<?php

namespace App\Support\Menu;

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;

class MenuRegistry
{
    /** @var array<string, array<int, array<string, mixed>>> */
    protected array $items = [
        'admin' => [],
        'vendor' => [],
    ];

    /**
     * Register a menu item for the given panel ('admin' or 'vendor').
     *
     * @param  array<string, mixed>  $item
     */
    public function add(string $panel, array $item): void
    {
        $normalized = array_merge([
            'key' => '',
            'label' => '',
            'icon' => null,
            'route' => null,
            'active' => null,
            'permission' => null,
            'role' => null,
            'order' => 100,
            'parent' => null,
            'badge' => null,
        ], $item);

        $this->items[$panel][] = $normalized;
    }

    /**
     * Build the filtered, active-marked, hierarchical menu tree for a panel.
     *
     * @return array<int, array<string, mixed>>
     */
    public function build(string $panel, ?User $user = null): array
    {
        $raw = $this->items[$panel] ?? [];
        $allowed = [];

        foreach ($raw as $item) {
            if (! $this->userCanAccess($item['permission'], $user)) {
                continue;
            }

            if (is_string($item['role']) && $item['role'] !== '' && ! $user?->hasRole($item['role'])) {
                continue;
            }

            $route = $item['route'];

            if (is_string($route) && $route !== '' && ! Route::has($route)) {
                continue;
            }

            $url = is_string($route) && $route !== '' ? route($route) : null;
            $activePattern = $item['active'] ?? $route;
            $patterns = array_values(array_filter((array) $activePattern, fn ($pattern): bool => is_string($pattern) && $pattern !== ''));
            $isActive = $patterns !== [] && request()->routeIs(...$patterns);

            $allowed[] = [
                'key' => (string) $item['key'],
                'label' => __((string) $item['label']),
                'icon' => $item['icon'],
                'route' => $route,
                'url' => $url,
                'active' => $isActive,
                'permission' => $item['permission'],
                'order' => (int) $item['order'],
                'parent' => $item['parent'],
                'badge' => is_callable($item['badge']) ? ($item['badge'])($user) : $item['badge'],
                'children' => [],
            ];
        }

        return $this->nest($allowed);
    }

    /**
     * Group flat items into a parent -> children tree sorted by order.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    protected function nest(array $items): array
    {
        $byKey = [];
        foreach ($items as $item) {
            $byKey[$item['key']] = $item;
        }

        $roots = [];
        foreach ($byKey as $key => $item) {
            $parent = $item['parent'];

            if (is_string($parent) && $parent !== '' && isset($byKey[$parent])) {
                $byKey[$parent]['children'][] = $key;
            } else {
                $roots[] = $key;
            }
        }

        $resolve = function (string $key) use (&$byKey, &$resolve): array {
            $node = $byKey[$key];
            $children = [];

            foreach ($node['children'] as $childKey) {
                $children[] = $resolve($childKey);
            }

            usort($children, static fn (array $a, array $b): int => $a['order'] <=> $b['order']);
            $node['children'] = $children;

            if (! $node['active'] && $children !== []) {
                foreach ($children as $child) {
                    if ($child['active']) {
                        $node['active'] = true;
                        break;
                    }
                }
            }

            return $node;
        };

        $tree = [];
        foreach ($roots as $rootKey) {
            $resolved = $resolve($rootKey);

            // Drop group-only parents (no direct URL) whose children were all filtered out.
            if ($resolved['url'] === null && $resolved['children'] === []) {
                continue;
            }

            $tree[] = $resolved;
        }

        usort($tree, static fn (array $a, array $b): int => $a['order'] <=> $b['order']);

        return $tree;
    }

    protected function userCanAccess(?string $permission, ?User $user): bool
    {
        if ($permission === null || $permission === '') {
            return true;
        }

        if ($user === null) {
            return false;
        }

        if ($user->hasRole('super-admin')) {
            return true;
        }

        try {
            return $user->can($permission);
        } catch (PermissionDoesNotExist) {
            return false;
        }
    }
}
