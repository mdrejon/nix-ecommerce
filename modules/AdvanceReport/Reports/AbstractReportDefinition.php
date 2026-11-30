<?php

namespace Modules\AdvanceReport\Reports;

use App\Enums\OrderStatusType;
use App\Models\OrderStatus;
use Illuminate\Support\Carbon;
use Modules\AdvanceReport\Contracts\ReportDefinition;

abstract class AbstractReportDefinition implements ReportDefinition
{
    public function requiresModule(): ?string
    {
        return null;
    }

    /**
     * @return list<string>
     */
    public function filters(): array
    {
        return ['from', 'to', 'search'];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{0: Carbon, 1: Carbon}
     */
    protected function dateRange(array $filters): array
    {
        $from = Carbon::parse((string) ($filters['from'] ?? now()->subDays(29)->toDateString()))->startOfDay();
        $to = Carbon::parse((string) ($filters['to'] ?? now()->toDateString()))->endOfDay();

        return [$from, $to];
    }

    /**
     * @return list<int>
     */
    protected function excludedOrderStatusIds(): array
    {
        return OrderStatus::query()
            ->whereIn('type', [OrderStatusType::Cancelled->value, OrderStatusType::Failed->value])
            ->pluck('id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all();
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  list<string>  $seriesKeys
     * @return array{labels: list<string>, datasets: array<string, list<float|int>>}
     */
    protected function buildChart(array $rows, string $labelKey, array $seriesKeys): array
    {
        $labels = [];
        $datasets = [];
        foreach ($seriesKeys as $key) {
            $datasets[$key] = [];
        }

        foreach (array_slice($rows, 0, 30) as $row) {
            $labels[] = (string) ($row[$labelKey] ?? '');
            foreach ($seriesKeys as $key) {
                $datasets[$key][] = $row[$key] ?? 0;
            }
        }

        return [
            'labels' => $labels,
            'datasets' => $datasets,
        ];
    }
}
