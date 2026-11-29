@extends('admin.layouts.app')
@section('title', __('admin.invoice_editor.heading', ['num' => $invoice->invoice_num]))
@section('content')
@php
    $isDraft = strtolower((string) $invoice->status) === \App\Enums\InvoiceStatus::Draft->value;
    $currency = $client?->currency;
    $money = function ($amount) use ($currency) {
        $amount = (float) $amount;
        $formatted = fmod($amount, 1.0) === 0.0 ? number_format($amount, 0) : number_format($amount, 2);
        $suffix = trim((string) ($currency?->suffix ?? ''));
        return $suffix !== '' ? $formatted . $suffix : number_format($amount, 2);
    };
    $clientInvoiceUrl = \Illuminate\Support\Facades\Route::has('client.invoices.show')
        ? route('client.invoices.show', $invoice)
        : route('admin.invoices.view', $invoice);
    $totalDue = (float) $invoice->total - (float) $invoice->credit;
    $statusLabel = ucfirst(str_replace('_', ' ', (string) $invoice->status));
    $lastTransaction = $transactions->first();
@endphp

<style>
    .inv-top { display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap; margin-bottom:12px; }
    .inv-top h1 { margin:0; font-size:24px; font-weight:400; color:#333; }
    .inv-top-actions { display:flex; align-items:center; gap:6px; flex-wrap:wrap; }
    .inv-draft-notice { background:#d9edf7; border:1px solid #bce8f1; color:#31708f; border-radius:3px; padding:14px 16px; margin-bottom:14px; font-size:13px; display:flex; gap:10px; align-items:flex-start; }
    .inv-draft-notice i { font-size:18px; margin-top:1px; }
    .inv-tabbar { display:flex; align-items:flex-end; justify-content:space-between; gap:10px; flex-wrap:wrap; }
    .inv-tabs { display:flex; gap:3px; flex-wrap:wrap; }
    .inv-tabs button { border:1px solid #ddd; border-bottom:0; background:#f3f3f3; color:#333; font-size:12.5px; padding:6px 14px; border-radius:3px 3px 0 0; cursor:pointer; }
    .inv-tabs button.active { background:#fff; font-weight:600; border-color:#ccc; position:relative; top:1px; }
    .inv-tabactions { display:flex; gap:6px; align-items:center; padding-bottom:2px; }
    .inv-btn-orange { background:#f0ad4e; border-color:#eea236; color:#fff; }
    .inv-btn-orange:hover { background:#ec971f; color:#fff; }
    .inv-btn-green { background:#5cb85c; border-color:#4cae4c; color:#fff; }
    .inv-btn-green:hover { background:#449d44; color:#fff; }
    .inv-panel { border:1px solid #ccc; background:#fff; padding:14px; border-radius:0 3px 3px 3px; }
    .inv-summary { display:flex; gap:20px; flex-wrap:wrap; justify-content:space-between; margin-bottom:18px; }
    .inv-info { border-collapse:collapse; width:52%; min-width:320px; }
    .inv-info td { padding:6px 10px; font-size:13px; }
    .inv-info td.lbl { text-align:right; color:#333; font-weight:400; white-space:nowrap; width:45%; }
    .inv-info td.val { border-bottom:1px solid #e5e5e5; border-right:1px solid #e5e5e5; }
    .inv-info .inv-balance { color:#5cb85c; font-weight:600; }
    .inv-payment { flex:1 1 340px; min-width:300px; text-align:center; }
    .inv-status { font-size:20px; font-weight:700; letter-spacing:1px; color:#444; text-transform:uppercase; }
    .inv-pm { font-size:13px; color:#333; margin:6px 0 12px; }
    .inv-pm-actions { display:flex; gap:6px; justify-content:center; align-items:center; flex-wrap:wrap; margin-bottom:8px; }
    .inv-btnrow { display:flex; gap:6px; justify-content:center; flex-wrap:wrap; margin-bottom:8px; }
    .inv-sec { font-size:17px; font-weight:400; color:#333; margin:18px 0 10px; }
    .inv-items { width:100%; border-collapse:collapse; }
    .inv-items thead th { background:#2b5c8f; color:#fff; font-size:12.5px; padding:6px 8px; text-align:center; font-weight:700; }
    .inv-items thead th.desc { text-align:left; }
    .inv-items tbody td { border-bottom:1px solid #e8e8e8; padding:4px 6px; vertical-align:middle; }
    .inv-items tbody tr:hover td { background:#f7f9fc; }
    .inv-items textarea { width:100%; min-height:48px; border:1px solid #ccc; border-radius:2px; padding:4px 6px; font-size:13px; resize:vertical; }
    .inv-items input[type="number"] { width:100%; border:1px solid #ccc; border-radius:2px; padding:4px 6px; font-size:13px; text-align:left; }
    .inv-del { background:none; border:0; color:#d9534f; font-size:17px; cursor:pointer; line-height:1; }
    .inv-items-foot { display:flex; justify-content:space-between; align-items:flex-start; gap:10px; margin-top:8px; flex-wrap:wrap; }
    .inv-with select { width:170px; }
    .inv-additem { text-align:right; }
    .inv-additem button { background:#fff; border:1px solid #ccc; border-radius:3px; padding:5px 12px; font-size:13px; cursor:pointer; }
    .inv-totals { display:flex; justify-content:flex-end; margin-top:8px; }
    .inv-totals table { border-collapse:collapse; min-width:340px; }
    .inv-totals td { padding:5px 10px; font-size:13px; }
    .inv-totals td.lbl { text-align:right; color:#333; }
    .inv-totals td.amt { text-align:left; width:110px; }
    .inv-totals tr.due td { background:#2b5c8f; color:#fff; font-weight:700; padding:7px 10px; }
    .inv-save { text-align:center; margin:16px 0 6px; }
    .inv-table { width:100%; border-collapse:collapse; }
    .inv-table thead th { background:#2b5c8f; color:#fff; font-size:12.5px; padding:6px 8px; text-align:center; font-weight:700; }
    .inv-table tbody td { padding:6px 8px; font-size:13px; border-bottom:1px solid #e8e8e8; }
    .inv-table tbody td.empty { text-align:left; color:#333; }
    .inv-pane-note { font-size:12.5px; color:#666; margin:0 0 10px; }
    .inv-form { max-width:640px; }
    .inv-form td { padding:6px 8px; font-size:13px; }
    .inv-form td.lbl { text-align:right; width:34%; color:#333; }
    .inv-form input.form-control, .inv-form select.form-control { max-width:320px; }
    @media (max-width: 767px) {
        .inv-summary { flex-direction:column; }
        .inv-info { width:100%; min-width:0; }
        .inv-info td.lbl { width:auto; }
        .inv-totals table { min-width:0; width:100%; }
    }
</style>

<div class="inv-top">
    <h1>{{ __('admin.invoice_editor.heading', ['num' => $invoice->invoice_num]) }}</h1>
    <div class="inv-top-actions">
        <a class="btn btn-default btn-sm" href="{{ route('admin.invoices.view', $invoice) }}" target="_blank"><i class="fas fa-eye" aria-hidden="true"></i> {{ __('admin.invoice_editor.view_invoice') }}</a>
        <a class="btn btn-default btn-sm" href="{{ $clientInvoiceUrl }}" target="_blank"><i class="fas fa-user" aria-hidden="true"></i> {{ __('admin.invoice_editor.view_as_client') }}</a>
        <button type="button" class="btn btn-default btn-sm" onclick="window.print()"><i class="fas fa-print" aria-hidden="true"></i> {{ __('admin.invoice_editor.print') }}</button>
        <a class="btn btn-default btn-sm" href="{{ route('admin.invoices.pdf', $invoice) }}"><i class="fas fa-download" aria-hidden="true"></i> {{ __('admin.invoice_editor.download') }}</a>
    </div>
</div>

@if($isDraft)
<div class="inv-draft-notice">
    <i class="fas fa-info-circle" aria-hidden="true"></i>
    <span>{{ __('admin.invoice_editor.draft_notice') }}</span>
</div>
@endif

@if(session('success'))
<div class="alert alert-success" style="font-size:13px;">{{ session('success') }}</div>
@endif
@if(session('error'))
<div class="alert alert-danger" style="font-size:13px;">{{ session('error') }}</div>
@endif
@if($errors->any())
<div class="alert alert-danger" style="font-size:13px;">{{ $errors->first() }}</div>
@endif

<div class="inv-tabbar">
    <div class="inv-tabs">
        <button type="button" data-inv-tab="summary" class="active">{{ __('admin.invoice_editor.tab_summary') }}</button>
        <button type="button" data-inv-tab="payment">{{ __('admin.invoice_editor.tab_add_payment') }}</button>
        <button type="button" data-inv-tab="options">{{ __('admin.invoice_editor.tab_options') }}</button>
        <button type="button" data-inv-tab="credit">{{ __('admin.invoice_editor.tab_credit') }}</button>
        <button type="button" data-inv-tab="refund">{{ __('admin.invoice_editor.tab_refund') }}</button>
        <button type="button" data-inv-tab="notes">{{ __('admin.invoice_editor.tab_notes') }}</button>
    </div>
    @if($isDraft)
    <div class="inv-tabactions">
        <form method="POST" action="{{ route('admin.invoices.publish', $invoice) }}" style="display:inline;margin:0;">
            @csrf
            <button type="submit" class="btn btn-primary btn-sm">{{ __('admin.invoice_editor.publish') }}</button>
        </form>
        <form method="POST" action="{{ route('admin.invoices.publish', $invoice) }}" style="display:inline;margin:0;">
            @csrf
            <input type="hidden" name="send_email" value="1">
            <button type="submit" class="btn inv-btn-orange btn-sm">{{ __('admin.invoice_editor.publish_send') }}</button>
        </form>
    </div>
    @endif
</div>

<div class="inv-panel">

    <div class="inv-pane" data-inv-pane="summary">
        <div class="inv-summary">
            <table class="inv-info">
                <tr>
                    <td class="lbl">{{ __('admin.invoice_editor.client_name') }}</td>
                    <td class="val">
                        {{ $client?->display_name ?? '-' }} (
                        <a href="{{ $client ? route('admin.clients.show', ['client' => $client, 'tab' => 'invoices']) : '#' }}">{{ __('admin.invoice_editor.view_invoices') }}</a>
                        )
                    </td>
                </tr>
                <tr>
                    <td class="lbl">{{ __('admin.invoice_editor.invoice_date') }}</td>
                    <td class="val">{{ $invoice->date?->format(date_fmt()) ?? '-' }}</td>
                </tr>
                <tr>
                    <td class="lbl">{{ __('admin.invoice_editor.due_date') }}</td>
                    <td class="val">{{ $invoice->due_date?->format(date_fmt()) ?? '-' }}</td>
                </tr>
                <tr>
                    <td class="lbl">{{ __('admin.invoice_editor.invoice_amount') }}</td>
                    <td class="val">{{ $money($invoice->total) }}</td>
                </tr>
                <tr>
                    <td class="lbl">{{ __('admin.invoice_editor.balance') }}</td>
                    <td class="val inv-balance">{{ $money($totalDue) }}</td>
                </tr>
            </table>

            <div class="inv-payment">
                <div class="inv-status">{{ $statusLabel }}</div>
                <div class="inv-pm">
                    {{ __('admin.invoice_editor.payment_method') }}:
                    {{ $lastTransaction?->gateway ? payment_method_label($lastTransaction->gateway) : __('admin.invoice_editor.no_transactions_applied') }}
                </div>
                <div class="inv-pm-actions">
                    <form method="POST" action="{{ route('admin.invoices.send', $invoice) }}" style="display:inline-flex;gap:6px;margin:0;">
                        @csrf
                        <select name="template" class="form-control input-200" style="width:200px;">
                            <option value="created">{{ __('admin.invoice_editor.template_created') }}</option>
                            <option value="reminder">{{ __('admin.invoice_editor.template_reminder') }}</option>
                            <option value="paid">{{ __('admin.invoice_editor.template_paid') }}</option>
                        </select>
                        <button type="submit" class="btn btn-default btn-sm">{{ __('admin.invoice_editor.send_email') }}</button>
                    </form>
                </div>
                <div class="inv-btnrow">
                    <form method="POST" action="{{ route('admin.invoices.charge-now', $invoice) }}" style="display:inline;margin:0;">
                        @csrf
                        <button type="submit" class="btn inv-btn-green btn-sm">{{ __('admin.invoice_editor.attempt_capture') }}</button>
                    </form>
                    <form method="POST" action="{{ route('admin.invoices.cancel', $invoice) }}" style="display:inline;margin:0;">
                        @csrf
                        <button type="submit" class="btn btn-default btn-sm">{{ __('admin.invoice_editor.mark_cancelled') }}</button>
                    </form>
                    <form method="POST" action="{{ route('admin.invoices.mark-unpaid', $invoice) }}" style="display:inline;margin:0;">
                        @csrf
                        <button type="submit" class="btn btn-default btn-sm">{{ __('admin.invoice_editor.mark_unpaid') }}</button>
                    </form>
                </div>
                <div class="inv-btnrow">
                    <button type="button" class="btn inv-btn-green btn-sm" data-pay-url="{{ $clientInvoiceUrl }}" onclick="copyDirectPayLink(this)"><i class="fas fa-link" aria-hidden="true"></i> {{ __('admin.invoice_editor.copy_pay_link') }}</button>
                    <a class="btn btn-default btn-sm" href="{{ $clientInvoiceUrl }}" target="_blank">{{ __('admin.invoice_editor.open') }}</a>
                </div>
            </div>
        </div>

        <h3 class="inv-sec">{{ __('admin.invoice_editor.invoice_items') }}</h3>
        <form method="POST" action="{{ route('admin.invoices.items.save', $invoice) }}" id="invItemsForm">
            @csrf
            <table class="inv-items">
                <thead>
                    <tr>
                        <th style="width:30px;"></th>
                        <th class="desc">{{ __('common.table.description') }}</th>
                        <th style="width:130px;">{{ __('admin.invoice_editor.amount') }}</th>
                        <th style="width:70px;">{{ __('admin.invoice_editor.taxed') }}</th>
                        <th style="width:34px;"></th>
                    </tr>
                </thead>
                <tbody id="invItemsBody">
                @foreach($items as $index => $item)
                    <tr>
                        <td style="text-align:center;"><input type="checkbox" class="inv-pick" aria-label="{{ __('admin.invoice_editor.select_item') }}"></td>
                        <td><textarea name="items[{{ $index }}][description]" rows="2">{{ $item->description }}</textarea><input type="hidden" name="items[{{ $index }}][id]" value="{{ $item->id }}"></td>
                        <td><input type="number" step="0.01" min="0" name="items[{{ $index }}][amount]" value="{{ number_format((float) $item->amount, 2, '.', '') }}" class="inv-amount"></td>
                        <td style="text-align:center;"><input type="checkbox" name="items[{{ $index }}][taxed]" value="1" @checked($item->taxed)></td>
                        <td style="text-align:center;"><button type="button" class="inv-del" onclick="invRemoveRow(this)" aria-label="{{ __('common.actions.delete') }}">&times;</button></td>
                    </tr>
                @endforeach
                @if($items->isEmpty())
                    <tr>
                        <td style="text-align:center;"><input type="checkbox" class="inv-pick" aria-label="{{ __('admin.invoice_editor.select_item') }}"></td>
                        <td><textarea name="items[0][description]" rows="2"></textarea><input type="hidden" name="items[0][id]" value=""></td>
                        <td><input type="number" step="0.01" min="0" name="items[0][amount]" value="0.00" class="inv-amount"></td>
                        <td style="text-align:center;"><input type="checkbox" name="items[0][taxed]" value="1"></td>
                        <td style="text-align:center;"><button type="button" class="inv-del" onclick="invRemoveRow(this)" aria-label="{{ __('common.actions.delete') }}">&times;</button></td>
                    </tr>
                @endif
                </tbody>
            </table>

            <div class="inv-items-foot">
                <div class="inv-with">
                    <select class="form-control" id="invBulkSelect" onchange="invBulkAction(this)">
                        <option value="">- {{ __('admin.invoice_editor.with_selected') }} -</option>
                        <option value="delete">{{ __('admin.invoice_editor.delete_selected') }}</option>
                    </select>
                </div>
                <div class="inv-additem">
                    <button type="button" onclick="invAddRow()">{{ __('admin.invoice_editor.add_item') }}</button>
                </div>
            </div>

            <div class="inv-totals">
                <table>
                    <tr>
                        <td class="lbl">{{ __('admin.invoice_editor.sub_total') }}:</td>
                        <td class="amt" id="invSubTotal">{{ $money($invoice->subtotal) }}</td>
                    </tr>
                    <tr>
                        <td class="lbl">{{ __('admin.invoice_editor.credit') }}:</td>
                        <td class="amt" id="invCredit">{{ $money($invoice->credit) }}</td>
                    </tr>
                    <tr class="due">
                        <td class="lbl">{{ __('admin.invoice_editor.total_due') }}:</td>
                        <td class="amt" id="invTotalDue">{{ $money($totalDue) }}</td>
                    </tr>
                </table>
            </div>

            <div class="inv-save">
                <button type="submit" class="btn btn-primary">{{ __('admin.invoice_editor.save_changes') }}</button>
                <a href="{{ $client ? route('admin.clients.show', ['client' => $client, 'tab' => 'invoices']) : route('admin.invoices.index') }}" class="btn btn-default">{{ __('admin.invoice_editor.cancel_changes') }}</a>
            </div>
        </form>

        <h3 class="inv-sec">{{ __('admin.invoice_editor.transactions') }}</h3>
        <table class="inv-table">
            <thead>
                <tr>
                    <th>{{ __('common.table.date') }}</th>
                    <th>{{ __('admin.invoice_editor.payment_method') }}</th>
                    <th>{{ __('admin.invoice_editor.transaction_id') }}</th>
                    <th>{{ __('admin.invoice_editor.amount') }}</th>
                    <th>{{ __('admin.invoice_editor.transaction_fees') }}</th>
                </tr>
            </thead>
            <tbody>
            @forelse($transactions as $tx)
                <tr>
                    <td>{{ $tx->date?->format(date_fmt()) }}</td>
                    <td>{{ $tx->gateway ? payment_method_label($tx->gateway) : '-' }}</td>
                    <td>{{ $tx->transaction_id ?: '-' }}</td>
                    <td>{{ $money($tx->amount_in) }}</td>
                    <td>{{ $money($tx->fees) }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="empty">{{ __('admin.invoice_editor.no_records_found') }}</td></tr>
            @endforelse
            </tbody>
        </table>

        <h3 class="inv-sec">{{ __('admin.invoice_editor.transaction_history') }}</h3>
        <table class="inv-table">
            <thead>
                <tr>
                    <th>{{ __('common.table.date') }}</th>
                    <th>{{ __('admin.invoice_editor.payment_method') }}</th>
                    <th>{{ __('admin.invoice_editor.transaction_id') }}</th>
                    <th>{{ __('common.table.status') }}</th>
                    <th>{{ __('common.table.description') }}</th>
                </tr>
            </thead>
            <tbody>
            @forelse($history as $log)
                <tr>
                    <td>{{ $log->date?->timezone(display_tz())->format(date_fmt() . ' H:i') }}</td>
                    <td>-</td>
                    <td>-</td>
                    <td>{{ $log->user ?: 'System' }}</td>
                    <td>{{ $log->description }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="empty">{{ __('admin.invoice_editor.no_records_found') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="inv-pane" data-inv-pane="payment" style="display:none;">
        <h3 class="inv-sec" style="margin-top:0;">{{ __('admin.invoice_editor.tab_add_payment') }}</h3>
        <form method="POST" action="{{ route('admin.invoices.mark-paid', $invoice) }}">
            @csrf
            <table class="inv-form">
                <tr>
                    <td class="lbl">{{ __('admin.invoice_editor.payment_method') }}</td>
                    <td>
                        <select name="gateway" class="form-control">
                            @foreach($gateways as $gw)
                            <option value="{{ $gw }}" @selected($invoice->payment_method === $gw)>{{ payment_method_label((string) $gw) }}</option>
                            @endforeach
                        </select>
                    </td>
                </tr>
                <tr>
                    <td class="lbl">{{ __('admin.invoice_editor.transaction_id') }}</td>
                    <td><input type="text" name="transaction_id" class="form-control"></td>
                </tr>
                <tr>
                    <td class="lbl">{{ __('admin.invoice_editor.amount') }}</td>
                    <td><input type="number" step="0.01" min="0.01" name="amount" value="{{ number_format($totalDue > 0 ? $totalDue : (float) $invoice->total, 2, '.', '') }}" class="form-control"></td>
                </tr>
            </table>
            <div class="inv-save">
                <button type="submit" class="btn btn-primary">{{ __('admin.invoice_editor.record_payment') }}</button>
            </div>
        </form>
    </div>

    <div class="inv-pane" data-inv-pane="options" style="display:none;">
        <h3 class="inv-sec" style="margin-top:0;">{{ __('admin.invoice_editor.tab_options') }}</h3>
        <form method="POST" action="{{ route('admin.invoices.update', $invoice) }}">
            @csrf
            @method('PUT')
            <table class="inv-form">
                <tr>
                    <td class="lbl">{{ __('admin.invoice_editor.invoice_date') }}</td>
                    <td><input type="date" name="date" value="{{ $invoice->date?->format('Y-m-d') }}" class="form-control"></td>
                </tr>
                <tr>
                    <td class="lbl">{{ __('admin.invoice_editor.due_date') }}</td>
                    <td><input type="date" name="due_date" value="{{ $invoice->due_date?->format('Y-m-d') }}" class="form-control"></td>
                </tr>
                <tr>
                    <td class="lbl">{{ __('admin.invoice_editor.payment_method') }}</td>
                    <td>
                        <select name="payment_method" class="form-control">
                            <option value="">{{ __('admin.invoice_editor.none_option') }}</option>
                            @foreach($gateways as $gw)
                            <option value="{{ $gw }}" @selected($invoice->payment_method === $gw)>{{ payment_method_label((string) $gw) }}</option>
                            @endforeach
                        </select>
                    </td>
                </tr>
                <tr>
                    <td class="lbl">{{ __('admin.invoice_editor.status') }}</td>
                    <td>
                        <select name="status" class="form-control">
                            @foreach(['draft', 'unpaid', 'cancelled', 'paid', 'refunded'] as $status)
                            <option value="{{ $status }}" @selected(strtolower((string) $invoice->status) === $status)>{{ ucfirst($status) }}</option>
                            @endforeach
                        </select>
                    </td>
                </tr>
            </table>
            <div class="inv-save">
                <button type="submit" class="btn btn-primary">{{ __('admin.invoice_editor.save_changes') }}</button>
            </div>
        </form>
    </div>

    <div class="inv-pane" data-inv-pane="credit" style="display:none;">
        <h3 class="inv-sec" style="margin-top:0;">{{ __('admin.invoice_editor.tab_credit') }}</h3>
        <p class="inv-pane-note">{{ __('admin.invoice_editor.credit_note') }}</p>
        <table class="inv-info" style="width:auto;">
            <tr>
                <td class="lbl">{{ __('admin.invoice_editor.credit_balance') }}</td>
                <td class="val">{{ $money($client?->credit ?? 0) }}</td>
            </tr>
            <tr>
                <td class="lbl">{{ __('admin.invoice_editor.credit_applied') }}</td>
                <td class="val">{{ $money($invoice->credit) }}</td>
            </tr>
        </table>
        @if($client)
        <div class="inv-save" style="text-align:left;margin-top:14px;">
            <a class="btn btn-default" href="{{ route('admin.clients.show', ['client' => $client, 'tab' => 'summary']) }}">{{ __('admin.invoice_editor.manage_credit') }}</a>
        </div>
        @endif
    </div>

    <div class="inv-pane" data-inv-pane="refund" style="display:none;">
        <h3 class="inv-sec" style="margin-top:0;">{{ __('admin.invoice_editor.tab_refund') }}</h3>
        <form method="POST" action="{{ route('admin.invoices.refund', $invoice) }}">
            @csrf
            <table class="inv-form">
                <tr>
                    <td class="lbl">{{ __('admin.invoice_editor.amount') }}</td>
                    <td><input type="number" step="0.01" min="0.01" name="amount" value="{{ number_format((float) $invoice->total, 2, '.', '') }}" class="form-control"></td>
                </tr>
                <tr>
                    <td class="lbl">{{ __('admin.invoice_editor.refund_reason') }}</td>
                    <td><input type="text" name="reason" class="form-control"></td>
                </tr>
                <tr>
                    <td class="lbl">{{ __('admin.invoice_editor.refund_gateway') }}</td>
                    <td><label style="font-weight:400;font-size:13px;"><input type="checkbox" name="gateway_refund" value="1" checked> {{ __('admin.invoice_editor.refund_via_gateway') }}</label></td>
                </tr>
            </table>
            <div class="inv-save">
                <button type="submit" class="btn btn-primary">{{ __('admin.invoice_editor.tab_refund') }}</button>
            </div>
        </form>
    </div>

    <div class="inv-pane" data-inv-pane="notes" style="display:none;">
        <h3 class="inv-sec" style="margin-top:0;">{{ __('admin.invoice_editor.tab_notes') }}</h3>
        <form method="POST" action="{{ route('admin.invoices.update', $invoice) }}">
            @csrf
            @method('PUT')
            <textarea name="notes" rows="8" class="form-control" style="max-width:760px;">{{ $invoice->notes }}</textarea>
            <div class="inv-save" style="text-align:left;">
                <button type="submit" class="btn btn-primary">{{ __('admin.invoice_editor.save_changes') }}</button>
            </div>
        </form>
    </div>

</div>

<script>
(function () {
    var tabs = document.querySelectorAll('[data-inv-tab]');
    tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            tabs.forEach(function (t) { t.classList.toggle('active', t === tab); });
            document.querySelectorAll('[data-inv-pane]').forEach(function (pane) {
                pane.style.display = pane.getAttribute('data-inv-pane') === tab.getAttribute('data-inv-tab') ? '' : 'none';
            });
        });
    });

    window.invAddRow = function () {
        var body = document.getElementById('invItemsBody');
        if (!body) return;
        var i = Date.now();
        var tr = document.createElement('tr');
        tr.innerHTML = '<td style="text-align:center;"><input type="checkbox" class="inv-pick" aria-label="Select item"></td>'
            + '<td><textarea rows="2" name="items[' + i + '][description]"></textarea><input type="hidden" name="items[' + i + '][id]" value=""></td>'
            + '<td><input type="number" step="0.01" min="0" class="inv-amount" name="items[' + i + '][amount]" value="0.00"></td>'
            + '<td style="text-align:center;"><input type="checkbox" name="items[' + i + '][taxed]" value="1"></td>'
            + '<td style="text-align:center;"><button type="button" class="inv-del" onclick="invRemoveRow(this)">&times;</button></td>';
        body.appendChild(tr);
        invTotals();
        var area = tr.querySelector('textarea');
        if (area) area.focus();
    };

    window.invRemoveRow = function (btn) {
        var tr = btn.closest('tr');
        if (tr) tr.remove();
        invTotals();
    };

    window.invBulkAction = function (select) {
        if (select.value === 'delete') {
            document.querySelectorAll('#invItemsBody .inv-pick:checked').forEach(function (box) {
                var tr = box.closest('tr');
                if (tr) tr.remove();
            });
            invTotals();
        }
        select.value = '';
    };

    function invTotals() {
        var sum = 0;
        document.querySelectorAll('#invItemsBody .inv-amount').forEach(function (input) {
            sum += parseFloat(input.value) || 0;
        });
        var creditText = (document.getElementById('invCredit') || {}).textContent || '0';
        var credit = parseFloat(creditText.replace(/[^0-9.\-]/g, '')) || 0;
        var suffix = document.getElementById('invCredit') ? (creditText.match(/[^\d.,\-\s]+/) || [''])[0] : '';
        var sub = document.getElementById('invSubTotal');
        var due = document.getElementById('invTotalDue');
        if (sub) sub.textContent = (Math.round(sum * 100) / 100).toFixed(2).replace(/\.00$/, '') + suffix;
        if (due) due.textContent = (Math.round((sum - credit) * 100) / 100).toFixed(2).replace(/\.00$/, '') + suffix;
    }

    var itemsBody = document.getElementById('invItemsBody');
    if (itemsBody) {
        itemsBody.addEventListener('input', function (e) {
            if (e.target && e.target.classList && e.target.classList.contains('inv-amount')) {
                invTotals();
            }
        });
    }

    window.copyDirectPayLink = function (btn) {
        var url = btn.getAttribute('data-pay-url') || window.location.href;
        var done = function () {
            var original = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-check" aria-hidden="true"></i>';
            setTimeout(function () { btn.innerHTML = original; }, 1600);
        };
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(url).then(done).catch(function () { window.prompt('Copy this link:', url); });
        } else {
            window.prompt('Copy this link:', url);
        }
    };
})();
</script>
@endsection
