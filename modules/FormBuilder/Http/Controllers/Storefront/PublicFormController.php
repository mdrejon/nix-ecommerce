<?php

namespace Modules\FormBuilder\Http\Controllers\Storefront;

use App\Enums\FormVisibility;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\FormBuilder\Models\Form;
use Modules\FormBuilder\Services\FormSubmissionService;

class PublicFormController extends Controller
{
    public function __construct(protected FormSubmissionService $submissions) {}

    public function submit(Request $request, string $slug): RedirectResponse|JsonResponse
    {
        $form = Form::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $user = $request->user();

        if ($form->visibility === FormVisibility::Authenticated) {
            abort_if($user === null, 403);
        } elseif ($form->visibility === FormVisibility::Vendor) {
            abort_unless($user !== null && $user->isVendor(), 403);
        } elseif ($form->visibility === FormVisibility::Customer) {
            abort_unless($user !== null && $user->hasRole('customer'), 403);
        }

        // Honeypot check: bots filling hidden `_hp` field are rejected without storing a submission.
        if (trim((string) $request->input('_hp', '')) !== '') {
            if ($request->wantsJson()) {
                return response()->json(['message' => __('Spam check failed.')], 422);
            }

            return back()->withErrors(['_hp' => __('Spam check failed.')]);
        }

        $submission = $this->submissions->submit(
            $form,
            $request,
            $user,
            $user?->currentVendor()?->id ? (int) $user->currentVendor()->id : null,
        );

        $successMessage = (string) ($form->settings['success_message'] ?? __('Form submitted successfully.'));

        if ($request->wantsJson()) {
            return response()->json([
                'submission_id' => $submission->id,
                'message' => $successMessage,
            ], 201);
        }

        return back()->with('success', $successMessage);
    }
}
