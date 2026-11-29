<?php

namespace Modules\Reports;

use App\Reports\AbstractReport;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NewCustomersReport extends AbstractReport
{
    public function getTitle(): string
    {
        return 'New Customers';
    }

    public function getDescription(): string
    {
        return 'This report shows the total number of new customers, orders and complete orders and compares each of these to the previous year on the graph.';
    }

    public function getCategory(): string
    {
        return 'Client';
    }

    public function generate(Request $request): array
    {
        $year = $this->getYear($request);
        $prevYear = $year - 1;
        $show = (string) $request->input('show', 'signups');
        if (! in_array($show, ['signups', 'orders', 'orderscompleted'], true)) {
            $show = 'signups';
        }

        $signupsCur = DB::table('clients')->whereNull('deleted_at')
            ->whereYear('created_at', $year)
            ->selectRaw('MONTH(created_at) as mo, COUNT(*) as cnt')
            ->groupByRaw('MONTH(created_at)')
            ->pluck('cnt', 'mo');

        $signupsPrev = DB::table('clients')->whereNull('deleted_at')
            ->whereYear('created_at', $prevYear)
            ->selectRaw('MONTH(created_at) as mo, COUNT(*) as cnt')
            ->groupByRaw('MONTH(created_at)')
            ->pluck('cnt', 'mo');

        $ordersCur = DB::table('orders')
            ->whereYear('date', $year)
            ->selectRaw('MONTH(date) as mo, COUNT(*) as cnt')
            ->groupByRaw('MONTH(date)')
            ->pluck('cnt', 'mo');

        $ordersPrev = DB::table('orders')
            ->whereYear('date', $prevYear)
            ->selectRaw('MONTH(date) as mo, COUNT(*) as cnt')
            ->groupByRaw('MONTH(date)')
            ->pluck('cnt', 'mo');

        $completedCur = DB::table('orders')
            ->where('status', 'active')
            ->whereYear('date', $year)
            ->selectRaw('MONTH(date) as mo, COUNT(*) as cnt')
            ->groupByRaw('MONTH(date)')
            ->pluck('cnt', 'mo');

        $completedPrev = DB::table('orders')
            ->where('status', 'active')
            ->whereYear('date', $prevYear)
            ->selectRaw('MONTH(date) as mo, COUNT(*) as cnt')
            ->groupByRaw('MONTH(date)')
            ->pluck('cnt', 'mo');

        $rows = [];
        $chartRows = [];
        $xLabels = [];

        for ($m = 1; $m <= 12; $m++) {
            $monthName = Carbon::create($year, $m, 1)->format('F');
            $xLabels[] = $monthName;

            $sCur = (int) ($signupsCur[$m] ?? 0);
            $oCur = (int) ($ordersCur[$m] ?? 0);
            $cCur = (int) ($completedCur[$m] ?? 0);

            $rows[] = (object) [
                'month' => $monthName.' '.$year,
                'new_signups' => $sCur,
                'orders_placed' => $oCur,
                'orders_completed' => $cCur,
            ];

            $chartRows[] = match ($show) {
                'orders' => [
                    'current' => $oCur,
                    'previous' => (int) ($ordersPrev[$m] ?? 0),
                ],
                'orderscompleted' => [
                    'current' => $cCur,
                    'previous' => (int) ($completedPrev[$m] ?? 0),
                ],
                default => [
                    'current' => $sCur,
                    'previous' => (int) ($signupsPrev[$m] ?? 0),
                ],
            };
        }

        [$chartTitle, $curColor] = match ($show) {
            'orders' => ['Orders Placed', '#DC3912'],
            'orderscompleted' => ['Orders Completed', '#FF9900'],
            default => ['New Signups', '#3366CC'],
        };

        return [
            'columns' => ['Month', 'New Signups', 'Orders Placed', 'Orders Completed'],
            'rows' => $rows,
            'chart_type' => 'area',
            'chart_title' => $chartTitle,
            'chart_legend_pos' => 'right',
            'x_labels' => $xLabels,
            'chart_rows' => $chartRows,
            'series' => [
                ['key' => 'current', 'label' => (string) $year, 'color' => $curColor],
                ['key' => 'previous', 'label' => (string) $prevYear, 'color' => '#888888'],
            ],
            'subtitle_links' => [
                [
                    'label' => 'New Signups',
                    'url' => route('admin.reports.show', ['slug' => $this->getSlug(), 'year' => $year, 'show' => 'signups']),
                    'active' => $show === 'signups',
                ],
                [
                    'label' => 'Orders Placed',
                    'url' => route('admin.reports.show', ['slug' => $this->getSlug(), 'year' => $year, 'show' => 'orders']),
                    'active' => $show === 'orders',
                ],
                [
                    'label' => 'Orders Completed',
                    'url' => route('admin.reports.show', ['slug' => $this->getSlug(), 'year' => $year, 'show' => 'orderscompleted']),
                    'active' => $show === 'orderscompleted',
                ],
            ],
        ];
    }

    public function hasDateFilter(): bool
    {
        return false;
    }

    public function periodFilter(): ?string
    {
        return 'year';
    }

    public function periodInTitle(): bool
    {
        return false;
    }
}
