<?php

namespace Modules\Reports;

use App\Models\Client;
use App\Models\GatewaySettings;
use App\Reports\AbstractReport;
use App\Services\Module\ModuleRegistry;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PdfBatchReport extends AbstractReport
{
    public function getTitle(): string
    {
        return 'Pdf Batch';
    }

    public function getDescription(): string
    {
        return 'This tool can be used to generate and download a batch export of invoices in PDF format (one per page). Typical uses for this include producing hard paper copies for mailing to clients or record keeping.';
    }

    public function getCategory(): string
    {
        return 'Financial';
    }

    public function generate(Request $request): array
    {
        $clients = Client::orderBy('first_name')
            ->orderBy('last_name')
            ->limit(300)
            ->get(['id', 'first_name', 'last_name', 'company_name', 'email'])
            ->map(function (Client $c) {
                $name = trim($c->first_name.' '.$c->last_name);
                $label = $c->company_name ? "{$name} ({$c->company_name})" : $name;

                return [
                    'id' => $c->id,
                    'label' => $label ?: ($c->email ?: "Client #{$c->id}"),
                ];
            })->all();

        $gateways = [];
        try {
            $usable = app(ModuleRegistry::class)->usableGateways();
            foreach ($usable as $gw) {
                $code = is_object($gw) && method_exists($gw, 'getName') ? $gw->getName() : ($gw['name'] ?? null);
                $label = is_object($gw) && method_exists($gw, 'getDisplayName') ? $gw->getDisplayName() : ($gw['display_name'] ?? $code);
                if ($code) {
                    $gateways[(string) $code] = (string) $label;
                }
            }
        } catch (\Throwable) {
        }

        if ($gateways === []) {
            $rows = GatewaySettings::where('setting', 'display_name')->pluck('value', 'gateway');
            foreach ($rows as $code => $label) {
                $gateways[(string) $code] = trim((string) $label) ?: payment_method_label((string) $code);
            }
        }

        $today = Carbon::today();
        $range = $today->copy()->subDays(29)->format('d/m/Y').' - '.$today->format('d/m/Y');

        return [
            'display_title' => 'Batch PDF Invoice Export',
            'columns' => [],
            'rows' => [],
            'hide_table_when_empty' => true,
            'hide_tools' => true,
            'batch_export_form' => [
                'clients' => $clients,
                'client_id' => (int) $request->input('client_id', 0),
                'gateways' => $gateways,
                'range' => $range,
            ],
        ];
    }

    public function hasDateFilter(): bool
    {
        return false;
    }

    public function canExport(): bool
    {
        return false;
    }
}
