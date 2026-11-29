<?php

namespace Modules\Reports;

use App\Reports\AbstractReport;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DailyPerformanceReport extends AbstractReport
{
    public function getTitle(): string { return 'Daily Performance'; }
    public function getDescription(): string { return 'This report shows a daily activity summary for a given month.'; }
    public function getCategory(): string { return 'Financial'; }

    public function generate(Request $request): array
    {
        $year = $this->getYear($request);
        $month = $this->getMonth($request);
        $start = sprintf("%04d-%02d-01", $year, $month);
        $end = date("Y-m-t", strtotime($start));

        $orders = DB::table("orders")->selectRaw("DAY(date) as day, COUNT(*) as cnt")->where("status", "active")->whereBetween("date", [$start, $end])->groupByRaw("DAY(date)")->pluck("cnt", "day");
        $invoicesNew = DB::table("invoices")->selectRaw("DAY(date) as day, COUNT(*) as cnt")->whereBetween("date", [$start, $end])->groupByRaw("DAY(date)")->pluck("cnt", "day");
        $invoicesPaid = DB::table("invoices")->selectRaw("DAY(date_paid) as day, COUNT(*) as cnt")->where("status", "paid")->whereBetween("date_paid", [$start, $end." 23:59:59"])->groupByRaw("DAY(date_paid)")->pluck("cnt", "day");
        $tickets = DB::table("tickets")->selectRaw("DAY(created_at) as day, COUNT(*) as cnt")->whereBetween("created_at", [$start, $end." 23:59:59"])->groupByRaw("DAY(created_at)")->pluck("cnt", "day");
        $replies = DB::table("ticket_replies")->selectRaw("DAY(created_at) as day, COUNT(*) as cnt")->whereBetween("created_at", [$start, $end." 23:59:59"])->groupByRaw("DAY(created_at)")->pluck("cnt", "day");
        $cancellations = DB::table("cancellation_requests")->selectRaw("DAY(created_at) as day, COUNT(*) as cnt")->whereBetween("created_at", [$start, $end." 23:59:59"])->groupByRaw("DAY(created_at)")->pluck("cnt", "day");

        $rows = [];
        $xLabels = [];
        for ($d = 1; $d <= (int) date("d", strtotime($end)); $d++) {
            $date = Carbon::create($year, $month, $d);
            $xLabels[] = $date->format('d/m/Y');
            $rows[] = (object) [
                "date" => $date->format('l d/m/Y'),
                "orders" => (int) ($orders[$d] ?? 0),
                "new_invoices" => (int) ($invoicesNew[$d] ?? 0),
                "paid_invoices" => (int) ($invoicesPaid[$d] ?? 0),
                "tickets" => (int) ($tickets[$d] ?? 0),
                "ticket_replies" => (int) ($replies[$d] ?? 0),
                "cancellations" => (int) ($cancellations[$d] ?? 0),
            ];
        }

        return [
            "columns" => ["Date", "Completed Orders", "New Invoices", "Paid Invoices", "Opened Tickets", "Ticket Replies", "Cancellation Requests"],
            "rows" => $rows,
            "x_labels" => $xLabels,
            "series" => [
                ["key" => "orders", "label" => "Completed Orders", "color" => "#4a90e2"],
                ["key" => "new_invoices", "label" => "New Invoices", "color" => "#f26522"],
                ["key" => "paid_invoices", "label" => "Paid Invoices", "color" => "#f0ad4e"],
                ["key" => "tickets", "label" => "Opened Tickets", "color" => "#5cb85c"],
                ["key" => "ticket_replies", "label" => "Ticket Replies", "color" => "#a05fd0"],
                ["key" => "cancellations", "label" => "Cancellation Requests", "color" => "#29b6c4"],
            ],
        ];
    }

    public function hasDateFilter(): bool { return false; }
    public function periodFilter(): ?string { return 'month'; }
}
