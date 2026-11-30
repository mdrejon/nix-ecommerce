<?php

namespace Modules\AdvanceReport\Reports;

class PosStaffSalesTotalReport extends AbstractReportDefinition
{
    public function __construct(protected PosStaffDailySalesTotalReport $dailyReport) {}

    public function requiresModule(): ?string
    {
        return 'Pos';
    }

    public function slug(): string
    {
        return 'pos-staff-sales-total';
    }

    public function title(): string
    {
        return __('POS Staff Sales Total');
    }

    public function description(): string
    {
        return __('Total POS sales per staff member over the selected date range.');
    }

    public function columns(): array
    {
        return [
            ['key' => 'staff_name', 'label' => __('Staff'), 'type' => 'text'],
            ['key' => 'orders_count', 'label' => __('Orders'), 'type' => 'number'],
            ['key' => 'gross', 'label' => __('Gross'), 'type' => 'money'],
            ['key' => 'discount', 'label' => __('Discount'), 'type' => 'money'],
            ['key' => 'net', 'label' => __('Net'), 'type' => 'money'],
        ];
    }

    public function chartConfig(): array
    {
        return [
            'type' => 'bar',
            'labelKey' => 'staff_name',
            'series' => [
                ['key' => 'net', 'label' => __('Net Sales')],
            ],
        ];
    }

    public function query(array $filters, ?int $vendorId = null): array
    {
        $daily = $this->dailyReport->query($filters, $vendorId);
        $grouped = [];

        foreach ($daily['rows'] as $row) {
            $staff = (string) $row['staff_name'];
            if (! isset($grouped[$staff])) {
                $grouped[$staff] = [
                    'staff_name' => $staff,
                    'orders_count' => 0,
                    'gross' => 0.0,
                    'discount' => 0.0,
                    'net' => 0.0,
                ];
            }

            $grouped[$staff]['orders_count'] += (int) $row['orders_count'];
            $grouped[$staff]['gross'] += (float) $row['gross'];
            $grouped[$staff]['discount'] += (float) $row['discount'];
            $grouped[$staff]['net'] += (float) $row['net'];
        }

        $rows = array_values(array_map(fn (array $g): array => [
            'staff_name' => $g['staff_name'],
            'orders_count' => $g['orders_count'],
            'gross' => round($g['gross'], 2),
            'discount' => round($g['discount'], 2),
            'net' => round($g['net'], 2),
        ], $grouped));

        return [
            'rows' => $rows,
            'totals' => $daily['totals'],
            'chart' => $this->buildChart($rows, 'staff_name', ['net']),
        ];
    }
}
