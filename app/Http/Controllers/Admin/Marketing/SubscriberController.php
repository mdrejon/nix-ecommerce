<?php

namespace App\Http\Controllers\Admin\Marketing;

use App\Enums\SubscriberStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Marketing\SubscriberResource;
use App\Models\Subscriber;
use App\Support\Tables\TableQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubscriberController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('marketing.view'), 403);

        $subscribers = TableQuery::for($this->filteredQuery($request), $request)
            ->sortable(['id', 'email', 'status', 'source', 'subscribed_at'], 'id', 'desc')
            ->paginate();

        return Inertia::render('Admin/Subscribers/Index', [
            'subscribers' => SubscriberResource::collection($subscribers),
            'filters' => $request->only(['search', 'status', 'source', 'sort', 'per_page']),
            'options' => [
                'statuses' => SubscriberStatus::options(),
            ],
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        abort_unless($request->user()?->can('marketing.view'), 403);

        $filename = 'subscribers-'.now()->format('Y-m-d').'.csv';
        $rows = $this->filteredQuery($request)->orderByDesc('id')->cursor();

        return response()->streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, ['id', 'email', 'status', 'source', 'ip', 'subscribed_at', 'unsubscribed_at']);

            foreach ($rows as $subscriber) {
                fputcsv($handle, [
                    $subscriber->id,
                    $this->escapeCsvValue((string) $subscriber->email),
                    $subscriber->status?->value ?? (string) $subscriber->status,
                    $this->escapeCsvValue((string) ($subscriber->source ?? '')),
                    $this->escapeCsvValue((string) ($subscriber->ip ?? '')),
                    $subscriber->subscribed_at?->toDateTimeString() ?? '',
                    $subscriber->unsubscribed_at?->toDateTimeString() ?? '',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function destroy(Request $request, Subscriber $subscriber): RedirectResponse
    {
        abort_unless($request->user()?->can('marketing.delete'), 403);

        $subscriber->delete();

        return back()->with('success', __('Subscriber removed successfully.'));
    }

    protected function filteredQuery(Request $request): Builder
    {
        $query = Subscriber::query();

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where('email', 'like', '%'.$search.'%');
        }

        if ($status = trim((string) $request->query('status', ''))) {
            $query->where('status', $status);
        }

        if ($source = trim((string) $request->query('source', ''))) {
            $query->where('source', $source);
        }

        return $query;
    }

    protected function escapeCsvValue(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
