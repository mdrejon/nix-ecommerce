<?php

namespace App\Support\Modules;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;
use RuntimeException;

class ModuleManager
{
    /** @var array<string, bool>|null */
    protected ?array $statusesCache = null;

    public function __construct(
        protected string $modulesPath,
        protected string $statusesPath,
    ) {}

    /**
     * Return all discovered modules sorted by priority and name.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function all(): Collection
    {
        if (! is_dir($this->modulesPath)) {
            return collect();
        }

        $statuses = $this->statuses();
        $modules = [];

        foreach (glob($this->modulesPath.'/*/module.json') ?: [] as $manifestPath) {
            $decoded = json_decode((string) file_get_contents($manifestPath), true);

            if (! is_array($decoded) || empty($decoded['name'])) {
                continue;
            }

            $name = (string) $decoded['name'];
            $required = (bool) ($decoded['required'] ?? false);

            $decoded['path'] = dirname($manifestPath);
            $decoded['priority'] = (int) ($decoded['priority'] ?? 50);
            $decoded['required'] = $required;
            $decoded['requires'] = array_values((array) ($decoded['requires'] ?? []));
            $decoded['providers'] = array_values((array) ($decoded['providers'] ?? []));
            $decoded['enabled'] = $required ? true : (bool) ($statuses[$name] ?? false);

            $modules[] = $decoded;
        }

        return collect($modules)
            ->sortBy([
                ['priority', 'asc'],
                ['name', 'asc'],
            ])
            ->values();
    }

    /**
     * Return all enabled modules ordered by priority.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function enabled(): Collection
    {
        return $this->all()->filter(fn (array $module): bool => (bool) $module['enabled'])->values();
    }

    /**
     * Find a module manifest by name.
     *
     * @return array<string, mixed>|null
     */
    public function find(string $name): ?array
    {
        $all = $this->all();

        return $all->firstWhere('name', $name)
            ?? $all->first(fn (array $module): bool => strcasecmp((string) $module['name'], $name) === 0);
    }

    /**
     * Determine whether the given module is enabled.
     */
    public function isEnabled(string $name): bool
    {
        $module = $this->find($name);

        if ($module === null) {
            return false;
        }

        return (bool) $module['enabled'];
    }

    /**
     * Enable a module after verifying all required dependencies are enabled.
     */
    public function enable(string $name): void
    {
        $module = $this->find($name);

        if ($module === null) {
            throw new InvalidArgumentException("Module [{$name}] does not exist.");
        }

        foreach ($module['requires'] as $dependency) {
            if (! $this->isEnabled((string) $dependency)) {
                throw new RuntimeException("Cannot enable module [{$module['name']}]: required module [{$dependency}] is disabled.");
            }
        }

        $statuses = $this->statuses();
        $statuses[$module['name']] = true;
        $this->saveStatuses($statuses);

        foreach ($module['providers'] ?? [] as $providerClass) {
            if (is_string($providerClass) && class_exists($providerClass)) {
                $provider = app()->getProvider($providerClass) ?? app()->register($providerClass);

                if ($provider instanceof BaseModuleServiceProvider) {
                    $provider->onEnable();
                }
            }
        }
    }

    /**
     * Disable a module unless it is required or depended on by an enabled module.
     */
    public function disable(string $name): void
    {
        $module = $this->find($name);

        if ($module === null) {
            throw new InvalidArgumentException("Module [{$name}] does not exist.");
        }

        if ($module['required']) {
            throw new RuntimeException("Cannot disable required module [{$module['name']}].");
        }

        foreach ($this->enabled() as $other) {
            if ($other['name'] === $module['name']) {
                continue;
            }

            if (in_array($module['name'], $other['requires'], true)) {
                throw new RuntimeException("Cannot disable module [{$module['name']}]: required by enabled module [{$other['name']}].");
            }
        }

        $statuses = $this->statuses();
        $statuses[$module['name']] = false;
        $this->saveStatuses($statuses);
    }

    /**
     * Return the filesystem path to a module or a sub-path inside it.
     */
    public function path(string $name, string $sub = ''): string
    {
        $module = $this->find($name);
        $base = $module !== null ? (string) $module['path'] : $this->modulesPath.DIRECTORY_SEPARATOR.$name;

        if ($sub === '') {
            return $base;
        }

        return $base.DIRECTORY_SEPARATOR.ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $sub), DIRECTORY_SEPARATOR);
    }

    /**
     * Clear the cached module statuses array.
     */
    public function clearCache(): void
    {
        $this->statusesCache = null;
    }

    /**
     * Read module statuses from the JSON status file.
     *
     * @return array<string, bool>
     */
    public function statuses(): array
    {
        if ($this->statusesCache !== null) {
            return $this->statusesCache;
        }

        if (! is_file($this->statusesPath)) {
            return $this->statusesCache = [];
        }

        $decoded = json_decode((string) file_get_contents($this->statusesPath), true);

        return $this->statusesCache = is_array($decoded)
            ? array_map(static fn (mixed $value): bool => (bool) $value, $decoded)
            : [];
    }

    /**
     * Persist module statuses to disk.
     *
     * @param  array<string, bool>  $statuses
     */
    protected function saveStatuses(array $statuses): void
    {
        File::ensureDirectoryExists(dirname($this->statusesPath));
        ksort($statuses);
        file_put_contents(
            $this->statusesPath,
            json_encode($statuses, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL
        );
        $this->statusesCache = $statuses;
    }
}
