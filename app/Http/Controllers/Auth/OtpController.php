<?php

namespace App\Http\Controllers\Auth;

use App\Enums\OtpChannel;
use App\Enums\OtpPurpose;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\OtpSendRequest;
use App\Http\Requests\Auth\OtpVerifyRequest;
use App\Models\User;
use App\Services\Access\OtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class OtpController extends Controller
{
    public function __construct(protected OtpService $otpService) {}

    public function send(OtpSendRequest $request): JsonResponse|RedirectResponse
    {
        $destination = (string) $request->input('destination');
        $channel = OtpChannel::from((string) $request->input('channel'));
        $purpose = OtpPurpose::from((string) $request->input('purpose'));

        $user = $request->user() ?? User::query()
            ->where('email', strtolower($destination))
            ->orWhere('phone', $destination)
            ->first();

        $this->otpService->send($destination, $channel, $purpose, $user, $request->ip());

        if ($request->wantsJson()) {
            return response()->json(['message' => __('Verification code sent.')]);
        }

        return back()->with('success', __('Verification code sent.'));
    }

    public function verify(OtpVerifyRequest $request): JsonResponse|RedirectResponse
    {
        $this->otpService->verify(
            (string) $request->input('destination'),
            (string) $request->input('code'),
            OtpPurpose::from((string) $request->input('purpose')),
        );

        if ($request->wantsJson()) {
            return response()->json(['message' => __('Verification code verified.')]);
        }

        return back()->with('success', __('Verification code verified.'));
    }
}
