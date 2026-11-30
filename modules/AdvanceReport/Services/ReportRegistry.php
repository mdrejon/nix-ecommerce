<?php

namespace Modules\AdvanceReport\Services;

use Illuminate\Support\Collection;
use Modules\AdvanceReport\Contracts\ReportDefinition;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportRegistry
{
    /**
     * @var array<string, ReportDefinition>
     */
    protected array $reports = [];

    public function register(ReportDefinition $definition): void
    {
        $this->reports[$definition->slug()] = $definition;
    }

    /**
     * @return Collection<int, ReportDefinition>
     */
    public function available(): Collection
    {
        return collect($this->reports)
            ->filter(function (ReportDefinition $report): bool {
                $required = $report->requiresModule();

                return $required === null || module_enabled($required);
            })
            ->values();
    }

    public function find(string $slug): ?ReportDefinition
    {
        $report = $this->reports[$slug] ?? null;

        if ($report === null) {
            return null;
        }

        $required = $report->requiresModule();
        if ($required !== null && ! module_enabled($required)) {
            return null;
        }

        return $report;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function exportCsv(ReportDefinition $report, array $filters, ?int $vendorId = null): StreamedResponse
    {
        $result = $report->query($filters, $vendorId);
        $columns = $report->columns();
        $filename = sprintf('%s-%s.csv', $report->slug(), now()->format('Y-m-d'));

        return response()->streamDownload(function () use ($columns, $result): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, array_column($columns, 'label'));

            foreach ($result['rows'] as $row) {
                $line = [];
                foreach ($columns as $col) {
                    $value = $row[$col['key']] ?? '';
                    $line[] = $col['type'] === 'money' && is_numeric($value)
                        ? number_format((float) $value, 2, '.', '')
                        : $value;
                }
                fputcsv($handle, $line);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
