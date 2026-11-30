<?php

namespace App\Http\Controllers\Admin\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Settings\ApiKeyRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ApiKeyController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('settings.view'), 403);

        $tokens = $request->user()
            ->tokens()
            ->latest()
            ->get(['id', 'name', 'abilities', 'last_used_at', 'expires_at', 'created_at']);

        return Inertia::render('Admin/Settings/ApiKeys', [
            'tokens' => $tokens,
            'newToken' => $request->session()->get('plain_text_token'),
        ]);
    }

    public function store(ApiKeyRequest $request): RedirectResponse
    {
        $abilities = $request->validated('abilities') ?? ['*'];
        $token = $request->user()->createToken(
            (string) $request->validated('name'),
            $abilities,
        );

        return back()
            ->with('success', 'API key created.')
            ->with('plain_text_token', $token->plainTextToken);
    }

    public function destroy(Request $request, int $tokenId): RedirectResponse
    {
        abort_unless($request->user()?->can('settings.edit'), 403);

        $token = $request->user()->tokens()->findOrFail($tokenId);
        $token->delete();

        return back()->with('success', 'API key revoked.');
    }
}
