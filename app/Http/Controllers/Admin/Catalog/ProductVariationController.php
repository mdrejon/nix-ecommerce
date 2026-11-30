<?php

namespace App\Http\Controllers\Admin\Catalog;

use App\Http\Controllers\Controller;
use App\Services\Catalog\VariationSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductVariationController extends Controller
{
    public function __construct(protected VariationSyncService $variationSync) {}

    public function generate(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can('products.create') || $request->user()?->can('products.edit'), 403);

        $validated = $request->validate([
            'variation_attributes' => ['required', 'array', 'min:1'],
            'variation_attributes.*.attribute_id' => ['required', 'integer', 'exists:attributes,id'],
            'variation_attributes.*.value_ids' => ['required', 'array', 'min:1'],
            'variation_attributes.*.value_ids.*' => ['required', 'integer', 'exists:attribute_values,id'],
        ]);

        return response()->json([
            'combinations' => $this->variationSync->cartesianCombinations($validated['variation_attributes']),
        ]);
    }
}
