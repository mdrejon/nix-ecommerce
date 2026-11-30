<?php

namespace Modules\AdvanceReport\Contracts;

interface ReportDefinition
{
    public function slug(): string;

    public function title(): string;

    public function description(): string;

    public function requiresModule(): ?string;

    /**
     * @return list<array{key: string, label: string, type: string}>
     */
    public function columns(): array;

    /**
     * @return list<string>
     */
    public function filters(): array;

    /**
     * @return array{type: string, labelKey: string, series: list<array{key: string, label: string}>}
     */
    public function chartConfig(): array;

    /**
     * @param  array<string, mixed>  $filters
     * @return array{
     *   rows: list<array<string, mixed>>,
     *   totals: array<string, float|int>,
     *   chart: array{labels: list<string>, datasets: array<string, list<float|int>>},
     * }
     */
    public function query(array $filters, ?int $vendorId = null): array;
}
