<?php

namespace Modules\AdvanceReport\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\AdvanceReport\Contracts\ReportDefinition;
use Modules\AdvanceReport\Services\ReportRegistry;
use Symfony\Component\HttpFoundation\StreamedResponse;

abstract class BaseAdvanceReportController extends Controller
{
    public function __construct(protected ReportRegistry $registry) {}

    abstract protected function isVendorPanel(): bool;

    public function index(Request $request): Response
    {
        $this->authorizeAndResolveVendor($request);

        $available = $this->registry->available()->map(fn (ReportDefinition $report): array => [
            'slug' => $report->slug(),
            'title' => $report->title(),
            'description' => $report->description(),
        ])->all();

        $page = $this->isVendorPanel() ? 'AdvanceReport::Vendor/Index' : 'AdvanceReport::Admin/Index';

        return Inertia::render($page, [
            'reports' => $available,
        ]);
    }

    public function show(Request $request, string $report): Response
    {
        $vendorId = $this->authorizeAndResolveVendor($request);
        $definition = $this->registry->find($report);
        abort_if($definition === null, 404);

        $filters = $this->validatedFilters($request);
        $result = $definition->query($filters, $vendorId);

        $available = $this->registry->available()->map(fn (ReportDefinition $item): array => [
            'slug' => $item->slug(),
            'title' => $item->title(),
        ])->all();

        $page = $this->isVendorPanel() ? 'AdvanceReport::Vendor/Show' : 'AdvanceReport::Admin/Show';

        return Inertia::render($page, [
            'report' => [
                'slug' => $definition->slug(),
                'title' => $definition->title(),
                'description' => $definition->description(),
                'columns' => $definition->columns(),
                'chart_config' => $definition->chartConfig(),
                'filters' => $definition->filters(),
            ],
            'rows' => $result['rows'],
            'totals' => $result['totals'],
            'chart' => $result['chart'],
            'filters' => $filters,
            'reports' => $available,
        ]);
    }

    public function export(Request $request, string $report): StreamedResponse
    {
        $vendorId = $this->authorizeAndResolveVendor($request);
        $definition = $this->registry->find($report);
        abort_if($definition === null, 404);

        return $this->registry->exportCsv($definition, $this->validatedFilters($request), $vendorId);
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
     * @return array<string, string>
     */
    protected function validatedFilters(Request $request): array
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'search' => ['nullable', 'string', 'max:150'],
        ]);

        return [
            'from' => (string) ($validated['from'] ?? now()->subDays(29)->toDateString()),
            'to' => (string) ($validated['to'] ?? now()->toDateString()),
            'search' => (string) ($validated['search'] ?? ''),
        ];
    }
}
