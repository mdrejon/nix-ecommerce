<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Services\Storefront\CategoryTreeService;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function __invoke(CategoryTreeService $categoryTree): Response
    {
        return Inertia::render('Storefront/Categories', [
            'categories' => $categoryTree->tree(),
        ]);
    }
}
