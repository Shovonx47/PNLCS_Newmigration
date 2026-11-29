<?php

namespace Modules\Reports;

use App\Models\Currency;
use App\Reports\AbstractReport;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class IncomeForecastReport extends AbstractReport
{
    public function getTitle(): string
    {
        return 'Income Forecast';
    }

    public function getDescription(): string
    {
        return 'This report shows the projected income for each month of the year if all active services are renewed within that month';
    }

    public function getCategory(): string
    {
        return 'Financial';
    }

    public function generate(Request $request): array
    {
        $cyclesMax = 36;

        $defaultCurrency = Currency::where('is_default', true)->first() ?? Currency::first();
        $currencyId = (int) ($request->input('currency_id') ?: ($defaultCurrency->id ?? 0));
        $currency = $currencyId > 0 ? Currency::find($currencyId) : $defaultCurrency;
        $isDefaultCurrency = $defaultCurrency && $currency && ((int) $currency->id === (int) $defaultCurrency->id);

        $cycleMonthsMap = [
            'monthly' => 1,
            'quarterly' => 3,
            'semiannually' => 6,
            'semi-annually' => 6,
            'semiannual' => 6,
            'semi-annual' => 6,
            'annually' => 12,
            'yearly' => 12,
            'biennially' => 24,
            'triennially' => 36,
        ];

        $totals = [];

        $serviceQuery = DB::table('services')
            ->join('clients', 'clients.id', '=', 'services.client_id')
            ->where('services.status', 'active')
            ->whereNotNull('services.next_due_date');

        if ($currency) {
            if ($isDefaultCurrency) {
                $serviceQuery->where(function ($q) use ($currency) {
                    $q->where('clients.currency_id', $currency->id)
                        ->orWhereNull('clients.currency_id');
                });
            } else {
                $serviceQuery->where('clients.currency_id', $currency->id);
            }
        }

        foreach ($serviceQuery->get(['services.amount', 'services.next_due_date', 'services.billing_cycle']) as $svc) {
            $cycleKey = strtolower(trim((string) $svc->billing_cycle));
            $recurrence = $cycleMonthsMap[$cycleKey] ?? null;
            if ($recurrence === null) {
                continue;
            }

            try {
                $due = Carbon::parse((string) $svc->next_due_date);
            } catch (\Throwable) {
                continue;
            }

            $amount = (float) $svc->amount;
            for ($i = 0; $i <= $cyclesMax; $i += $recurrence) {
                $proj = $due->copy()->startOfMonth()->addMonths($i);
                $yr = $proj->format('Y');
                $mo = $proj->format('m');
                $totals[$yr][$mo][$recurrence] = ($totals[$yr][$mo][$recurrence] ?? 0.0) + $amount;
            }
        }

        $domainQuery = DB::table('domains')
            ->join('clients', 'clients.id', '=', 'domains.client_id')
            ->where('domains.status', 'active')
            ->whereNotNull('domains.next_due_date');

        if ($currency) {
            if ($isDefaultCurrency) {
                $domainQuery->where(function ($q) use ($currency) {
                    $q->where('clients.currency_id', $currency->id)
                        ->orWhereNull('clients.currency_id');
                });
            } else {
                $domainQuery->where('clients.currency_id', $currency->id);
            }
        }

        foreach ($domainQuery->get(['domains.recurring_amount', 'domains.next_due_date', 'domains.registration_period']) as $dom) {
            $regYears = max(1, (int) ($dom->registration_period ?: 1));
            $recurrence = $regYears * 12;
            $bucket = in_array($recurrence, [12, 24, 36], true) ? $recurrence : 12;

            try {
                $due = Carbon::parse((string) $dom->next_due_date);
            } catch (\Throwable) {
                continue;
            }

            $amount = (float) $dom->recurring_amount;
            for ($i = 0; $i <= $cyclesMax; $i += $recurrence) {
                $proj = $due->copy()->startOfMonth()->addMonths($i);
                $yr = $proj->format('Y');
                $mo = $proj->format('m');
                $totals[$yr][$mo][$bucket] = ($totals[$yr][$mo][$bucket] ?? 0.0) + $amount;
            }
        }

        $rows = [];
        $chartRows = [];
        $xLabels = [];
        $overallIncome = 0.0;
        $baseMonth = Carbon::now()->startOfMonth();

        for ($i = 0; $i <= $cyclesMax; $i++) {
            $cursor = $baseMonth->copy()->addMonths($i);
            $yr = $cursor->format('Y');
            $mo = $cursor->format('m');
            $label = $cursor->format('F').' '.$yr;

            $m1 = (float) ($totals[$yr][$mo][1] ?? 0.0);
            $m3 = (float) ($totals[$yr][$mo][3] ?? 0.0);
            $m6 = (float) ($totals[$yr][$mo][6] ?? 0.0);
            $m12 = (float) ($totals[$yr][$mo][12] ?? 0.0);
            $m24 = (float) ($totals[$yr][$mo][24] ?? 0.0);
            $m36 = (float) ($totals[$yr][$mo][36] ?? 0.0);
            $monthlyTotal = $m1 + $m3 + $m6 + $m12 + $m24 + $m36;
            $overallIncome += $monthlyTotal;

            $rows[] = (object) [
                'month' => $label,
                'monthly' => round($m1, 2),
                'quarterly' => round($m3, 2),
                'semi_annual' => round($m6, 2),
                'annual' => round($m12, 2),
                'biennial' => round($m24, 2),
                'triennial' => round($m36, 2),
                'total' => round($monthlyTotal, 2),
            ];

            $xLabels[] = $label;
            $chartRows[] = ['cumulative' => round($overallIncome, 2)];
        }

        return [
            'columns' => ['Month', 'Monthly', 'Quarterly', 'Semi-Annual', 'Annual', 'Biennial', 'Triennial', 'Total'],
            'rows' => $rows,
            'money_columns' => [1, 2, 3, 4, 5, 6, 7],
            'currency_code' => $currency?->code,
            'footer_summary' => [
                'label' => 'Total Projected Income',
                'amount' => $overallIncome,
            ],
            'chart_type' => 'area',
            'chart_legend_pos' => 'top',
            'x_labels' => $xLabels,
            'chart_rows' => $chartRows,
            'series' => [
                ['key' => 'cumulative', 'label' => 'Cumulative Income Forecast Total', 'color' => '#3366CC'],
            ],
        ];
    }

    public function hasDateFilter(): bool
    {
        return false;
    }

    public function hasCurrencyFilter(): bool
    {
        return true;
    }
}
