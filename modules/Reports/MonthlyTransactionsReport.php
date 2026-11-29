<?php

namespace Modules\Reports;

use App\Models\Transaction;
use App\Reports\AbstractReport;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MonthlyTransactionsReport extends AbstractReport
{
    public function getTitle(): string
    {
        return 'Monthly Transactions';
    }

    public function getDescription(): string
    {
        return 'This report provides a summary of daily payments activity for a given month. The Amount Out figure includes both expenditure transactions and refunds.';
    }

    public function getCategory(): string
    {
        return 'Financial';
    }

    public function generate(Request $request): array
    {
        $year = $this->getYear($request);
        $month = $this->getMonth($request);
        $start = Carbon::create($year, $month, 1)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $daily = DB::table('transactions')
            ->whereNotIn('gateway', Transaction::NON_REVENUE_GATEWAYS)
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->selectRaw('DAY(date) as day_num, SUM(amount_in) as in_amount, SUM(fees) as fee_amount, SUM(amount_out) as out_amount')
            ->groupByRaw('DAY(date)')
            ->get()
            ->keyBy('day_num');

        $rows = [];
        $xLabels = [];
        $overall = 0.0;

        for ($day = 1; $day <= $end->day; $day++) {
            $rec = $daily->get($day);
            $in = (float) ($rec->in_amount ?? 0);
            $fees = (float) ($rec->fee_amount ?? 0);
            $out = (float) ($rec->out_amount ?? 0);
            $bal = $in - $fees - $out;
            $overall += $bal;

            $xLabels[] = str_pad((string) $day, 2, '0', STR_PAD_LEFT);
            $rows[] = (object) [
                'date' => Carbon::create($year, $month, $day)->format('d/m/Y'),
                'amount_in' => round($in, 2),
                'fees' => round($fees, 2),
                'amount_out' => round($out, 2),
                'balance' => round($bal, 2),
            ];
        }

        return [
            'display_title' => 'Monthly Transactions Report',
            'columns' => ['Date', 'Amount In', 'Fees', 'Amount Out', 'Balance'],
            'rows' => $rows,
            'money_columns' => [1, 2, 3, 4],
            'footer_summary' => [
                'label' => 'Balance',
                'amount' => $overall,
            ],
            'chart_type' => 'line',
            'x_labels' => $xLabels,
            'series' => [
                ['key' => 'amount_in', 'label' => 'Amount In', 'color' => '#3366CC'],
                ['key' => 'fees', 'label' => 'Fees', 'color' => '#F9D88C'],
                ['key' => 'amount_out', 'label' => 'Amount Out', 'color' => '#cb4c30'],
            ],
        ];
    }

    public function hasDateFilter(): bool
    {
        return false;
    }

    public function periodFilter(): ?string
    {
        return 'month';
    }
}
