<?php

namespace Modules\Reports;

use App\Http\Controllers\Admin\ReportController;
use App\Reports\AbstractReport;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CreditsReviewerReport extends AbstractReport
{
    public function getTitle(): string
    {
        return 'Credits Reviewer';
    }

    public function getDescription(): string
    {
        return 'This report allows you to review all the credits issued to clients between 2 dates you specify';
    }

    public function getCategory(): string
    {
        return 'Financial';
    }

    public function generate(Request $request): array
    {
        $defaultFrom = Carbon::today()->subDays(29);
        $defaultTo = Carbon::today();
        $from = $defaultFrom;
        $to = $defaultTo;

        $range = trim((string) $request->input('range', ''));
        if ($range !== '' && str_contains($range, ' - ')) {
            [$rFrom, $rTo] = array_map('trim', explode(' - ', $range, 2));
            $pFrom = ReportController::parseFlexibleDate($rFrom);
            $pTo = ReportController::parseFlexibleDate($rTo);
            if ($pFrom && $pTo) {
                $from = $pFrom;
                $to = $pTo;
            }
        }

        $rangeDisplay = $from->format('d/m/Y').' - '.$to->format('d/m/Y');

        $rows = DB::table('credits')
            ->join('clients', 'clients.id', '=', 'credits.client_id')
            ->leftJoin('admins', 'admins.id', '=', 'credits.admin_id')
            ->whereBetween('credits.date', [$from->toDateString(), $to->toDateString()])
            ->selectRaw("credits.id, credits.client_id, CONCAT_WS(' ', clients.first_name, clients.last_name) as client_name, credits.date, credits.description, credits.amount, COALESCE(CONCAT_WS(' ', admins.first_name, admins.last_name), 'System') as admin_user")
            ->orderByDesc('credits.date')
            ->get();

        return [
            'columns' => ['Credit ID', 'Client ID', 'Client Name', 'Date', 'Description', 'Amount', 'Admin User'],
            'rows' => $rows->toArray(),
            'money_columns' => [5],
            'empty_message' => 'No Data Found For This Report',
            'filter_box' => [
                'range' => $rangeDisplay,
            ],
        ];
    }

    public function hasDateFilter(): bool
    {
        return false;
    }
}
