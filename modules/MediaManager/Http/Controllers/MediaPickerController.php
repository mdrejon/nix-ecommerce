<?php

namespace Modules\MediaManager\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Resources\MediaResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Modules\MediaManager\Http\Requests\StoreMediaRequest;
use Modules\MediaManager\Models\Media;
use Modules\MediaManager\Services\MediaService;

class MediaPickerController extends Controller
{
    public function __construct(protected MediaService $mediaService) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Media::class);

        $user = $request->user();
        $isVendorPanel = $request->is('vendor', 'vendor/*');
        $vendor = $isVendorPanel ? $user?->currentVendor() : null;

        $search = trim((string) $request->input('search', ''));
        $type = (string) $request->input('type', 'all');

        $query = Media::query()
            ->when($isVendorPanel, fn ($q) => $q->where('vendor_id', $vendor?->id ?? 0))
            ->when($search !== '', fn ($q) => $q->where('original_name', 'like', "%{$search}%"))
            ->when($type === 'image', fn ($q) => $q->where('mime_type', 'like', 'image/%'))
            ->latest('id');

        return MediaResource::collection($query->paginate(24)->withQueryString());
    }

    public function store(StoreMediaRequest $request): JsonResponse
    {
        Gate::authorize('create', Media::class);

        $user = $request->user();
        $isVendorPanel = $request->is('vendor', 'vendor/*');
        $vendorId = $isVendorPanel ? (int) ($user?->currentVendor()?->id ?? 0) : null;

        if ($isVendorPanel && $vendorId === 0) {
            abort(403);
        }

        $files = $request->hasFile('files')
            ? $request->file('files')
            : [$request->file('file')];

        $uploaded = [];
        foreach ($files as $file) {
            if ($file !== null) {
                $uploaded[] = new MediaResource(
                    $this->mediaService->store($file, $vendorId, $user?->id)
                );
            }
        }

        return response()->json([
            'data' => $uploaded,
        ], 201);
    }
}
