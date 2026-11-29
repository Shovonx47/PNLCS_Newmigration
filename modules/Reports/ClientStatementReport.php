<?php

namespace Modules\Reports;

use App\Http\Controllers\Admin\ReportController;
use App\Models\Client;
use App\Reports\AbstractReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ClientStatementReport extends AbstractReport
{
    public function getTitle(): string
    {
        return 'Client Statement';
    }

    public function getDescription(): string
    {
        return 'This report provides a statement of account for individual client accounts.';
    }

    public function getCategory(): string
    {
        return 'Financial';
    }

    public function generate(Request $request): array
    {
        $clients = Client::orderBy('first_name')->limit(300)->get(['id', 'first_name', 'last_name', 'email']);
        $clientOptions = [];
        foreach ($clients as $c) {
            $clientOptions[$c->id] = trim($c->first_name.' '.$c->last_name) ?: ($c->email ?: "Client #{$c->id}");
        }

        $clientId = (int) $request->input('client_id', 0);
        $range = trim((string) $request->input('range', ''));

        $rows = [];
        $balance = 0.0;

        if ($clientId > 0) {
            $entries = [];

            $invoices = DB::table('invoices')
                ->where('client_id', $clientId)
                ->whereIn('status', ['unpaid', 'paid', 'collections'])
                ->orderBy('date')
                ->get(['id', 'invoice_num', 'date', 'total', 'credit']);

            foreach ($invoices as $inv) {
                $entries[] = [
                    'sort' => (string) $inv->date.'_0_'.$inv->id,
                    'type' => 'Invoice',
                    'date' => (string) $inv->date,
                    'description' => '#'.($inv->invoice_num ?: $inv->id),
                    'credits' => 0.0,
                    'debits' => (float) $inv->total + (float) $inv->credit,
                ];
            }

            $txs = DB::table('transactions')
                ->where('client_id', $clientId)
                ->orderBy('date')
                ->get(['id', 'date', 'description', 'amount_in', 'amount_out']);

            foreach ($txs as $tx) {
                $entries[] = [
                    'sort' => substr((string) $tx->date, 0, 10).'_1_'.$tx->id,
                    'type' => 'Transaction',
                    'date' => substr((string) $tx->date, 0, 10),
                    'description' => (string) ($tx->description ?: 'Payment'),
                    'credits' => (float) $tx->amount_in,
                    'debits' => (float) $tx->amount_out,
                ];
            }

            usort($entries, fn ($a, $b) => strcmp($a['sort'], $b['sort']));

            $fromDate = null;
            $toDate = null;
            if ($range !== '' && str_contains($range, ' - ')) {
                [$rFrom, $rTo] = array_map('trim', explode(' - ', $range, 2));
                $fromDate = ReportController::parseFlexibleDate($rFrom)?->toDateString();
                $toDate = ReportController::parseFlexibleDate($rTo)?->toDateString();
            }

            foreach ($entries as $entry) {
                if ($fromDate && $entry['date'] < $fromDate) {
                    continue;
                }
                if ($toDate && $entry['date'] > $toDate) {
                    continue;
                }
                $balance += ($entry['credits'] - $entry['debits']);
                $rows[] = (object) [
                    'type' => $entry['type'],
                    'date' => $entry['date'],
                    'description' => $entry['description'],
                    'credits' => round($entry['credits'], 2),
                    'debits' => round($entry['debits'], 2),
                    'balance' => round($balance, 2),
                ];
            }
        }

        return [
            'display_title' => 'Client Account Register Balance',
            'columns' => ['Type', 'Date', 'Description', 'Credits', 'Debits', 'Balance'],
            'rows' => $rows,
            'money_columns' => [3, 4, 5],
            'empty_message' => 'No Data Found For This Report',
            'filter_box' => [
                'client_options' => $clientOptions,
                'client_id' => $clientId,
                'range' => $range,
            ],
        ];
    }

    public function hasDateFilter(): bool
    {
        return false;
    }
}
