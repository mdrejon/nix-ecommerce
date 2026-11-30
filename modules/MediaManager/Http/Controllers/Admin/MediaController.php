<?php

namespace Modules\MediaManager\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\MediaResource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Modules\MediaManager\Http\Requests\StoreMediaRequest;
use Modules\MediaManager\Models\Media;
use Modules\MediaManager\Services\MediaService;

class MediaController extends Controller
{
    public function __construct(protected MediaService $mediaService) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Media::class);

        $search = trim((string) $request->input('search', ''));
        $type = (string) $request->input('type', 'all');

        $query = Media::query()
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('original_name', 'like', "%{$search}%")
                        ->orWhere('alt', 'like', "%{$search}%");
                });
            })
            ->when($type === 'image', fn ($q) => $q->where('mime_type', 'like', 'image/%'))
            ->when($type === 'document', fn ($q) => $q->where('mime_type', 'application/pdf'))
            ->when($type === 'archive', fn ($q) => $q->whereIn('extension', ['zip']))
            ->latest('id');

        $items = MediaResource::collection($query->paginate(30)->withQueryString());

        $stats = [
            'total' => Media::count(),
            'size' => (int) Media::sum('size'),
        ];

        return Inertia::render('MediaManager::Admin/Media/Index', [
            'items' => $items,
            'filters' => [
                'search' => $search,
                'type' => $type,
            ],
            'stats' => $stats,
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Media::class);

        return Inertia::render('MediaManager::Admin/Media/Create');
    }

    public function store(StoreMediaRequest $request): RedirectResponse
    {
        Gate::authorize('create', Media::class);

        $files = $request->hasFile('files')
            ? $request->file('files')
            : [$request->file('file')];

        foreach ($files as $file) {
            if ($file !== null) {
                $this->mediaService->store($file, null, $request->user()?->id);
            }
        }

        return redirect()
            ->route('admin.media.index')
            ->with('success', __('Files uploaded successfully.'));
    }

    public function destroy(Request $request, Media $media): RedirectResponse
    {
        Gate::authorize('delete', $media);

        $this->mediaService->delete($media, $request->boolean('force'));

        return back()->with('success', __('Media deleted successfully.'));
    }
}
