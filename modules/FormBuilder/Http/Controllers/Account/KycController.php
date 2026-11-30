<?php

namespace Modules\FormBuilder\Http\Controllers\Account;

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
        abort_if($user === null, 403);

        $form = Form::query()
            ->where('type', FormType::KycCustomer->value)
            ->where('is_active', true)
            ->first();

        $submission = $form !== null
            ? FormSubmission::query()
                ->where('form_id', $form->id)
                ->where('user_id', $user->id)
                ->with(['reviewer:id,name'])
                ->latest('id')
                ->first()
            : null;

        return Inertia::render('FormBuilder::Account/Kyc/Index', [
            'form' => $form ? FormResource::make($form)->resolve($request) : null,
            'submission' => $submission ? FormSubmissionResource::make($submission)->resolve($request) : null,
        ]);
    }

    public function submit(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $form = Form::query()
            ->where('type', FormType::KycCustomer->value)
            ->where('is_active', true)
            ->firstOrFail();

        $this->submissions->submit($form, $request, $user);

        return back()->with('success', __('KYC verification submitted successfully.'));
    }
}
