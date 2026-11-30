<?php

namespace Modules\B2B\Listeners;

use App\Events\Catalog\ProductSaved;
use Modules\B2B\Services\B2bService;

class SyncProductTiersOnProductSaved
{
    public function __construct(protected B2bService $b2b) {}

    public function handle(ProductSaved $event): void
    {
        if (! array_key_exists('price_tiers', $event->payload) || ! is_array($event->payload['price_tiers'])) {
            return;
        }

        $this->b2b->syncTiers($event->product, $event->payload['price_tiers']);
    }
}
