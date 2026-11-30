<?php

namespace Modules\CMS\Services;

class HomeSectionRegistry
{
    /**
     * @var array<string, array{key: string, label: string, icon: string, vendor_allowed: bool, settings_schema: array<int, array<string, mixed>>, resolver: ?\Closure}>
     */
    protected array $components = [];

    public function __construct()
    {
        $this->registerDefaults();
    }

    /**
     * @param  array{key: string, label: string, icon: string, vendor_allowed?: bool, settings_schema?: array<int, array<string, mixed>>, resolver?: ?callable}  $definition
     */
    public function registerComponent(array $definition): void
    {
        $resolver = $definition['resolver'] ?? null;

        $this->components[$definition['key']] = [
            'key' => $definition['key'],
            'label' => $definition['label'],
            'icon' => $definition['icon'],
            'vendor_allowed' => (bool) ($definition['vendor_allowed'] ?? false),
            'settings_schema' => $definition['settings_schema'] ?? [],
            'resolver' => $resolver !== null ? \Closure::fromCallable($resolver) : null,
        ];
    }

    public function resolverFor(string $key): ?\Closure
    {
        return $this->components[$key]['resolver'] ?? null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function all(): array
    {
        return array_values(array_map(static function (array $component): array {
            unset($component['resolver']);

            return $component;
        }, $this->components));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function forVendor(): array
    {
        return array_values(array_map(
            static function (array $component): array {
                unset($component['resolver']);

                return $component;
            },
            array_filter(
                $this->components,
                fn (array $component): bool => $component['vendor_allowed'],
            ),
        ));
    }

    /**
     * @return list<string>
     */
    public function keys(bool $vendorOnly = false): array
    {
        return array_column($vendorOnly ? $this->forVendor() : $this->all(), 'key');
    }

    protected function registerDefaults(): void
    {
        $defaults = [
            [
                'key' => 'slider',
                'label' => 'Hero Slider',
                'icon' => 'fas fa-images',
                'vendor_allowed' => false,
                'settings_schema' => [
                    ['name' => 'slider_id', 'type' => 'select', 'label' => 'Slider', 'default' => null],
                ],
            ],
            [
                'key' => 'services_strip',
                'label' => 'Icon Services Strip',
                'icon' => 'fas fa-award',
                'vendor_allowed' => true,
                'settings_schema' => [
                    ['name' => 'items', 'type' => 'repeater', 'label' => 'Service Items', 'default' => []],
                ],
            ],
            [
                'key' => 'category_grid',
                'label' => 'Category Grid',
                'icon' => 'fas fa-th-large',
                'vendor_allowed' => true,
                'settings_schema' => [
                    ['name' => 'category_ids', 'type' => 'multiselect', 'label' => 'Categories', 'default' => []],
                    ['name' => 'columns', 'type' => 'number', 'label' => 'Columns', 'default' => 6],
                ],
            ],
            [
                'key' => 'product_carousel',
                'label' => 'Product Carousel',
                'icon' => 'fas fa-box-open',
                'vendor_allowed' => true,
                'settings_schema' => [
                    ['name' => 'source', 'type' => 'select', 'label' => 'Product Source', 'default' => 'latest'],
                    ['name' => 'category_id', 'type' => 'select', 'label' => 'Category', 'default' => null],
                    ['name' => 'product_ids', 'type' => 'multiselect', 'label' => 'Manual Products', 'default' => []],
                    ['name' => 'limit', 'type' => 'number', 'label' => 'Limit', 'default' => 12],
                ],
            ],
            [
                'key' => 'product_tabs_grid',
                'label' => 'Product Tabs Grid',
                'icon' => 'fas fa-columns',
                'vendor_allowed' => true,
                'settings_schema' => [
                    ['name' => 'tabs', 'type' => 'repeater', 'label' => 'Tabs', 'default' => []],
                    ['name' => 'columns', 'type' => 'number', 'label' => 'Columns', 'default' => 5],
                ],
            ],
            [
                'key' => 'flash_sale',
                'label' => 'Flash Sale',
                'icon' => 'fas fa-bolt',
                'vendor_allowed' => true,
                'settings_schema' => [
                    ['name' => 'limit', 'type' => 'number', 'label' => 'Limit', 'default' => 10],
                    ['name' => 'ends_at', 'type' => 'datetime', 'label' => 'Ends At', 'default' => null],
                ],
            ],
            [
                'key' => 'banner',
                'label' => 'Promotional Banner',
                'icon' => 'fas fa-ad',
                'vendor_allowed' => true,
                'settings_schema' => [
                    ['name' => 'items', 'type' => 'repeater', 'label' => 'Banners', 'default' => []],
                    ['name' => 'columns', 'type' => 'number', 'label' => 'Columns', 'default' => 2],
                ],
            ],
            [
                'key' => 'brand_slider',
                'label' => 'Brand Slider',
                'icon' => 'fas fa-tags',
                'vendor_allowed' => false,
                'settings_schema' => [
                    ['name' => 'limit', 'type' => 'number', 'label' => 'Limit', 'default' => 12],
                ],
            ],
            [
                'key' => 'vendor_list',
                'label' => 'Vendor List',
                'icon' => 'fas fa-store',
                'vendor_allowed' => false,
                'settings_schema' => [
                    ['name' => 'limit', 'type' => 'number', 'label' => 'Limit', 'default' => 8],
                ],
            ],
            [
                'key' => 'newsletter',
                'label' => 'Newsletter Signup',
                'icon' => 'fas fa-envelope-open-text',
                'vendor_allowed' => false,
                'settings_schema' => [
                    ['name' => 'text', 'type' => 'text', 'label' => 'Description', 'default' => 'Subscribe for exclusive offers'],
                    ['name' => 'button', 'type' => 'text', 'label' => 'Button Text', 'default' => 'Subscribe'],
                ],
            ],
            [
                'key' => 'html',
                'label' => 'Custom HTML Block',
                'icon' => 'fas fa-code',
                'vendor_allowed' => true,
                'settings_schema' => [
                    ['name' => 'html', 'type' => 'richtext', 'label' => 'HTML Content', 'default' => ''],
                ],
            ],
        ];

        foreach ($defaults as $definition) {
            $this->registerComponent($definition);
        }
    }
}
