<?php

namespace Modules\Reports;

use App\Reports\AbstractReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ClientReport extends AbstractReport
{
    public function getTitle(): string
    {
        return 'Client';
    }

    public function getDescription(): string
    {
        return 'Individual client account summary including services, domains, invoices, and credit balance.';
    }

    public function getCategory(): string
    {
        return 'Client';
    }

    public function generate(Request $request): array
    {
        $rows = DB::table('clients')
            ->whereNull('deleted_at')
            ->selectRaw("id, CONCAT_WS(' ', first_name, last_name) as client_name, email, status, credit, created_at")
            ->orderByDesc('id')
            ->limit(250)
            ->get();

        return [
            'columns' => ['ID', 'Client', 'Email', 'Status', 'Credit', 'Registered'],
            'rows' => $rows->toArray(),
            'money_columns' => [4],
        ];
    }

    public function hasDateFilter(): bool
    {
        return false;
    }
}
