<?php

namespace Modules\Reports;

use App\Reports\AbstractReport;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MonthlyOrdersReport extends AbstractReport
{
    public function getTitle(): string
    {
        return 'Monthly Orders';
    }

    public function getDescription(): string
    {
        return 'This report gives a breakdown of the number of units sold of each product per month';
    }

    public function getCategory(): string
    {
        return 'Financial';
    }

    public function generate(Request $request): array
    {
        $year = $this->getYear($request);
        $month = $this->getMonth($request);
        $start = Carbon::create($year, $month, 1)->startOfMonth()->toDateString();
        $end = Carbon::create($year, $month, 1)->endOfMonth()->toDateString();

        $rows = DB::table('products')
            ->leftJoin('services', function ($join) use ($start, $end) {
                $join->on('services.product_id', '=', 'products.id')
                    ->where('services.status', 'active')
                    ->whereBetween('services.registration_date', [$start, $end]);
            })
            ->selectRaw('products.name as product_name, COUNT(services.id) as units_sold, COALESCE(SUM(services.first_payment_amount), 0) as total_value')
            ->groupBy('products.id', 'products.name')
            ->orderBy('products.name')
            ->get();

        $totalValue = (float) $rows->sum('total_value');

        return [
            'display_title' => 'Sales by Product',
            'columns' => ['Product Name', 'Units Sold', 'Value'],
            'rows' => $rows->toArray(),
            'money_columns' => [2],
            'footer_summary' => [
                'label' => 'Total',
                'amount' => $totalValue,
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
