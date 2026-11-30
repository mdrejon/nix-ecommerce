<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\PageType;
use App\Http\Controllers\Controller;
use App\Support\Settings\SettingsRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;
use Modules\CMS\Models\Page;
use Modules\CMS\Services\HomePageService;

class HomeController extends Controller
{
    public function __invoke(Request $request, HomePageService $homePages, SettingsRepository $settings): Response
    {
        $page = null;
        $sections = [];

        if (Schema::hasTable('pages') && Schema::hasTable('page_sections')) {
            $page = Page::query()
                ->whereNull('vendor_id')
                ->where('type', PageType::Home)
                ->where('is_active', true)
                ->orderByDesc('is_default_home')
                ->orderBy('id')
                ->first();

            if ($page !== null) {
                $sections = $homePages->resolve($page);
            }
        }

        $siteName = (string) $settings->get('general.site_name', config('app.name', 'NIX eCommerce'));

        return Inertia::render('Storefront/Home', [
            'page' => $page ? [
                'id' => $page->id,
                'title' => $page->title,
                'slug' => $page->slug,
                'layout' => $page->layout,
            ] : null,
            'sections' => $sections,
            'seo' => [
                'title' => $page?->meta_title ?: $siteName,
                'description' => $page?->meta_description ?: '',
                'og_image' => $page?->metaImage?->url,
            ],
        ]);
    }
}
