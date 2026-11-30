<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Language;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LocaleSwitchController extends Controller
{
    public function __invoke(Request $request, string $code): RedirectResponse
    {
        $language = Language::query()
            ->where('code', strtolower($code))
            ->where('is_active', true)
            ->firstOrFail();

        $request->session()->put('locale', $language->code);
        app()->setLocale($language->code);

        return back();
    }
}
