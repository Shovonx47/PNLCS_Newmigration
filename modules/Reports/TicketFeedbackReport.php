<?php

namespace Modules\Reports;

use App\Http\Controllers\Admin\ReportController;
use App\Reports\AbstractReport;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TicketFeedbackReport extends AbstractReport
{
    public function getTitle(): string
    {
        return 'Ticket Feedback Scores';
    }

    public function getDescription(): string
    {
        return 'This report provides a summary of scores received on a per staff member basis for a given date range';
    }

    public function getCategory(): string
    {
        return 'Support';
    }

    public function generate(Request $request): array
    {
        $defaultFrom = Carbon::today()->subDays(6)->startOfDay();
        $defaultTo = Carbon::today()->endOfDay();

        $range = trim((string) $request->input('range', ''));
        $from = $defaultFrom;
        $to = $defaultTo;

        if ($range !== '' && str_contains($range, ' - ')) {
            [$rawFrom, $rawTo] = array_map('trim', explode(' - ', $range, 2));
            $parsedFrom = ReportController::parseFlexibleDate($rawFrom);
            $parsedTo = ReportController::parseFlexibleDate($rawTo);
            if ($parsedFrom && $parsedTo) {
                $from = $parsedFrom->startOfDay();
                $to = $parsedTo->endOfDay();
            }
        } elseif ($request->filled('from') && $request->filled('to')) {
            $parsedFrom = ReportController::parseFlexibleDate((string) $request->input('from'));
            $parsedTo = ReportController::parseFlexibleDate((string) $request->input('to'));
            if ($parsedFrom && $parsedTo) {
                $from = $parsedFrom->startOfDay();
                $to = $parsedTo->endOfDay();
            }
        }

        $rangeDisplay = $from->format('d/m/Y').' - '.$to->format('d/m/Y');

        $records = DB::table('ticket_feedback')
            ->join('admins', 'admins.id', '=', 'ticket_feedback.admin_id')
            ->where('ticket_feedback.admin_id', '>', 0)
            ->whereBetween('ticket_feedback.created_at', [$from->toDateTimeString(), $to->toDateTimeString()])
            ->selectRaw("CONCAT_WS(' ', admins.first_name, admins.last_name) as admin_name, ticket_feedback.admin_id, ticket_feedback.rating, COUNT(ticket_feedback.rating) as counts")
            ->groupBy('ticket_feedback.rating', 'ticket_feedback.admin_id', 'admins.first_name', 'admins.last_name')
            ->get();

        $adminNames = [];
        $ratingStats = [];
        foreach ($records as $rec) {
            $aid = (int) $rec->admin_id;
            $adminNames[$aid] = trim((string) $rec->admin_name) ?: "Admin #{$aid}";
            $ratingStats[$aid][(int) $rec->rating] = (int) $rec->counts;
        }

        $rows = [];
        $chartRows = [];
        $xLabels = [];

        foreach ($adminNames as $adminId => $adminName) {
            $rowData = ['staff_name' => $adminName];
            $rowCount = 0;
            $rowTotal = 0;

            for ($r = 1; $r <= 10; $r++) {
                $cnt = (int) ($ratingStats[$adminId][$r] ?? 0);
                $rowData["r{$r}"] = $cnt;
                $rowCount += $cnt;
                $rowTotal += ($cnt * $r);
            }

            $avg = $rowCount > 0 ? round($rowTotal / $rowCount, 2) : 0.0;
            $rowData['total_ratings'] = $rowCount;
            $rowData['average_rating'] = $avg;

            $rows[] = (object) $rowData;
            $xLabels[] = $adminName;
            $chartRows[] = ['avg_rating' => $avg];
        }

        return [
            'columns' => ['Staff Name', '1', '2', '3', '4', '5', '6', '7', '8', '9', '10', 'Total Ratings', 'Average Rating'],
            'rows' => $rows,
            'empty_message' => 'No Data Found For This Report',
            'filter_box' => [
                'range' => $rangeDisplay,
            ],
            'chart_type' => 'column',
            'chart_show_always' => true,
            'chart_legend_pos' => 'none',
            'chart_y_min' => 0,
            'chart_y_max' => 10,
            'chart_y_ticks' => 10,
            'chart_y_title' => 'Average Rating',
            'chart_x_title' => 'Staff Name',
            'x_labels' => $xLabels,
            'chart_rows' => $chartRows,
            'series' => [
                ['key' => 'avg_rating', 'label' => 'Average Rating', 'color' => '#F9D88C'],
            ],
        ];
    }

    public function hasDateFilter(): bool
    {
        return false;
    }
}
