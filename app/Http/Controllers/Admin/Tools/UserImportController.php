<?php

namespace App\Http\Controllers\Admin\Tools;

use App\Enums\TransferDirection;
use App\Enums\TransferStatus;
use App\Http\Controllers\Controller;
use App\Jobs\Tools\ImportUsersJob;
use App\Models\DataTransfer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserImportController extends Controller
{
    public function show(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user !== null && ($user->hasAnyRole(['super-admin', 'admin']) || $user->can('tools.edit')), 403);

        return Inertia::render('Admin/Tools/ImportUsers');
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null && ($user->hasAnyRole(['super-admin', 'admin']) || $user->can('tools.edit')), 403);

        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
        ]);

        $path = $request->file('file')->store('imports/users', 'local');

        $transfer = DataTransfer::query()->create([
            'user_id' => $user->id,
            'vendor_id' => null,
            'direction' => TransferDirection::Import,
            'entity' => 'users',
            'file_path' => $path,
            'disk' => 'local',
            'status' => TransferStatus::Queued,
        ]);

        ImportUsersJob::dispatch($transfer);

        return back()->with('success', __('User import queued.'));
    }

    public function sample(Request $request): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user !== null && ($user->hasAnyRole(['super-admin', 'admin']) || $user->can('tools.view')), 403);

        return response()->streamDownload(function (): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fputcsv($out, ['name', 'email', 'phone', 'role']);
            fputcsv($out, ['Sample Customer', 'customer@example.com', '+8801700000000', 'customer']);
            fclose($out);
        }, 'users-sample.csv', ['Content-Type' => 'text/csv']);
    }
}
