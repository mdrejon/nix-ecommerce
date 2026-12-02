<?php

namespace Modules\AdvanceReport\Reports;

use App\Enums\OrderChannel;
use App\Models\Order;
use App\Models\SubOrder;
use App\Support\SchemaState;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class PosStaffDailySalesTotalReport extends AbstractReportDefinition
{
    public function requiresModule(): ?string
    {
        return 'Pos';
    }

    public function slug(): string
    {
        return 'pos-staff-daily-sales-total';
    }

    public function title(): string
    {
        return __('POS Staff Daily Sales Total');
    }

    public function description(): string
    {
        return __('Daily POS sales aggregated by staff member.');
    }

    public function columns(): array
    {
        return [
            ['key' => 'date', 'label' => __('Date'), 'type' => 'date'],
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
            'labelKey' => 'date',
            'series' => [
                ['key' => 'net', 'label' => __('Net Sales')],
            ],
        ];
    }

    public function query(array $filters, ?int $vendorId = null): array
    {
        [$start, $end] = $this->dateRange($filters);
        $excluded = $this->excludedOrderStatusIds();
        $hasPosSessions = SchemaState::hasTable('pos_sessions') && Schema::hasColumn('orders', 'pos_session_id');

        $buckets = [];

        if ($vendorId !== null) {
            $query = SubOrder::query()
                ->join('orders', 'orders.id', '=', 'sub_orders.order_id')
                ->where('sub_orders.vendor_id', $vendorId)
                ->where('orders.channel', OrderChannel::Pos->value)
                ->whereNotIn('sub_orders.order_status_id', $excluded)
                ->whereBetween('orders.placed_at', [$start, $end]);

            if ($hasPosSessions) {
                $query->leftJoin('pos_sessions', 'pos_sessions.id', '=', 'orders.pos_session_id')
                    ->leftJoin('users as staff', 'staff.id', '=', 'pos_sessions.user_id')
                    ->select([
                        'orders.placed_at',
                        'sub_orders.subtotal',
                        'sub_orders.discount_total',
                        'sub_orders.grand_total',
                        'staff.name as staff_name',
                    ]);
            } else {
                $query->select([
                    'orders.placed_at',
                    'sub_orders.subtotal',
                    'sub_orders.discount_total',
                    'sub_orders.grand_total',
                ]);
            }

            $rows = $query->get();
        } else {
            $query = Order::query()
                ->where('orders.channel', OrderChannel::Pos->value)
                ->whereNotIn('orders.order_status_id', $excluded)
                ->whereBetween('orders.placed_at', [$start, $end]);

            if ($hasPosSessions) {
                $query->leftJoin('pos_sessions', 'pos_sessions.id', '=', 'orders.pos_session_id')
                    ->leftJoin('users as staff', 'staff.id', '=', 'pos_sessions.user_id')
                    ->select([
                        'orders.placed_at',
                        'orders.subtotal',
                        'orders.discount_total',
                        'orders.grand_total',
                        'staff.name as staff_name',
                    ]);
            } else {
                $query->select([
                    'orders.placed_at',
                    'orders.subtotal',
                    'orders.discount_total',
                    'orders.grand_total',
                ]);
            }

            $rows = $query->get();
        }

        foreach ($rows as $row) {
            $date = Carbon::parse($row->placed_at)->toDateString();
            $staff = (string) ($row->staff_name ?? __('POS Staff'));
            $key = $date.'|'.$staff;

            if (! isset($buckets[$key])) {
                $buckets[$key] = [
                    'date' => $date,
                    'staff_name' => $staff,
                    'orders_count' => 0,
                    'gross' => 0.0,
                    'discount' => 0.0,
                    'net' => 0.0,
                ];
            }

            $buckets[$key]['orders_count'] += 1;
            $buckets[$key]['gross'] += (float) $row->subtotal;
            $buckets[$key]['discount'] += (float) $row->discount_total;
            $buckets[$key]['net'] += (float) $row->grand_total;
        }

        $resultRows = array_values(array_map(fn (array $b): array => [
            'date' => $b['date'],
            'staff_name' => $b['staff_name'],
            'orders_count' => $b['orders_count'],
            'gross' => round($b['gross'], 2),
            'discount' => round($b['discount'], 2),
            'net' => round($b['net'], 2),
        ], $buckets));

        return [
            'rows' => $resultRows,
            'totals' => [
                'orders_count' => (int) array_sum(array_column($resultRows, 'orders_count')),
                'gross' => round((float) array_sum(array_column($resultRows, 'gross')), 2),
                'discount' => round((float) array_sum(array_column($resultRows, 'discount')), 2),
                'net' => round((float) array_sum(array_column($resultRows, 'net')), 2),
            ],
            'chart' => $this->buildChart($resultRows, 'date', ['net']),
        ];
    }
}
