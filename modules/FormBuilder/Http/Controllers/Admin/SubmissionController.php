<?php

namespace Modules\FormBuilder\Http\Controllers\Admin;

use App\Enums\SubmissionStatus;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Modules\FormBuilder\Http\Resources\FormSubmissionResource;
use Modules\FormBuilder\Models\Form;
use Modules\FormBuilder\Models\FormSubmission;
use Modules\FormBuilder\Services\FormSubmissionService;
use Modules\MediaManager\Models\Media;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubmissionController extends Controller
{
    public function __construct(protected FormSubmissionService $submissions) {}

    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('vendors.view') || $request->user()?->can('settings.view'), 403);

        $list = FormSubmission::query()
            ->with(['form', 'user:id,name,email', 'vendor:id,name,is_verified'])
            ->when($request->filled('form_id'), fn ($q) => $q->where('form_id', $request->integer('form_id')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->when($request->filled('type'), fn ($q) => $q->whereHas('form', fn ($fq) => $fq->where('type', $request->string('type')->toString())))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('FormBuilder::Admin/Submissions/Index', [
            'submissions' => FormSubmissionResource::collection($list),
            'forms' => Form::query()->orderBy('name')->get(['id', 'name', 'type']),
            'statuses' => SubmissionStatus::options(),
            'filters' => $request->only(['form_id', 'status', 'type']),
        ]);
    }

    public function show(Request $request, FormSubmission $submission): Response
    {
        abort_unless($request->user()?->can('vendors.view') || $request->user()?->can('settings.view'), 403);

        $submission->load(['form', 'user:id,name,email', 'vendor:id,name,is_verified', 'reviewer:id,name']);

        return Inertia::render('FormBuilder::Admin/Submissions/Show', [
            'submission' => FormSubmissionResource::make($submission)->resolve($request),
            'statuses' => SubmissionStatus::options(),
        ]);
    }

    public function review(Request $request, FormSubmission $submission): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null && ($user->can('vendors.edit') || $user->can('vendors.approve') || $user->can('settings.edit')), 403);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(SubmissionStatus::class)],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->submissions->review(
            submission: $submission,
            reviewer: $user,
            status: SubmissionStatus::from($validated['status']),
            note: $validated['note'] ?? null,
        );

        return back()->with('success', __('Submission review saved.'));
    }

    public function downloadFile(Request $request, FormSubmission $submission, Media $media): StreamedResponse
    {
        abort_unless($request->user()?->can('vendors.view') || $request->user()?->can('settings.view'), 403);

        $belongs = $submission->media()->where('media.id', $media->id)->exists();
        abort_unless($belongs, 404);

        $path = $media->relativePath();
        abort_unless(Storage::disk($media->disk)->exists($path), 404);

        return Storage::disk($media->disk)->download($path, $media->original_name ?: $media->filename);
    }
}
