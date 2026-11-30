<?php

namespace Tests\Feature\Marketing;

use App\Enums\PopupFrequency;
use App\Enums\PopupPosition;
use App\Enums\PopupType;
use App\Enums\SubscriberStatus;
use App\Models\Popup;
use App\Models\Subscriber;
use App\Models\User;
use App\Services\Marketing\PopupResolver;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia;
use Modules\MediaManager\Models\Media;
use Tests\TestCase;

class PopupsAndSubscribersTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesAndPermissionsSeeder::class,
        ]);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');
    }

    public function test_admin_can_crud_and_preview_popups_with_design_json(): void
    {
        $media = Media::query()->create([
            'disk' => 'public',
            'directory' => 'uploads',
            'filename' => 'popup-banner.jpg',
            'original_name' => 'popup-banner.jpg',
            'mime_type' => 'image/jpeg',
            'extension' => 'jpg',
            'size' => 12345,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.popups.create'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Popups/Form')
                ->where('popup', null)
                ->has('options.types')
                ->has('options.positions')
                ->has('options.frequencies')
            );

        $this->actingAs($this->admin)
            ->post(route('admin.popups.store'), [
                'name' => 'Holiday Welcome',
                'type' => PopupType::Newsletter->value,
                'title' => 'Get 10% off',
                'content' => '<p>Join us</p><script>alert(1)</script>',
                'image_id' => $media->id,
                'button_title' => 'Shop Now',
                'button_link' => '/search-products',
                'pages' => ['home', 'product'],
                'position' => PopupPosition::Center->value,
                'width' => 600,
                'height' => 420,
                'delay_seconds' => 5,
                'frequency' => PopupFrequency::OncePerSession->value,
                'login_enabled' => false,
                'design' => [
                    'popup_bg_color' => '#ffffff',
                    'texts' => [
                        ['text' => 'Get 10% off', 'size' => '24px', 'color' => '#000000'],
                    ],
                ],
                'is_active' => true,
            ])
            ->assertRedirect(route('admin.popups.index'));

        $popup = Popup::query()->firstOrFail();
        $this->assertSame('Holiday Welcome', $popup->name);
        $this->assertStringContainsString('<p>Join us</p>', (string) $popup->content);
        $this->assertStringNotContainsString('<script>', (string) $popup->content);

        $this->actingAs($this->admin)
            ->get(route('admin.popups.show', $popup))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Popups/Show')
                ->where('popup.id', $popup->id)
                ->where('popup.design.popup_bg_color', '#ffffff')
            );

        $this->actingAs($this->admin)
            ->get(route('admin.popups.edit', $popup))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Popups/Form')
                ->where('popup.id', $popup->id)
            );

        $this->actingAs($this->admin)
            ->put(route('admin.popups.update', $popup), [
                'name' => 'Holiday Welcome Updated',
                'type' => PopupType::Promo->value,
                'title' => 'Updated Promo',
                'pages' => ['*'],
                'position' => PopupPosition::BottomRight->value,
                'frequency' => PopupFrequency::EveryVisit->value,
                'is_active' => true,
            ])
            ->assertRedirect(route('admin.popups.index'));

        $this->assertSame('Holiday Welcome Updated', $popup->fresh()->name);

        $this->actingAs($this->admin)
            ->get(route('admin.popups.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Popups/Index')
                ->has('popups.data', 1)
            );

        $this->actingAs($this->admin)
            ->delete(route('admin.popups.destroy', $popup))
            ->assertRedirect();

        $this->assertDatabaseMissing('popups', ['id' => $popup->id]);
    }

    public function test_storefront_popup_resolver_respects_schedule_and_page_targeting(): void
    {
        // Out-of-schedule popup targeting all pages must not match
        Popup::query()->create([
            'name' => 'Expired Promo',
            'type' => PopupType::Promo,
            'title' => 'Expired',
            'pages' => ['*'],
            'position' => PopupPosition::Center,
            'delay_seconds' => 3,
            'frequency' => PopupFrequency::OncePerSession,
            'starts_at' => now()->subDays(10),
            'ends_at' => now()->subDay(),
            'is_active' => true,
        ]);

        // Future popup must not match
        Popup::query()->create([
            'name' => 'Future Promo',
            'type' => PopupType::Announcement,
            'title' => 'Coming Soon',
            'pages' => ['*'],
            'position' => PopupPosition::Top,
            'delay_seconds' => 3,
            'frequency' => PopupFrequency::OncePerSession,
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDays(5),
            'is_active' => true,
        ]);

        // Active popup targeting only product pages
        $productPopup = Popup::query()->create([
            'name' => 'Product Deal',
            'type' => PopupType::Promo,
            'title' => 'Flash Sale',
            'pages' => ['product'],
            'position' => PopupPosition::BottomLeft,
            'delay_seconds' => 2,
            'frequency' => PopupFrequency::Once,
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHour(),
            'is_active' => true,
        ]);

        PopupResolver::clearCache();

        // Home page has no matching popup
        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('popup', null)
            );

        // Product page matches Product Deal popup
        $resolver = app(PopupResolver::class);
        $productResolved = $resolver->forRequest(Request::create('/products/wireless-mouse', 'GET'));
        $this->assertNotNull($productResolved);
        $this->assertSame($productPopup->id, $productResolved['id']);

        // Cart page does not match product-only popup
        $this->assertNull($resolver->forRequest(Request::create('/carts', 'GET')));

        // Creating an active home popup makes it appear on '/'
        $this->actingAs($this->admin)
            ->post(route('admin.popups.store'), [
                'name' => 'Home Newsletter',
                'type' => PopupType::Newsletter->value,
                'title' => 'Welcome Home',
                'pages' => ['home'],
                'position' => PopupPosition::Center->value,
                'frequency' => PopupFrequency::OncePerSession->value,
                'is_active' => true,
            ])
            ->assertRedirect(route('admin.popups.index'));

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('popup.name', 'Home Newsletter')
            );
    }

    public function test_popup_cache_survives_a_serializing_cache_store(): void
    {
        // Production stores serialize values and refuse to unserialize objects (cache.serializable_classes = false).
        config(['cache.stores.array.serialize' => true]);
        Cache::forgetDriver('array');

        Popup::query()->create([
            'name' => 'Site Wide',
            'type' => PopupType::Promo,
            'title' => 'Hello',
            'pages' => ['*'],
            'position' => PopupPosition::Center,
            'delay_seconds' => 1,
            'frequency' => PopupFrequency::OncePerSession,
            'is_active' => true,
        ]);
        PopupResolver::clearCache();

        // First request fills the cache, the second one reads it back.
        $this->get('/')->assertOk();
        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->where('popup.name', 'Site Wide'));
    }

    public function test_subscribe_twice_keeps_single_row_and_supports_unsubscribe_and_admin_export(): void
    {
        $this->post(route('subscribe'), [
            'email' => '  Alice@Example.COM  ',
            'source' => 'popup',
        ])->assertRedirect();

        $this->post(route('subscribe'), [
            'email' => 'alice@example.com',
            'source' => 'footer',
        ])->assertRedirect();

        $this->assertDatabaseCount('subscribers', 1);

        $subscriber = Subscriber::query()->firstOrFail();
        $this->assertSame('alice@example.com', $subscriber->email);
        $this->assertSame(SubscriberStatus::Subscribed, $subscriber->status);
        $this->assertSame(40, strlen($subscriber->token));
        $this->assertSame('footer', $subscriber->source);

        // Unsubscribe via token
        $this->get(route('unsubscribe', $subscriber->token))
            ->assertRedirect(route('home'));

        $subscriber->refresh();
        $this->assertSame(SubscriberStatus::Unsubscribed, $subscriber->status);
        $this->assertNotNull($subscriber->unsubscribed_at);

        // Re-subscribing keeps same single row and restores status
        $this->post(route('subscribe'), [
            'email' => 'alice@example.com',
        ])->assertRedirect();

        $this->assertDatabaseCount('subscribers', 1);
        $subscriber->refresh();
        $this->assertSame(SubscriberStatus::Subscribed, $subscriber->status);
        $this->assertNull($subscriber->unsubscribed_at);

        // Admin subscribers list + search + CSV export + delete
        $this->actingAs($this->admin)
            ->get(route('admin.subscribers.index', ['search' => 'alice']))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Subscribers/Index')
                ->has('subscribers.data', 1)
                ->where('subscribers.data.0.email', 'alice@example.com')
            );

        $exportResponse = $this->actingAs($this->admin)
            ->get(route('admin.subscribers.export'))
            ->assertOk();

        $csv = $exportResponse->streamedContent();
        $this->assertStringContainsString('email,status,source', $csv);
        $this->assertStringContainsString('alice@example.com', $csv);

        $this->actingAs($this->admin)
            ->delete(route('admin.subscribers.destroy', $subscriber))
            ->assertRedirect();

        $this->assertDatabaseCount('subscribers', 0);
    }
}
