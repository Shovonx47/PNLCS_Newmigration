<?php

namespace Modules\Reports;

use App\Http\Controllers\Admin\ReportController;
use App\Models\Transaction;
use App\Reports\AbstractReport;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnnualIncomeReport extends AbstractReport
{
    public function getTitle(): string
    {
        return 'Annual Income Report';
    }

    public function getDescription(): string
    {
        return 'This report shows the income received broken down by month converted to the base currency using rates at the time of the transaction';
    }

    public function getCategory(): string
    {
        return 'Financial';
    }

    public function generate(Request $request): array
    {
        $year = $this->getYear($request);
        $fromYear = $year - 2;

        $results = DB::table('transactions')
            ->whereNotIn('gateway', Transaction::NON_REVENUE_GATEWAYS)
            ->whereDate('date', '>=', "{$fromYear}-01-01")
            ->whereDate('date', '<=', "{$year}-12-31")
            ->selectRaw("YEAR(date) as yr, MONTH(date) as mo, SUM(CASE WHEN rate > 0 THEN amount_in / rate ELSE amount_in END) as amount_in, SUM(CASE WHEN rate > 0 THEN fees / rate ELSE fees END) as fees, SUM(CASE WHEN rate > 0 THEN amount_out / rate ELSE amount_out END) as amount_out")
            ->groupByRaw('YEAR(date), MONTH(date)')
            ->orderByRaw('YEAR(date), MONTH(date)')
            ->get();

        $values = [];
        foreach ($results as $row) {
            $y = (int) $row->yr;
            $m = (int) $row->mo;
            $in = (float) $row->amount_in;
            $fees = (float) $row->fees;
            $out = (float) $row->amount_out;
            $values[$y][$m] = [
                'in' => $in,
                'fees' => $fees,
                'out' => $out,
                'balance' => $in - $fees - $out,
            ];
        }

        $rows = [];
        $chartRows = [];
        $xLabels = [];
        $totalIn = 0.0;
        $totalFees = 0.0;
        $totalOut = 0.0;
        $overallBalance = 0.0;

        for ($m = 1; $m <= 12; $m++) {
            $monthName = Carbon::create($year, $m, 1)->format('F');
            $xLabels[] = $monthName;

            $cur = $values[$year][$m] ?? ['in' => 0.0, 'fees' => 0.0, 'out' => 0.0, 'balance' => 0.0];
            $totalIn += $cur['in'];
            $totalFees += $cur['fees'];
            $totalOut += $cur['out'];
            $overallBalance += $cur['balance'];

            $rows[] = (object) [
                'month' => $monthName.' '.$year,
                'income' => round($cur['in'], 2),
                'fees' => round($cur['fees'], 2),
                'refunds' => round($cur['out'], 2),
                'net' => round($cur['balance'], 2),
            ];

            $chartRows[] = [
                'y2' => max(0.0, round((float) ($values[$year - 2][$m]['balance'] ?? 0.0), 2)),
                'y1' => max(0.0, round((float) ($values[$year - 1][$m]['balance'] ?? 0.0), 2)),
                'y0' => max(0.0, round((float) $cur['balance'], 2)),
            ];
        }

        return [
            'columns' => ['Month', 'Amount In', 'Fees', 'Amount Out', 'Balance'],
            'rows' => $rows,
            'money_columns' => [1, 2, 3, 4],
            'totals' => ['Balance', $totalIn, $totalFees, $totalOut, $overallBalance],
            'footer_summary' => [
                'label' => 'Balance',
                'amount' => $overallBalance,
            ],
            'chart_type' => 'column',
            'chart_legend_pos' => 'top',
            'x_labels' => $xLabels,
            'chart_rows' => $chartRows,
            'series' => [
                ['key' => 'y2', 'label' => (string) ($year - 2), 'color' => '#3070CF'],
                ['key' => 'y1', 'label' => (string) ($year - 1), 'color' => '#F9D88C'],
                ['key' => 'y0', 'label' => (string) $year, 'color' => '#cb4c30'],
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
}
