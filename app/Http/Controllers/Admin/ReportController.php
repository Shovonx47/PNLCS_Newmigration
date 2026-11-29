<?php

namespace App\Http\Controllers\Admin;

use App\Contracts\ReportModuleInterface;
use App\Http\Controllers\Controller;
use App\Models\Currency;
use App\Models\Invoice;
use App\Services\InvoicePdfService;
use App\Services\ReportManager;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(protected ReportManager $manager) {}

    /**
     * The reports screen opens on a report, the way WHMCS does: the list on
     * the left picks one, and ?report= names it. Consecutive report pages used
     * to be a grid of cards, which is a directory, not a report.
     */
    public function index(Request $request)
    {
        $report = $this->manager->find((string) $request->input('report', 'daily-performance'))
            ?? $this->manager->find('daily-performance');

        if (! $report) {
            abort(404);
        }

        return $this->renderReport($report, $request);
    }

    public function show(string $slug, Request $request)
    {
        $report = $this->manager->find($slug);

        if (! $report) {
            return back()->with('error', __('admin.messages.report_not_found'));
        }

        return $this->renderReport($report, $request);
    }

    protected function renderReport(ReportModuleInterface $report, Request $request)
    {
        try {
            $data = $report->generate($request);
        } catch (\Throwable $e) {
            $data = ['columns' => ['Error'], 'rows' => [(object) ['error' => $e->getMessage()]]];
        }

        $year = (int) $request->input('year', now()->year);
        $month = (int) $request->input('month', now()->month);
        $periodFilter = method_exists($report, 'periodFilter') ? $report->periodFilter() : null;
        $periodInTitle = method_exists($report, 'periodInTitle') ? $report->periodInTitle() : true;

        // A report that reads a month or a year says which one in its title,
        // and offers the period before it at the foot of the page.
        $periodLabel = match ($periodFilter) {
            'month' => Carbon::create($year, $month, 1)->format('F Y'),
            'year' => (string) $year,
            default => null,
        };

        $previous = null;
        if ($periodFilter === 'month') {
            $previousMonth = Carbon::create($year, $month, 1)->subMonth();
            $previous = [
                'label' => $previousMonth->format('F Y'),
                'query' => array_filter([
                    'year' => $previousMonth->year,
                    'month' => $previousMonth->month,
                    'currency_id' => $request->input('currency_id'),
                ]),
            ];
        } elseif ($periodFilter === 'year') {
            $previous = [
                'label' => (string) ($year - 1),
                'query' => array_filter([
                    'year' => $year - 1,
                    'show' => $request->input('show'),
                    'currency_id' => $request->input('currency_id'),
                ]),
            ];
        }

        $currencies = $report->hasCurrencyFilter()
            ? Currency::orderByDesc('is_default')->orderBy('code')->get()
            : collect();
        $selectedCurrencyId = (int) ($request->input('currency_id')
            ?: ($currencies->firstWhere('is_default', true)?->id ?? $currencies->first()?->id ?? 0));

        return view('admin.reports.show', [
            'report' => $report,
            'title' => $report->getTitle(),
            'displayTitle' => $data['display_title'] ?? null,
            'description' => $report->getDescription(),
            'columns' => $data['columns'] ?? [],
            'rows' => $data['rows'] ?? [],
            'totals' => $data['totals'] ?? null,
            'series' => $data['series'] ?? [],
            'xLabels' => $data['x_labels'] ?? [],
            'chartType' => $data['chart_type'] ?? 'line',
            'chartTitle' => $data['chart_title'] ?? null,
            'chartYMin' => $data['chart_y_min'] ?? null,
            'chartYMax' => $data['chart_y_max'] ?? null,
            'chartYTicks' => $data['chart_y_ticks'] ?? null,
            'chartXTitle' => $data['chart_x_title'] ?? null,
            'chartYTitle' => $data['chart_y_title'] ?? null,
            'chartLegendPos' => $data['chart_legend_pos'] ?? 'right',
            'chartRows' => $data['chart_rows'] ?? null,
            'chartShowAlways' => (bool) ($data['chart_show_always'] ?? false),
            'subtitleLinks' => $data['subtitle_links'] ?? [],
            'filterBox' => $data['filter_box'] ?? null,
            'batchExportForm' => $data['batch_export_form'] ?? null,
            'footerSummary' => $data['footer_summary'] ?? null,
            'moneyColumns' => $data['money_columns'] ?? [],
            'currencyCode' => $data['currency_code'] ?? null,
            'emptyMessage' => $data['empty_message'] ?? null,
            'hideTableWhenEmpty' => (bool) ($data['hide_table_when_empty'] ?? false),
            'hideTools' => (bool) ($data['hide_tools'] ?? false),
            'hasDateFilter' => $report->hasDateFilter(),
            'hasCurrencyFilter' => $report->hasCurrencyFilter(),
            'currencies' => $currencies,
            'selectedCurrencyId' => $selectedCurrencyId,
            'periodFilter' => $periodFilter,
            'periodInTitle' => $periodInTitle,
            'periodLabel' => $periodLabel,
            'previous' => $previous,
            'canExport' => $report->canExport(),
            'from' => $request->input('from', now()->startOfMonth()->toDateString()),
            'to' => $request->input('to', now()->toDateString()),
            'year' => $year,
            'month' => $month,
        ]);
    }

    public function export(string $slug, Request $request): StreamedResponse
    {
        $report = $this->manager->find($slug);

        if (! $report || ! $report->canExport()) {
            abort(404);
        }

        $data = $report->generate($request);
        $columns = $data['columns'] ?? [];
        $rows = $data['rows'] ?? [];

        return response()->streamDownload(function () use ($columns, $rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, array_map(fn ($c) => csv_cell(report_text($c)), $columns));
            foreach ($rows as $row) {
                $rowArray = is_object($row) ? (array) $row : $row;
                fputcsv($handle, array_map('csv_cell', array_values($rowArray)));
            }
            fclose($handle);
        }, $slug.'-'.date('Y-m-d').'.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    public function downloadPdfBatch(Request $request, InvoicePdfService $pdfService)
    {
        $clientId = (int) $request->input('client_id', 0);
        $filterBy = (string) $request->input('filterby', 'Date Created');
        $range = trim((string) $request->input('range', ''));
        $paymentMethods = array_filter((array) $request->input('paymentmethods', []));
        $statuses = array_filter(array_map(
            fn ($s) => strtolower(trim((string) $s)),
            (array) $request->input('statuses', [])
        ));
        $sortOrder = (string) $request->input('sortorder', 'Invoice ID');

        $dateColumn = match ($filterBy) {
            'Due Date' => 'invoices.due_date',
            'Date Paid' => 'invoices.date_paid',
            default => 'invoices.date',
        };

        $query = Invoice::with(['client', 'items']);

        if ($clientId > 0) {
            $query->where('invoices.client_id', $clientId);
        }

        if ($range !== '' && str_contains($range, ' - ')) {
            [$rawFrom, $rawTo] = array_map('trim', explode(' - ', $range, 2));
            $from = self::parseFlexibleDate($rawFrom);
            $to = self::parseFlexibleDate($rawTo);
            if ($from) {
                $query->whereDate($dateColumn, '>=', $from->toDateString());
            }
            if ($to) {
                $query->whereDate($dateColumn, '<=', $to->toDateString());
            }
        }

        if ($paymentMethods !== []) {
            $query->whereIn('invoices.payment_method', $paymentMethods);
        }

        if ($statuses !== []) {
            $query->whereIn('invoices.status', $statuses);
        }

        match ($sortOrder) {
            'Invoice Number' => $query->orderBy('invoices.invoice_num')->orderBy('invoices.id'),
            'Date Paid' => $query->orderBy('invoices.date_paid')->orderBy('invoices.id'),
            'Due Date' => $query->orderBy('invoices.due_date')->orderBy('invoices.id'),
            'Client ID' => $query->orderBy('invoices.client_id')->orderBy('invoices.id'),
            'Client Name' => $query->leftJoin('clients', 'clients.id', '=', 'invoices.client_id')
                ->select('invoices.*')
                ->orderBy('clients.first_name')
                ->orderBy('clients.last_name')
                ->orderBy('invoices.id'),
            default => $query->orderBy('invoices.id'),
        };

        $invoices = $query->limit(200)->get();

        if ($invoices->isEmpty()) {
            return redirect()
                ->route('admin.reports.show', 'pdf-batch')
                ->withInput()
                ->with('no_results', true);
        }

        $styles = '';
        $bodies = [];
        $count = $invoices->count();
        foreach ($invoices->values() as $idx => $invoice) {
            $html = $pdfService->renderHtml($invoice);
            if ($styles === '' && preg_match('/<style\b[^>]*>(.*?)<\/style>/is', $html, $sm)) {
                $styles = $sm[1];
            }
            $inner = preg_match('/<body\b[^>]*>(.*?)<\/body>/is', $html, $bm) ? $bm[1] : $html;
            $break = $idx < ($count - 1) ? ' style="page-break-after:always;"' : '';
            $bodies[] = "<div{$break}>{$inner}</div>";
        }

        $combined = '<!DOCTYPE html><html><head><meta charset="utf-8"><style>'
            .$styles
            .'</style></head><body>'
            .implode('', $bodies)
            .'</body></html>';

        return Pdf::loadHTML($combined)->download('batch-invoices-'.date('Y-m-d').'.pdf');
    }

    public static function parseFlexibleDate(string $value): ?Carbon
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }
        foreach (['d/m/Y', 'Y-m-d', 'd-m-Y', 'm/d/Y'] as $fmt) {
            try {
                return Carbon::createFromFormat($fmt, $value)->startOfDay();
            } catch (\Throwable) {
            }
        }
        try {
            return Carbon::parse($value)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }
}
