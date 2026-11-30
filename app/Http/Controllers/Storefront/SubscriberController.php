<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\SubscribeRequest;
use App\Models\Subscriber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SubscriberController extends Controller
{
    public function store(SubscribeRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();

        $subscriber = Subscriber::subscribeOrResubscribe(
            email: (string) $validated['email'],
            source: $validated['source'] ?? 'footer',
            ip: $request->ip(),
        );

        $message = __('Subscribed to newsletter successfully.');

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'subscriber' => [
                    'email' => $subscriber->email,
                    'status' => $subscriber->status?->value,
                ],
            ]);
        }

        return back()->with('success', $message);
    }

    public function unsubscribe(Request $request, string $token): RedirectResponse|JsonResponse
    {
        $subscriber = Subscriber::query()->where('token', $token)->firstOrFail();
        $subscriber->unsubscribe();

        $message = __('You have been unsubscribed from our newsletter.');

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'email' => $subscriber->email,
                'status' => $subscriber->status?->value,
            ]);
        }

        return redirect()->route('home')->with('success', $message);
    }
}
