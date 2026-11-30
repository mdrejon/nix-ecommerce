<?php

namespace Modules\Report\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Report\Services\SalesReportService;
use Symfony\Component\HttpFoundation\StreamedResponse;

abstract class BaseReportController extends Controller
{
    public function __construct(protected SalesReportService $reports) {}

    abstract protected function isVendorPanel(): bool;

    public function index(Request $request): Response
    {
        $vendorId = $this->authorizeAndResolveVendor($request);
        [$from, $to, $groupBy] = $this->validatedFilters($request);

        $data = $this->reports->summary($from, $to, $groupBy, $vendorId);
        $page = $this->isVendorPanel() ? 'Report::Vendor/Reports/Index' : 'Report::Admin/Reports/Index';

        return Inertia::render($page, [
            'rows' => $data['rows'],
            'totals' => $data['totals'],
            'filters' => [
                'from' => $from,
                'to' => $to,
                'group_by' => $groupBy,
            ],
            'options' => [
                'group_by' => [
                    ['value' => 'day', 'label' => __('Daily')],
                    ['value' => 'week', 'label' => __('Weekly')],
                    ['value' => 'month', 'label' => __('Monthly')],
                ],
            ],
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $vendorId = $this->authorizeAndResolveVendor($request);
        [$from, $to, $groupBy] = $this->validatedFilters($request);

        return $this->reports->exportCsv($from, $to, $groupBy, $vendorId);
    }

    protected function authorizeAndResolveVendor(Request $request): ?int
    {
        $user = $request->user();
        abort_if($user === null, 403);

        if ($this->isVendorPanel()) {
            $vendor = $user->currentVendor();
            abort_unless($vendor !== null && $user->can('vendor.reports.view'), 403);

            return (int) $vendor->id;
        }

        abort_unless($user->hasAnyRole(['super-admin', 'admin']) || $user->can('reports.view'), 403);

        return null;
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     */
    protected function validatedFilters(Request $request): array
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'group_by' => ['nullable', 'string', 'in:day,week,month'],
        ]);

        $from = (string) ($validated['from'] ?? now()->subDays(29)->toDateString());
        $to = (string) ($validated['to'] ?? now()->toDateString());
        $groupBy = (string) ($validated['group_by'] ?? 'day');

        return [$from, $to, $groupBy];
    }
}
