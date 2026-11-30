<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\PageType;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\CMS\Models\Page;
use Modules\CMS\Services\HomePageService;

class PageController extends Controller
{
    public function __invoke(Request $request, string $slug, HomePageService $homePages): Response
    {
        $page = Page::query()
            ->whereNull('vendor_id')
            ->where('slug', $slug)
            ->where('is_active', true)
            ->with('metaImage:id,disk,directory,filename')
            ->firstOrFail();

        $seo = [
            'title' => $page->meta_title ?: $page->title,
            'description' => $page->meta_description ?: '',
            'og_image' => $page->metaImage?->url,
        ];

        if ($page->type === PageType::Home) {
            return Inertia::render('Storefront/Home', [
                'page' => [
                    'id' => $page->id,
                    'title' => $page->title,
                    'slug' => $page->slug,
                    'layout' => $page->layout,
                ],
                'sections' => $homePages->resolve($page),
                'seo' => $seo,
            ]);
        }

        return Inertia::render('Storefront/Page', [
            'page' => [
                'id' => $page->id,
                'title' => $page->title,
                'slug' => $page->slug,
                'content' => $page->content,
            ],
            'seo' => $seo,
        ]);
    }
}
