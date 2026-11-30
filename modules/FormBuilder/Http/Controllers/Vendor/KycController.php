<?php

namespace Modules\FormBuilder\Http\Controllers\Vendor;

use App\Enums\FormType;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\FormBuilder\Http\Resources\FormResource;
use Modules\FormBuilder\Http\Resources\FormSubmissionResource;
use Modules\FormBuilder\Models\Form;
use Modules\FormBuilder\Models\FormSubmission;
use Modules\FormBuilder\Services\FormSubmissionService;

class KycController extends Controller
{
    public function __construct(protected FormSubmissionService $submissions) {}

    public function edit(Request $request): Response
    {
        $user = $request->user();
        $vendor = $user?->currentVendor();
        abort_unless($user !== null && $vendor !== null, 403);

        $form = Form::query()
            ->where('type', FormType::KycVendor->value)
            ->where('is_active', true)
            ->first();

        $submission = $form !== null
            ? FormSubmission::query()
                ->where('form_id', $form->id)
                ->where('vendor_id', (int) $vendor->id)
                ->with(['reviewer:id,name'])
                ->latest('id')
                ->first()
            : null;

        return Inertia::render('FormBuilder::Vendor/Kyc/Index', [
            'form' => $form ? FormResource::make($form)->resolve($request) : null,
            'submission' => $submission ? FormSubmissionResource::make($submission)->resolve($request) : null,
            'vendor_verified' => (bool) $vendor->is_verified,
            'kyc_required' => (bool) setting('vendor.kyc_required', false),
        ]);
    }

    public function submit(Request $request): RedirectResponse
    {
        $user = $request->user();
        $vendor = $user?->currentVendor();
        abort_unless($user !== null && $vendor !== null, 403);

        $form = Form::query()
            ->where('type', FormType::KycVendor->value)
            ->where('is_active', true)
            ->firstOrFail();

        $this->submissions->submit($form, $request, $user, (int) $vendor->id);

        return back()->with('success', __('KYC verification submitted and pending admin review.'));
    }
}
