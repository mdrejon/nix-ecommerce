<?php

namespace App\Http\Controllers\Account;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Account\DownloadPermissionResource;
use App\Models\DownloadPermission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DownloadController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $downloads = DownloadPermission::query()
            ->where('user_id', $user->id)
            ->with(['productDownload:id,name,media_id,external_url', 'orderItem.order:id,number'])
            ->latest('id')
            ->paginate(20);

        return Inertia::render('Storefront/Account/Downloads/Index', [
            'downloads' => DownloadPermissionResource::collection($downloads),
        ]);
    }

    public function download(Request $request, string $token): StreamedResponse|RedirectResponse
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $permission = DB::transaction(function () use ($user, $token): DownloadPermission {
            $record = DownloadPermission::query()
                ->where('token', $token)
                ->with(['orderItem.order', 'productDownload.media'])
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($record->user_id !== null && (int) $record->user_id === (int) $user->id, 403);

            $orderPaymentStatus = $record->orderItem?->order?->payment_status;
            abort_unless(
                in_array($orderPaymentStatus, [PaymentStatus::Paid, PaymentStatus::PartiallyRefunded], true),
                403,
                __('Payment for this order is not completed.')
            );

            abort_if(
                $record->expires_at !== null && $record->expires_at->isPast(),
                403,
                __('This download link has expired.')
            );

            abort_if(
                $record->downloads_remaining !== null && $record->downloads_remaining <= 0,
                403,
                __('Download limit reached for this file.')
            );

            $update = ['download_count' => $record->download_count + 1];
            if ($record->downloads_remaining !== null) {
                $update['downloads_remaining'] = max(0, $record->downloads_remaining - 1);
            }

            $record->forceFill($update)->save();

            return $record;
        });

        $productDownload = $permission->productDownload;
        abort_if($productDownload === null, 404);

        if ($productDownload->external_url) {
            return redirect()->away($productDownload->external_url);
        }

        $media = $productDownload->media;
        abort_if($media === null, 404, __('Download file is unavailable.'));

        $path = $media->relativePath();
        abort_unless(Storage::disk($media->disk)->exists($path), 404, __('Download file missing from storage.'));

        $downloadName = $productDownload->name
            ? $productDownload->name.($media->extension ? '.'.$media->extension : '')
            : ($media->original_name ?: $media->filename);

        return Storage::disk($media->disk)->download($path, $downloadName);
    }
}
