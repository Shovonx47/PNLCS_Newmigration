<?php

namespace Modules\Reports;

use App\Http\Controllers\Admin\ReportController;
use App\Models\Admin;
use App\Reports\AbstractReport;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TicketFeedbackCommentsReport extends AbstractReport
{
    public function getTitle(): string
    {
        return 'Ticket Feedback Comments';
    }

    public function getDescription(): string
    {
        return 'This report allows you to review feedback comments submitted by customers.';
    }

    public function getCategory(): string
    {
        return 'Support';
    }

    public function generate(Request $request): array
    {
        $admins = Admin::orderBy('first_name')->get(['id', 'first_name', 'last_name']);
        $staffOptions = [];
        foreach ($admins as $adm) {
            $staffOptions[$adm->id] = trim($adm->first_name.' '.$adm->last_name);
        }

        $staffId = (int) $request->input('staffid', 0);
        $from = Carbon::today()->subDays(6)->startOfDay();
        $to = Carbon::today()->endOfDay();

        $range = trim((string) $request->input('range', ''));
        if ($range !== '' && str_contains($range, ' - ')) {
            [$rFrom, $rTo] = array_map('trim', explode(' - ', $range, 2));
            $pFrom = ReportController::parseFlexibleDate($rFrom);
            $pTo = ReportController::parseFlexibleDate($rTo);
            if ($pFrom && $pTo) {
                $from = $pFrom->startOfDay();
                $to = $pTo->endOfDay();
            }
        }

        $query = DB::table('ticket_feedback')
            ->leftJoin('admins', 'admins.id', '=', 'ticket_feedback.admin_id')
            ->leftJoin('tickets', 'tickets.id', '=', 'ticket_feedback.ticket_id')
            ->whereBetween('ticket_feedback.created_at', [$from->toDateTimeString(), $to->toDateTimeString()]);

        if ($staffId > 0) {
            $query->where('ticket_feedback.admin_id', $staffId);
        }

        $rows = $query
            ->selectRaw("COALESCE(tickets.tid, CAST(ticket_feedback.ticket_id AS CHAR)) as tid, COALESCE(CONCAT_WS(' ', admins.first_name, admins.last_name), 'N/A') as staff_name, COALESCE(tickets.title, '') as subject, ticket_feedback.created_at, ticket_feedback.rating, COALESCE(ticket_feedback.comments, '') as comments")
            ->orderBy('ticket_feedback.created_at')
            ->get();

        return [
            'columns' => ['Ticket ID', 'Staff Name', 'Subject', 'Feedback Left', 'Rating', 'Comments'],
            'rows' => $rows->toArray(),
            'empty_message' => 'No Data Found For This Report',
            'filter_box' => [
                'staff_options' => $staffOptions,
                'staffid' => $staffId,
                'range' => $from->format('d/m/Y').' - '.$to->format('d/m/Y'),
            ],
        ];
    }

    public function hasDateFilter(): bool
    {
        return false;
    }
}
