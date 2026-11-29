<?php

namespace Modules\Reports;

use App\Reports\AbstractReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InvoicesReport extends AbstractReport
{
    public function getTitle(): string
    {
        return 'Invoices';
    }

    public function getDescription(): string
    {
        return 'This report provides a breakdown of invoices created within a selected date range.';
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
            ->whereBetween('invoices.date', [$from, $to])
            ->selectRaw("invoices.id, CONCAT_WS(' ', clients.first_name, clients.last_name) as client_name, invoices.date, invoices.due_date, invoices.payment_method, invoices.total, invoices.status")
            ->orderByDesc('invoices.id')
            ->get();

        return [
            'columns' => ['Invoice ID', 'Client Name', 'Date Created', 'Due Date', 'Payment Method', 'Total', 'Status'],
            'rows' => $rows->toArray(),
            'money_columns' => [5],
        ];
    }
}
