<?php

namespace Tests\Unit;

use App\Enums\ProductStatus;
use App\Enums\SymbolPosition;
use App\Support\Money;
use App\Support\Settings\SettingsRepository;
use App\Support\Tables\TableQuery;
use App\Support\Traits\HasSlug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CoreSupportTest extends TestCase
{
    use RefreshDatabase;

    public function test_money_formats_and_converts_currencies(): void
    {
        $bdt = [
            'code' => 'BDT',
            'symbol' => '৳',
            'custom_symbol' => null,
            'exchange_rate' => 1,
            'symbol_position' => SymbolPosition::Before->value,
            'decimal_places' => 2,
        ];

        $usd = [
            'code' => 'USD',
            'symbol' => '$',
            'custom_symbol' => null,
            'exchange_rate' => 0.01,
            'symbol_position' => SymbolPosition::BeforeSpace->value,
            'decimal_places' => 2,
        ];

        $eur = [
            'code' => 'EUR',
            'symbol' => '€',
            'custom_symbol' => null,
            'exchange_rate' => 0.009,
            'symbol_position' => SymbolPosition::AfterSpace->value,
            'decimal_places' => 2,
        ];

        $this->assertSame('৳1,250.50', Money::format(1250.5, $bdt));
        $this->assertSame('$ 12.51', Money::format(1250.5, $usd));
        $this->assertSame('9.00 €', Money::format(1000, $eur));
        $this->assertSame(25.0, Money::convert(1000, 0.025));
        $this->assertSame(12.35, Money::round(12.345));
    }

    public function test_settings_repository_caches_busts_on_save_and_encrypts_secrets(): void
    {
        Cache::flush();

        /** @var SettingsRepository $repo */
        $repo = app(SettingsRepository::class);

        $repo->set('general.site_name', 'NIX Shop');
        $this->assertSame('NIX Shop', setting('general.site_name'));
        $this->assertTrue(Cache::has('settings:general:global:global'));

        $repo->set('general.site_name', 'NIX Updated');
        $this->assertSame('NIX Updated', setting('general.site_name'));

        $repo->set('email.smtp_password', 'super-secret', null, null, true);
        $raw = DB::table('settings')->where('group', 'email')->where('key', 'smtp_password')->first();
        $this->assertNotNull($raw);
        $this->assertTrue((bool) $raw->is_encrypted);
        $this->assertStringNotContainsString('super-secret', (string) $raw->value);
        $this->assertSame('super-secret', setting('email.smtp_password'));

        // Updating existing setting updates in-place instead of inserting duplicate NULL-scoped row
        $repo->set('general.site_name', 'NIX Final');
        $this->assertSame(
            1,
            DB::table('settings')->where('group', 'general')->where('key', 'site_name')->whereNull('vendor_id')->whereNull('user_id')->count()
        );
    }

    public function test_table_query_applies_search_sort_filters_and_pagination(): void
    {
        Schema::create('temp_items', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('status');
            $table->timestamps();
        });

        try {
            $modelClass = new class extends Model
            {
                protected $table = 'temp_items';

                protected $guarded = [];
            };

            $modelClass->newQuery()->create(['name' => 'Alpha Shirt', 'status' => 'active']);
            $modelClass->newQuery()->create(['name' => 'Beta Shoes', 'status' => 'inactive']);
            $modelClass->newQuery()->create(['name' => 'Alpha Cap', 'status' => 'active']);

            $request = Request::create('/admin/items', 'GET', [
                'search' => 'Alpha',
                'sort' => 'name',
                'direction' => 'asc',
                'per_page' => 250,
                'filter' => ['status' => 'active'],
            ]);

            $result = TableQuery::for($modelClass->newQuery(), $request)
                ->search(['name'])
                ->sortable(['id', 'name', 'created_at'])
                ->filters(['status'])
                ->paginate(25, 100);

            $this->assertSame(2, $result->total());
            $this->assertSame(100, $result->perPage());
            $this->assertSame('Alpha Cap', $result->items()[0]->name);
            $this->assertSame('Alpha Shirt', $result->items()[1]->name);

            // Panel list pages send top-level filters and `dir` instead of `direction`.
            $panelRequest = Request::create('/admin/items', 'GET', [
                'status' => 'active',
                'sort' => 'name',
                'dir' => 'desc',
            ]);

            $panelResult = TableQuery::for($modelClass->newQuery(), $panelRequest)
                ->sortable(['id', 'name', 'created_at'])
                ->filters(['status'])
                ->paginate();

            $this->assertSame(2, $panelResult->total());
            $this->assertSame(['Alpha Shirt', 'Alpha Cap'], collect($panelResult->items())->pluck('name')->all());
        } finally {
            Schema::dropIfExists('temp_items');
        }
    }

    public function test_has_slug_generates_unique_slugs(): void
    {
        Schema::create('temp_slugs', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->timestamps();
        });

        try {
            $first = TempSlugModel::create(['name' => 'Red Shirt']);
            $second = TempSlugModel::create(['name' => 'Red Shirt']);
            $third = TempSlugModel::create(['name' => 'Red Shirt']);

            $this->assertSame('red-shirt', $first->slug);
            $this->assertSame('red-shirt-2', $second->slug);
            $this->assertSame('red-shirt-3', $third->slug);
        } finally {
            Schema::dropIfExists('temp_slugs');
        }
    }

    public function test_enums_implement_has_options_label_and_color(): void
    {
        $options = ProductStatus::options();

        $this->assertNotEmpty($options);
        $this->assertSame('published', ProductStatus::Published->value);
        $this->assertSame('Published', ProductStatus::Published->label());
        $this->assertSame('success', ProductStatus::Published->color());
        $this->assertArrayHasKey('value', $options[0]);
        $this->assertArrayHasKey('label', $options[0]);
        $this->assertArrayHasKey('color', $options[0]);
    }
}

class TempSlugModel extends Model
{
    use HasSlug;

    protected $table = 'temp_slugs';

    protected $guarded = [];
}
