<?php

namespace App\Console\Commands;

use App\Services\Seo\SitemapGenerator;
use Illuminate\Console\Command;

class GenerateSitemapCommand extends Command
{
    protected $signature = 'seo:sitemap';

    protected $description = 'Generate public/sitemap.xml for storefront categories, products, shops, pages, and blogs.';

    public function handle(SitemapGenerator $generator): int
    {
        $path = $generator->writeToPublic();
        $this->info("Generated sitemap at {$path}");

        return self::SUCCESS;
    }
}
