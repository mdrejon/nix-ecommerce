<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Currency;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CurrencySwitchController extends Controller
{
    public function __invoke(Request $request, string $code): RedirectResponse
    {
        $currency = Currency::query()
            ->where('code', strtoupper($code))
            ->where('is_active', true)
            ->firstOrFail();

        $request->session()->put('currency', $currency->code);

        return back();
    }
}
