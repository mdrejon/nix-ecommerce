<?php

namespace Modules\GeoLocale\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\GeoLocale\Services\LocationCache;
use Modules\GeoLocale\Services\LocationResolver;

class PublicLocationController extends Controller
{
    public function __construct(
        protected LocationCache $cache,
        protected LocationResolver $resolver,
    ) {}

    public function countries(): JsonResponse
    {
        return response()->json([
            'data' => $this->cache->countries(),
        ]);
    }

    public function states(Request $request): JsonResponse
    {
        $countryId = $request->integer('country_id');

        if ($countryId <= 0) {
            return response()->json(['data' => []]);
        }

        return response()->json([
            'data' => $this->cache->states($countryId),
        ]);
    }

    public function cities(Request $request): JsonResponse
    {
        $stateId = $request->integer('state_id');

        if ($stateId <= 0) {
            return response()->json(['data' => []]);
        }

        return response()->json([
            'data' => $this->cache->cities($stateId),
        ]);
    }

    public function detected(Request $request): JsonResponse
    {
        $country = $this->resolver->resolveCountry($request);

        return response()->json([
            'data' => $country?->only(['id', 'name', 'iso2', 'iso3', 'phone_code', 'currency_code']),
        ]);
    }
}
