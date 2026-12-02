<?php

/*
 * Route lists exposed to the browser by `@routes('<group>')`.
 * The storefront only needs public/account routes; the panel does not need the mobile API.
 * Keeping the lists small cuts ~60 KB from every storefront HTML response.
 */
return [
    'groups' => [
        'storefront' => [
            '!admin.*',
            '!vendor.*',
            '!delivery.*',
            '!api.*',
            '!sanctum.*',
            '!storage.*',
            '!boost.*',
            '!sitemap',
        ],
        'panel' => [
            '!api.*',
            '!sanctum.*',
            '!storage.*',
            '!boost.*',
            '!sitemap',
        ],
    ],
];
