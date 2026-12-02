<?php

namespace Database\Seeders;

use App\Enums\LicenseStatus;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\StockStatus;
use App\Enums\UserStatus;
use App\Enums\VendorStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use App\Services\Catalog\CategoryTreeCache;
use App\Services\Catalog\ProductService;
use App\Services\Storefront\CategoryTreeService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Modules\Delivery\Services\DeliveryService;
use Modules\MediaManager\Services\DemoMediaImporter;
use RuntimeException;

/**
 * Demo catalogue: login accounts, brands, two demo shops and 63 published products with real
 * product photos (database/seeders/demo/products.json + demo/uploads/products). Safe to re-run.
 */
class DemoCatalogSeeder extends Seeder
{
    public const DEMO_PASSWORD = 'Password';

    /**
     * Demo shops: owner login + the categories (child names) whose products they sell.
     *
     * @var array<string, array{email: string, owner: string, categories: list<string>, description: string}>
     */
    protected const VENDORS = [
        'GameZone BD' => [
            'email' => 'vendor@vendor.com',
            'owner' => 'GameZone Vendor',
            'categories' => ['Gaming Accessories', 'Gaming Consoles'],
            'description' => 'Consoles, controllers, racing wheels and gaming chairs — official products with warranty.',
        ],
        'Style Hub BD' => [
            'email' => 'fashion@vendor.com',
            'owner' => 'Style Hub Vendor',
            'categories' => ['Man Fashion', 'Woman Fashion'],
            'description' => 'Everyday and festive clothing for men and women, made in Bangladesh.',
        ],
    ];

    public function __construct(
        protected ProductService $products,
        protected DemoMediaImporter $media,
    ) {}

    public function run(): void
    {
        // Generate media thumbnails immediately instead of waiting for a queue worker.
        config(['queue.default' => 'sync']);

        $this->seedAccounts();
        $vendorIdsByCategory = $this->seedVendors();

        $created = 0;
        foreach ($this->catalog() as $item) {
            if (Product::query()->withTrashed()->where('slug', $item['slug'])->exists()) {
                continue;
            }

            $categoryIds = $this->categoryIds($item['category']);
            $vendorId = $vendorIdsByCategory[$item['category'][1]] ?? null;
            $imageIds = $this->importImages($item['images'], $vendorId);

            $this->products->create([
                'name' => $item['name'],
                'slug' => $item['slug'],
                'type' => ProductType::Simple->value,
                'sku' => $item['sku'],
                'brand_id' => $this->brandId($item['brand']),
                'short_description' => $item['short_description'],
                'description' => $item['description'],
                'thumbnail_id' => $imageIds[0] ?? null,
                'gallery_ids' => array_slice($imageIds, 1),
                'regular_price' => $item['regular_price'],
                'sale_price' => $item['sale_price'],
                'manage_stock' => ! $item['is_digital'],
                'stock_qty' => $item['stock_qty'],
                'stock_status' => StockStatus::InStock->value,
                'is_virtual' => $item['is_digital'],
                'allow_cod' => ! $item['is_digital'],
                'is_featured' => $item['is_featured'],
                'is_refundable' => ! $item['is_digital'],
                'refund_days' => 7,
                'reviews_enabled' => true,
                'min_order_qty' => 1,
                'status' => ProductStatus::Published->value,
                'category_ids' => $categoryIds,
                'primary_category_id' => end($categoryIds),
                'tags' => [$item['brand'], $item['category'][1]],
            ], $vendorId);

            $created++;
        }

        $this->refreshCounters();

        $this->command?->info("Demo catalogue ready: {$created} new products.");
        $this->command?->table(['Role', 'Email', 'Password', 'Lands on'], [
            ['Super admin', 'admin@admin.com', self::DEMO_PASSWORD, '/admin/dashboard'],
            ['Admin (staff)', 'manager@admin.com', self::DEMO_PASSWORD, '/admin/dashboard'],
            ['Vendor', 'vendor@vendor.com', self::DEMO_PASSWORD, '/vendor/dashboard'],
            ['Vendor', 'fashion@vendor.com', self::DEMO_PASSWORD, '/vendor/dashboard'],
            ['Delivery man', 'delivery@delivery.com', self::DEMO_PASSWORD, '/delivery'],
            ['Customer', 'customer@customer.com', self::DEMO_PASSWORD, '/account'],
        ]);
    }

