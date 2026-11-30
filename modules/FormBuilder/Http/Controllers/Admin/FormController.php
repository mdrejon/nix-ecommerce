<?php

namespace Modules\FormBuilder\Http\Controllers\Admin;

use App\Enums\FormType;
use App\Enums\FormVisibility;
use App\Http\Controllers\Controller;
use App\Support\Settings\SettingsRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Modules\FormBuilder\Http\Resources\FormResource;
use Modules\FormBuilder\Models\Form;
use Modules\FormBuilder\Services\FormSubmissionService;

class FormController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('settings.view'), 403);

        $forms = Form::query()
            ->withCount('submissions')
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->string('type')->toString()))
            ->latest('id')
            ->paginate(20);

        return Inertia::render('FormBuilder::Admin/Forms/Index', [
            'forms' => FormResource::collection($forms),
            'types' => FormType::options(),
        ]);
    }

    public function create(Request $request): Response
    {
        abort_unless($request->user()?->can('settings.edit'), 403);

        return Inertia::render('FormBuilder::Admin/Forms/Form', [
            'form' => null,
            'types' => FormType::options(),
            'visibilities' => FormVisibility::options(),
            'field_types' => FormSubmissionService::FIELD_TYPES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('settings.edit'), 403);

        $validated = $this->validateForm($request);
        $form = Form::query()->create($validated);

        return redirect()->route('admin.forms.edit', $form)
            ->with('success', __('Form created successfully.'));
    }

    public function edit(Request $request, Form $form): Response
    {
        abort_unless($request->user()?->can('settings.edit'), 403);

        return Inertia::render('FormBuilder::Admin/Forms/Form', [
            'form' => FormResource::make($form)->resolve($request),
            'types' => FormType::options(),
            'visibilities' => FormVisibility::options(),
            'field_types' => FormSubmissionService::FIELD_TYPES,
        ]);
    }

    public function update(Request $request, Form $form): RedirectResponse
    {
        abort_unless($request->user()?->can('settings.edit'), 403);

        $validated = $this->validateForm($request, $form);
        $form->update($validated);

        return back()->with('success', __('Form updated successfully.'));
    }

    public function destroy(Request $request, Form $form): RedirectResponse
    {
        abort_unless($request->user()?->can('settings.edit'), 403);

        abort_if(in_array($form->type, [FormType::KycVendor, FormType::KycCustomer], true), 422, __('System KYC forms cannot be deleted.'));

        $form->delete();

        return redirect()->route('admin.forms.index')->with('success', __('Form deleted.'));
    }

    public function kyc(Request $request, SettingsRepository $settings): Response
    {
        abort_unless($request->user()?->can('vendors.edit') || $request->user()?->can('settings.edit'), 403);

        $vendorKycForm = Form::query()->where('type', FormType::KycVendor->value)->first();
        $customerKycForm = Form::query()->where('type', FormType::KycCustomer->value)->first();

        return Inertia::render('FormBuilder::Admin/Forms/Kyc', [
            'vendor_kyc_form' => $vendorKycForm ? FormResource::make($vendorKycForm)->resolve($request) : null,
            'customer_kyc_form' => $customerKycForm ? FormResource::make($customerKycForm)->resolve($request) : null,
            'kyc_required' => (bool) $settings->get('vendor.kyc_required', false),
        ]);
    }

    public function updateKycSettings(Request $request, SettingsRepository $settings): RedirectResponse
    {
        abort_unless($request->user()?->can('vendors.edit') || $request->user()?->can('settings.edit'), 403);

        $validated = $request->validate([
            'kyc_required' => ['required', 'boolean'],
        ]);

        $settings->set('vendor.kyc_required', (bool) $validated['kyc_required']);

        return back()->with('success', __('KYC requirement setting updated.'));
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateForm(Request $request, ?Form $existing = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:150', Rule::unique('forms', 'slug')->ignore($existing?->id)],
            'type' => ['required', Rule::enum(FormType::class)],
            'visibility' => ['required', Rule::enum(FormVisibility::class)],
            'allows_edit' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'settings' => ['nullable', 'array'],
            'fields' => ['required', 'array', 'min:1'],
            'fields.*.key' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9_]+$/'],
            'fields.*.label' => ['required', 'string', 'max:150'],
            'fields.*.type' => ['required', Rule::in(FormSubmissionService::FIELD_TYPES)],
            'fields.*.required' => ['sometimes', 'boolean'],
            'fields.*.options' => ['nullable', 'array'],
            'fields.*.placeholder' => ['nullable', 'string', 'max:191'],
            'fields.*.help' => ['nullable', 'string', 'max:255'],
            'fields.*.width' => ['nullable', 'string', 'in:full,half'],
        ]);
    }
}
