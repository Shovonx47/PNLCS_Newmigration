<?php

namespace Modules\Reports;

use App\Reports\AbstractReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ClientsReport extends AbstractReport
{
    public function getTitle(): string
    {
        return 'Clients';
    }

    public function getDescription(): string
    {
        return 'Customer listing export with creation date range, contact information, and status.';
    }

    public function getCategory(): string
    {
        return 'Client';
    }

    public function generate(Request $request): array
    {
        [$from, $to] = $this->getDateRange($request);

        $rows = DB::table('clients')
            ->whereNull('deleted_at')
            ->whereBetween('created_at', [$from, $to.' 23:59:59'])
            ->selectRaw("id, first_name, last_name, company_name, email, country, status")
            ->orderByDesc('id')
            ->get();

        return [
            'columns' => ['ID', 'First Name', 'Last Name', 'Company', 'Email', 'Country', 'Status'],
            'rows' => $rows->toArray(),
        ];
    }
}
