<?php

namespace Modules\Reports;

use App\Reports\AbstractReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DirectDebitProcessingReport extends AbstractReport
{
    public function getTitle(): string
    {
        return 'Direct Debit Processing';
    }

    public function getDescription(): string
    {
        return 'Summary of stored bank account payment mandates and pending invoices eligible for direct debit collection.';
    }

    public function getCategory(): string
    {
        return 'Financial';
    }

    public function generate(Request $request): array
    {
        $rows = DB::table('invoices')
            ->join('clients', 'clients.id', '=', 'invoices.client_id')
            ->where('invoices.status', 'unpaid')
            ->where('invoices.payment_method', 'banktransfer')
            ->selectRaw("invoices.id, COALESCE(invoices.invoice_num, CAST(invoices.id AS CHAR)) as invoice_num, CONCAT_WS(' ', clients.first_name, clients.last_name) as client_name, invoices.date, invoices.due_date, invoices.total")
            ->orderBy('invoices.due_date')
            ->get();

        return [
            'columns' => ['Invoice ID', 'Invoice Number', 'Client Name', 'Date Created', 'Due Date', 'Total'],
            'rows' => $rows->toArray(),
            'money_columns' => [5],
            'empty_message' => 'No Data Found For This Report',
        ];
    }

    public function hasDateFilter(): bool
    {
        return false;
    }
}