    /**
     * Admin + customer logins used to explore the panels and the storefront.
     */
    protected function seedAccounts(): void
    {
        $this->user('admin@admin.com', 'Super Admin', 'super-admin');
        $this->user('manager@admin.com', 'Store Manager', 'admin');
        $this->user('customer@customer.com', 'Demo Customer', 'customer');
        $this->seedDeliveryMan();
    }

    /**
     * A verified, active rider for the delivery panel (only when the Delivery module is enabled).
     */
    protected function seedDeliveryMan(): void
    {
        $email = 'delivery@delivery.com';

        if (! module_enabled('Delivery') || ! class_exists(DeliveryService::class) || User::query()->where('email', $email)->exists()) {
            return;
        }

        $deliveryMan = app(DeliveryService::class)->createDeliveryMan([
            'name' => 'Demo Rider',
            'email' => $email,
            'phone' => '+8801700000099',
            'password' => self::DEMO_PASSWORD,
            'address' => 'Dhaka, Bangladesh',
            'license_status' => LicenseStatus::Verified->value,
            'is_active' => true,
        ]);

        $deliveryMan->user->forceFill(['email_verified_at' => now()])->save();
    }

    /**
     * @return array<string, int> category child name => vendor id
     */
    protected function seedVendors(): array
    {
        $map = [];

        foreach (self::VENDORS as $name => $config) {
            $owner = $this->user($config['email'], $config['owner'], 'vendor');

            $vendor = Vendor::query()->firstOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'name' => $name,
                    'email' => $config['email'],
                    'description' => $config['description'],
                    'status' => VendorStatus::Active,
                    'is_verified' => true,
                    'approved_at' => now(),
                ],
            );

            if (! $vendor->users()->whereKey($owner->id)->exists()) {
                $vendor->users()->attach($owner->id, ['role' => 'owner']);
            }

            foreach ($config['categories'] as $category) {
                $map[$category] = (int) $vendor->id;
            }
        }

        return $map;
    }

    protected function user(string $email, string $name, string $role): User
    {
        $user = User::query()->firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make(self::DEMO_PASSWORD),
                'status' => UserStatus::Active,
            ],
        );

        if ($user->email_verified_at === null) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        if (! $user->hasRole($role)) {
            $user->assignRole($role);
        }

        return $user;
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function catalog(): array
    {
        $path = database_path('seeders/demo/products.json');
        $items = json_decode((string) file_get_contents($path), true);

        if (! is_array($items)) {
            throw new RuntimeException("Demo catalogue file is missing or invalid: {$path}");
        }

        return $items;
    }

    /**
     * @param  array{0: string, 1: string}  $path  [parent name, child name]
     * @return list<int>
     */
    protected function categoryIds(array $path): array
    {
        $parent = Category::query()->firstOrCreate(
            ['slug' => Str::slug($path[0])],
            ['name' => $path[0], 'is_active' => true],
        );
        $child = Category::query()->firstOrCreate(
            ['slug' => Str::slug($path[1])],
            ['name' => $path[1], 'parent_id' => $parent->id, 'is_active' => true],
        );

        return [(int) $parent->id, (int) $child->id];
    }

    protected function brandId(string $name): int
    {
        return (int) Brand::query()->firstOrCreate(
            ['slug' => Str::slug($name)],
            ['name' => $name, 'status' => 'active'],
        )->id;
    }

    /**
     * @param  list<string>  $images  paths relative to database/seeders/demo/uploads
     * @return list<int>
     */
    protected function importImages(array $images, ?int $vendorId): array
    {
        $ids = [];
        foreach ($images as $image) {
            $media = $this->media->import($image, $vendorId);
            if ($media !== null) {
                $ids[] = (int) $media->id;
            }
        }

        return $ids;
    }

    protected function refreshCounters(): void
    {
        Vendor::query()->whereIn('slug', array_map(fn (string $name): string => Str::slug($name), array_keys(self::VENDORS)))
            ->each(fn (Vendor $vendor) => $vendor->forceFill([
                'products_count' => Product::query()->where('vendor_id', $vendor->id)->count(),
            ])->save());

        app(CategoryTreeCache::class)->forget();
        CategoryTreeService::clearCache();
    }
}
