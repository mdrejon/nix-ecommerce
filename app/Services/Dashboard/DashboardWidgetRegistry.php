<?php

namespace App\Services\Dashboard;

use App\Models\User;
use Illuminate\Support\Facades\Cache;

class DashboardWidgetRegistry
{
    protected const VERSION_CACHE_KEY = 'dashboard.widgets.cache_version';

    /**
     * @var array<string, array<string, mixed>>
     */
    protected array $widgets = [];

    /**
     * Register a dashboard widget definition.
     *
     * @param  array{
     *   key: string,
     *   title: string,
     *   size?: string,
     *   component?: string,
     *   permission?: string|null,
     *   panel: 'admin'|'vendor'|'both',
     *   data: callable(int $range, ?int $vendorId, User $user): array<string, mixed>,
     * }  $definition
     */
    public function register(array $definition): void
    {
        $key = (string) $definition['key'];

        $this->widgets[$key] = [
            'key' => $key,
            'title' => (string) $definition['title'],
            'size' => (string) ($definition['size'] ?? 'md'),
            'component' => (string) ($definition['component'] ?? $key),
            'permission' => $definition['permission'] ?? null,
            'panel' => (string) ($definition['panel'] ?? 'admin'),
            'data' => $definition['data'],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function forPanel(string $panel, User $user, ?int $vendorId = null, int $range = 30): array
    {
        $version = (int) Cache::get(self::VERSION_CACHE_KEY, 1);
        $resolved = [];

        foreach ($this->widgets as $widget) {
            if ($widget['panel'] !== 'both' && $widget['panel'] !== $panel) {
                continue;
            }

            $permission = $widget['permission'];
            if (is_string($permission) && $permission !== '') {
                $allowed = $panel === 'admin'
                    ? ($user->hasAnyRole(['super-admin', 'admin']) || $user->can($permission))
                    : $user->can($permission);

                if (! $allowed) {
                    continue;
                }
            }

            $cacheKey = sprintf(
                'dashboard.widget.v%d.%s.%s.%s.%d',
                $version,
                $panel,
                $widget['key'],
                $vendorId !== null ? (string) $vendorId : 'all',
                $range,
            );

            $data = Cache::remember(
                $cacheKey,
                now()->addMinutes(10),
                fn (): array => ($widget['data'])($range, $vendorId, $user),
            );

            $resolved[] = [
                'key' => $widget['key'],
                'title' => __($widget['title']),
                'size' => $widget['size'],
                'component' => $widget['component'],
                'data' => $data,
            ];
        }

        return $resolved;
    }

    /**
     * Default gridstack layout for widgets visible in the given panel.
     *
     * @param  list<array<string, mixed>>  $widgets
     * @return list<array{key: string, x: int, y: int, w: int, h: int, hidden: bool}>
     */
    public function defaultLayout(array $widgets): array
    {
        $layout = [];
        $y = 0;

        foreach ($widgets as $idx => $widget) {
            $w = match ($widget['size'] ?? 'md') {
                'full', 'lg' => 12,
                'md' => 6,
                default => 4,
            };

            $x = $w === 12 ? 0 : (($idx % 2) * 6);
            $layout[] = [
                'key' => (string) $widget['key'],
                'x' => $x,
                'y' => $y,
                'w' => $w,
                'h' => 4,
                'hidden' => false,
            ];

            if ($w === 12 || $x >= 6) {
                $y += 4;
            }
        }

        return $layout;
    }

    public function forgetCache(): void
    {
        $next = (int) Cache::get(self::VERSION_CACHE_KEY, 1) + 1;
        Cache::forever(self::VERSION_CACHE_KEY, $next);
    }
}
