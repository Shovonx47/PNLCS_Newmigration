<?php

namespace Modules\Reports;

use App\Reports\AbstractReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VatMossReport extends AbstractReport
{
    public function getTitle(): string
    {
        return 'Vat Moss';
    }

    public function getDescription(): string
    {
        return 'Summary of VAT/tax collected on paid invoices grouped by customer country.';
    }

    public function getCategory(): string
    {
        return 'Financial';
    }

    public function generate(Request $request): array
    {
        [$from, $to] = $this->getDateRange($request);

        $rows = DB::table('invoices')
            ->join('clients', 'clients.id', '=', 'invoices.client_id')
            ->where('invoices.status', 'paid')
            ->whereBetween('invoices.date_paid', [$from, $to.' 23:59:59'])
            ->selectRaw("COALESCE(NULLIF(clients.country, ''), 'Unknown') as country, COUNT(*) as invoice_count, SUM(invoices.subtotal) as net_total, SUM(invoices.tax + invoices.tax2) as tax_total, SUM(invoices.total) as gross_total")
            ->groupBy('country')
            ->orderByDesc('tax_total')
            ->get();

        return [
            'columns' => ['Country', 'Invoices', 'Subtotal', 'Tax', 'Total'],
            'rows' => $rows->toArray(),
            'money_columns' => [2, 3, 4],
            'empty_message' => 'No Data Found For This Report',
        ];
    }
}
