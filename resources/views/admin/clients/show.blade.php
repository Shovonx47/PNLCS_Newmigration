@extends('admin.layouts.app')
@section('title', '#' . $client->id . ' - ' . $client->full_name)
@section('content')
<style>
    .whmcs-summary-top-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 10px;
    }
    .whmcs-summary-name {
        font-size: 20px;
        font-weight: 400;
        color: #222;
        margin: 0;
    }
    .whmcs-summary-toggles {
        background: #f4f4f4;
        border: 1px solid #e4e4e4;
        border-radius: 3px;
        padding: 5px 12px;
        font-size: 12px;
        color: #333;
        display: inline-flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
    }
    .whmcs-summary-toggles .csajaxtoggle {
        text-decoration: underline;
        cursor: pointer;
        font-weight: 700;
        background: none;
        border: 0;
        padding: 0;
        font-size: inherit;
    }
    .whmcs-summary-toggles .textgreen { color: #468847 !important; }
    .whmcs-summary-toggles .textred { color: #b94a48 !important; }

    .client-summary-panels {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 8px;
        align-items: start;
        margin-bottom: 12px;
    }
    @media (max-width: 1180px) {
        .client-summary-panels { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 680px) {
        .client-summary-panels { grid-template-columns: 1fr; }
    }
    .clientssummarybox {
        background-color: #f4f4f4;
        padding: 10px;
        margin: 0 0 8px 0;
        border-radius: 4px;
        border: 1px solid #e6e6e6;
    }
    .clientssummarybox .title {
        text-align: center;
        padding: 0 0 8px 0;
        font-size: 14.5px;
        font-weight: 700;
        color: #1A4D80;
    }
    table.clientssummarystats {
        width: 100%;
        border: 3px solid #fff;
        border-radius: 3px;
        border-collapse: collapse;
        background: #fff;
    }
    table.clientssummarystats td {
        padding: 3.5px 6px;
        background-color: #fff;
        font-size: 11.5px;
        color: #333;
        vertical-align: top;
        word-break: break-word;
    }
    table.clientssummarystats tr.altrow td {
        background-color: #f8f8f8;
    }
    .clientssummarybox ul {
        list-style: none;
        margin: 8px 0 0 0;
        padding: 0 0 0 2px;
    }
    .clientssummarybox ul li {
        margin: 0 0 4px 0;
        font-size: 12px;
    }
    .clientssummarybox ul li a,
    .clientssummarybox ul li button.whmcs-link-btn {
        color: #1a4d80;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: none;
        border: 0;
        padding: 0;
        font: inherit;
        cursor: pointer;
        text-align: left;
    }
    .clientssummarybox ul li a:hover,
    .clientssummarybox ul li button.whmcs-link-btn:hover {
        text-decoration: underline;
    }
    .clientssummarybox ul li form {
        margin: 0;
        display: inline;
    }
    .clientssummarybox ul li img {
        width: 16px;
        height: 16px;
        vertical-align: middle;
        flex-shrink: 0;
    }
    .whmcs-summary-copy-cell {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 4px;
    }
    .whmcs-status-filter-row {
        display: flex;
        justify-content: flex-end;
        margin: 6px 0 8px;
    }
    .whmcs-status-filter-btn {
        padding: 2px 9px;
        font-size: 11.5px;
        background: #f5f5f5;
        border: 1px solid #ccc;
        border-radius: 3px;
        color: #333;
        cursor: pointer;
    }
    .whmcs-status-filter-panel {
        display: none;
        width: 220px;
        margin: 0 0 10px auto;
        background: #fff;
        border: 1px solid #ccc;
        border-radius: 3px;
        padding: 8px;
        box-shadow: 0 2px 6px rgba(0,0,0,0.08);
        font-size: 12px;
    }
    .whmcs-dt-card {
        background: #f5f5f5;
        border: 1px solid #dcdcdc;
        border-radius: 4px;
        padding: 6px 8px 8px;
        margin-bottom: 12px;
    }
    .whmcs-dt-card-title {
        text-align: center;
        font-size: 12.5px;
        font-weight: 700;
        color: #333;
        padding: 2px 0 6px;
    }
    .whmcs-dt-table {
        width: 100%;
        border-collapse: collapse;
        background: #fff;
        border: 1px solid #ddd;
    }
    .whmcs-dt-table thead th {
        background: #1a4d80;
        color: #fff;
        font-size: 12px;
        font-weight: 700;
        padding: 6px 8px;
        border-right: 1px solid rgba(255,255,255,0.18);
        text-align: left;
        white-space: nowrap;
        cursor: pointer;
        user-select: none;
    }
    .whmcs-dt-table thead th:last-child {
        border-right: 0;
        cursor: default;
    }
    .whmcs-dt-table thead th.no-sort {
        cursor: default;
    }
    .whmcs-dt-table thead th .sort-ind {
        float: right;
        opacity: 0.45;
        font-size: 11px;
        margin-left: 6px;
    }
    .whmcs-dt-table tbody td {
        padding: 5px 8px;
        font-size: 12px;
        color: #333;
        border-bottom: 1px solid #ebebeb;
        vertical-align: middle;
    }
    .whmcs-dt-table tbody tr:hover td {
        background: #f0f5fb;
    }
    .whmcs-dt-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
        padding: 6px 2px 2px;
        font-size: 12px;
        color: #555;
    }
    .whmcs-dt-footer select {
        padding: 2px 6px;
        border: 1px solid #ccc;
        border-radius: 3px;
        background: #fff;
        font-size: 12px;
    }
    .whmcs-dt-pager {
        display: inline-flex;
        border: 1px solid #ccc;
        border-radius: 3px;
        overflow: hidden;
        background: #fff;
    }
    .whmcs-dt-pager button {
        border: 0;
        background: #fff;
        color: #337ab7;
        padding: 3px 9px;
        font-size: 12px;
        cursor: pointer;
    }
    .whmcs-dt-pager button + button {
        border-left: 1px solid #ddd;
    }
    .whmcs-dt-pager button:disabled {
        color: #999;
        cursor: default;
        background: #fafafa;
    }
    .whmcs-with-selected {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        margin: 6px 0 10px;
        font-size: 12.5px;
        color: #333;
    }
    .whmcs-bulk-bar {
        background: #f4f4f4;
        border: 1px solid #dcdcdc;
        border-radius: 4px;
        padding: 10px 12px;
        margin-bottom: 8px;
    }
    .whmcs-bulk-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
    }
    .whmcs-bulk-controls {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        font-size: 13px;
    }
    .whmcs-bulk-controls .heading {
        font-size: 15px;
        font-weight: 400;
        color: #444;
        margin-right: 4px;
    }
    .whmcs-bulk-controls select,
    .whmcs-bulk-controls input[type="date"] {
        height: 29px;
        padding: 3px 8px;
        border: 1px solid #ccc;
        border-radius: 3px;
        background: #fff;
        font-size: 12.5px;
        color: #333;
    }
    .whmcs-bulk-adv {
        display: none;
        margin-top: 10px;
        padding-top: 8px;
        border-top: 1px solid #ddd;
    }
    .whmcs-modal-backdrop {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(0,0,0,0.45);
        z-index: 2200;
        align-items: center;
        justify-content: center;
    }
    .whmcs-modal-backdrop.open {
        display: flex;
    }
    .whmcs-modal-dialog {
        width: 480px;
        max-width: 92vw;
        background: #fff;
        border-radius: 4px;
        overflow: hidden;
        box-shadow: 0 8px 24px rgba(0,0,0,0.3);
        border: 1px solid #1a4d80;
    }
    .whmcs-modal-hdr {
        background: #1a4d80;
        color: #fff;
        padding: 10px 14px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-weight: 600;
        font-size: 14px;
    }
    .whmcs-modal-body {
        padding: 14px;
        font-size: 13px;
    }
    .whmcs-modal-ftr {
        padding: 10px 14px;
        background: #f5f5f5;
        border-top: 1px solid #ddd;
        display: flex;
        justify-content: flex-end;
        gap: 8px;
    }
    .whmcs-modal-close {
        background: none;
        border: 0;
        color: #fff;
        font-size: 20px;
        line-height: 1;
        cursor: pointer;
        padding: 0 2px;
    }
    .whmcs-user-owner {
        display: inline-block;
        margin-left: 6px;
        padding: 1px 5px;
        font-size: 10px;
        font-weight: 700;
        text-transform: uppercase;
        color: #fff;
        background: #1a4d80;
        border-radius: 2px;
        vertical-align: middle;
    }
    .whmcs-user-actions {
        display: flex;
        align-items: stretch;
        flex-wrap: wrap;
        justify-content: flex-start;
    }
    .whmcs-user-actions .btn {
        border-radius: 0;
        white-space: nowrap;
        flex: 0 0 auto;
    }
    .whmcs-user-actions form {
        flex: 0 0 auto;
    }
    .input-80 { width: 80px; }
    .input-100 { width: 100px; }
    .whmcs-user-actions > :first-child {
        border-radius: 3px 0 0 3px;
    }
    .whmcs-user-actions > :last-child {
        border-radius: 0 3px 3px 0;
    }
    .whmcs-user-menu-wrap {
        position: relative;
        display: inline-block;
    }
    .whmcs-user-menu-wrap.open .whmcs-user-menu {
        display: block;
    }
    .whmcs-user-menu-toggle {
        border-left: 0 !important;
        padding: 5px 8px;
        min-height: 28px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .whmcs-user-menu-toggle i {
        font-size: 12px;
    }
    .whmcs-user-menu {
        display: none;
        position: absolute;
        right: 0;
        top: 100%;
        margin: 2px 0 0;
        padding: 4px 0;
        list-style: none;
        min-width: 220px;
        background: #fff;
        border: 1px solid #ccc;
        border-radius: 3px;
        box-shadow: 0 6px 14px rgba(0, 0, 0, 0.16);
        z-index: 1100;
        text-align: left;
    }
    .whmcs-user-menu li button {
        display: block;
        width: 100%;
        padding: 6px 12px;
        border: 0;
        background: none;
        text-align: left;
        font-size: 12.5px;
        color: #333;
        cursor: pointer;
    }
    .whmcs-user-menu li button:hover {
        background: #f2f5f9;
        color: #1a4d80;
    }
    .whmcs-empty-state {
        margin: 10px auto 16px;
        max-width: 760px;
        padding: 26px 20px;
        text-align: center;
        background: #fdf6f6;
        border: 1px dashed #e6b3b3;
        border-radius: 3px;
        color: #333;
        font-size: 13px;
    }
    .whmcs-empty-state a {
        color: #337ab7;
    }
    .whmcs-bi-heading {
        font-size: 14px;
        font-weight: 400;
        color: #333;
        margin: 0 0 8px;
    }
    .whmcs-bi-bulk {
        display: flex;
        align-items: center;
        gap: 8px;
        margin: 8px 0 0;
        font-size: 12.5px;
        color: #333;
    }
    .whmcs-bi-meta {
        font-size: 12px;
        color: #333;
        margin: 0 0 6px;
    }
    .whmcs-bi-pager {
        display: flex;
        justify-content: space-between;
        margin-top: 10px;
    }
    .whmcs-bi-form-panel {
        border: 1px solid #e3e3e3;
        background: #f7f7f7;
        border-radius: 2px;
        overflow: hidden;
    }
    .whmcs-bi-form-panel table.form td {
        border-bottom: 1px solid #e9e9e9;
        padding: 11px 14px;
        vertical-align: middle;
    }
    .whmcs-bi-form-panel table.form tr:last-child td {
        border-bottom: 0;
    }
    .whmcs-bi-form-panel .fieldlabel {
        text-align: right;
        font-weight: 400;
        color: #333;
        font-size: 13px;
    }
    .whmcs-inline-radio {
        margin-left: 10px;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-weight: 400;
        font-size: 13px;
        vertical-align: middle;
    }
    .whmcs-radio-line {
        display: block;
        margin: 3px 0;
        font-weight: 400;
        font-size: 13px;
    }
    .whmcs-bi-save {
        text-align: center;
        margin-top: 14px;
    }
    .whmcs-time-billing thead th {
        background: #2b5c8f;
        color: #fff;
        font-size: 12.5px;
        font-weight: 700;
        text-align: center;
        padding: 6px 8px;
        border: 0;
    }
    .whmcs-time-billing tbody td {
        padding: 4px 6px;
        border-bottom: 1px solid #e8e8e8;
        background: #fff;
    }
    .whmcs-time-billing tbody tr:hover td {
        background: #f4f7fb;
    }
    .whmcs-time-billing input.form-control,
    .whmcs-time-billing select.form-control {
        width: 100%;
        height: 30px;
        font-size: 13px;
    }
    .whmcs-stat-row {
        display: flex;
        gap: 15px;
        margin: 0 0 14px;
        flex-wrap: wrap;
    }
    .whmcs-stat-card {
        flex: 1 1 0;
        min-width: 150px;
        background: #f8f8f8;
        border: 1px solid #e6e6e6;
        border-radius: 2px;
        padding: 16px 20px;
    }
    .whmcs-stat-value {
        font-size: 34px;
        font-weight: 300;
        line-height: 1.1;
        color: #333;
        word-break: break-word;
    }
    .whmcs-stat-label {
        margin-top: 8px;
        font-size: 11px;
        letter-spacing: .5px;
        text-transform: uppercase;
        color: #666;
    }
    .whmcs-dt-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
        font-size: 12.5px;
        color: #333;
        margin: 0 0 8px;
    }
    .whmcs-dt-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
        font-size: 12.5px;
        color: #333;
        margin-top: 10px;
    }
    .whmcs-page-nav {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-top: 10px;
    }
    .whmcs-note-composer {
        display: flex;
        gap: 14px;
        border: 1px solid #ddd;
        background: #fff;
        padding: 12px;
        border-radius: 3px;
        align-items: flex-start;
        flex-wrap: wrap;
    }
    .whmcs-note-main {
        flex: 1 1 420px;
        min-width: 0;
        border: 1px solid #e0e0e0;
        border-radius: 3px;
        overflow: hidden;
        background: #fff;
    }
    .whmcs-note-toolbar {
        display: flex;
        align-items: center;
        gap: 3px;
        flex-wrap: wrap;
        padding: 6px 8px;
        background: #f7f7f7;
        border-bottom: 1px solid #e0e0e0;
    }
    .whmcs-note-toolbar > button:not(.btn) {
        min-width: 26px;
        height: 26px;
        padding: 0 5px;
        border: 1px solid transparent;
        background: transparent;
        border-radius: 2px;
        color: #333;
        font-size: 13px;
        cursor: pointer;
    }
    .whmcs-note-toolbar > button:not(.btn):hover {
        background: #e9e9e9;
        border-color: #d8d8d8;
    }
    .whmcs-note-area {
        display: block;
        width: 100%;
        border: 0;
        padding: 10px;
        font-size: 13px;
        resize: vertical;
        min-height: 170px;
        outline: none;
    }
    .whmcs-note-counter {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        padding: 4px 10px;
        border-top: 1px solid #eee;
        font-size: 11px;
        color: #999;
        background: #fff;
    }
    .whmcs-note-preview {
        border-top: 1px solid #eee;
        padding: 10px;
        font-size: 13px;
        background: #fcfcfc;
    }
    .whmcs-note-side {
        width: 150px;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 8px;
        padding-top: 12px;
    }
    .whmcs-note-sticky {
        display: inline-block;
        margin-right: 6px;
        padding: 0 4px;
        font-size: 10px;
        text-transform: uppercase;
        color: #8a6d3b;
        background: #fcf8e3;
        border: 1px solid #f0e0a8;
        border-radius: 2px;
    }
    .whmcs-log-table td {
        padding: 8px;
    }
    @media (max-width: 767px) {
        .whmcs-note-side {
            width: 100%;
            align-items: flex-start;
            padding-top: 0;
        }
        .whmcs-stat-value {
            font-size: 26px;
        }
        .whmcs-bi-form-panel table.form,
        .whmcs-bi-form-panel table.form tbody,
        .whmcs-bi-form-panel table.form tr,
        .whmcs-bi-form-panel table.form td {
            display: block;
            width: 100% !important;
        }
        .whmcs-bi-form-panel .fieldlabel {
            text-align: left;
            padding-bottom: 2px;
            border-bottom: 0 !important;
        }
        .whmcs-bi-form-panel table.form td.fieldarea {
            padding-top: 2px;
        }
        .whmcs-time-billing {
            display: block;
            overflow-x: auto;
        }
    }
</style>

@include('admin.clients.partials.client-tabs', ['client' => $client, 'activeTab' => $tab, 'switcherClients' => $switcherClients ?? null, 'notesCount' => $notesCount ?? 0])

<div class="tab-content client-tabs">
    <div class="tab-pane active">
        @if($tab === 'summary')
        @php
            $identityType = $client->client_type;
            $identityGaps = $client->missingBillingIdentity();
            $copyLines = [$client->full_name];
            if ($identityType) {
                $copyLines[] = __('admin.clients.billing_type') . ': ' . __('admin.clients.billing_type_' . ($identityType === 'company' ? 'company' : 'individual'));
            }
            if ($identityType === 'company') {
                $copyLines[] = __('admin.clients.company') . ': ' . ($client->company_name ?: '');
                $copyLines[] = __('admin.clients.billing_tax_office') . ': ' . ($client->tax_office ?: '');
                $copyLines[] = __('common.form.tax_id') . ': ' . ($client->tax_id ?: '');
            }
            if ($identityType === 'individual') {
                $copyLines[] = __('admin.clients.billing_national_id') . ': ' . ($client->national_id ?: '');
            }
            $copyLines[] = trim(($client->address1 ?: '') . ' ' . ($client->city ?: '') . ' ' . ($client->postcode ?: '') . ' ' . ($client->country ?: ''));
            $copyLines[] = $client->whmcsPhone() ?: $client->full_phone;
            $copyLines[] = $client->email;
            $copyText = implode("\n", array_filter($copyLines));
            $addressCopy = trim(($client->address1 ?: '') . ' ' . ($client->city ?: '') . ($client->state ? ', ' . $client->state : '') . ' ' . ($client->postcode ?: '') . ' ' . ($client->country ?: ''));
            $ownerLogin = $client->owner();
            $countryCode = strtoupper((string) ($client->country ?: ''));
            $countryName = \App\Support\Countries::ALL[$countryCode] ?? $countryCode;
            $countryDisplay = $countryCode !== '' ? ($countryCode . ($countryName && $countryName !== $countryCode ? ' - ' . $countryName : '')) : '-';
            $displayPhone = $client->whmcsPhone() ?: ($client->full_phone ?: '-');

            $fmtMoney = function ($amount) use ($client) {
                $cur = $client->currency;
                if ($cur) {
                    $formatted = number_format((float) $amount, 0) == (float) $amount
                        ? number_format((float) $amount, 0)
                        : number_format((float) $amount, 2);
                    $suffix = trim((string) ($cur->suffix ?? ''));
                    $prefix = (string) ($cur->prefix ?? '');
                    return ($suffix !== '' ? $formatted . $suffix : $prefix . number_format((float) $amount, 2));
                }
                return money_fmt((float) $amount);
            };
        @endphp

        <div class="whmcs-summary-top-row">
            <h2 class="whmcs-summary-name">#{{ $client->id }} - {{ $client->full_name }}</h2>

            <div class="whmcs-summary-toggles" data-toggle-url="{{ route('admin.clients.toggle-flag', $client) }}">
                <span>
                    {{ __('admin.clients.exempt_from_tax') }}:
                    <button type="button" class="csajaxtoggle {{ $client->tax_exempt ? 'textgreen' : 'textred' }}" data-flag="tax_exempt">
                        {{ $client->tax_exempt ? __('common.status.yes') : __('common.status.no') }}
                    </button>
                </span>
                <span>
                    {{ __('admin.clients.auto_cc_processing') }}:
                    <button type="button" class="csajaxtoggle {{ $client->auto_charge ? 'textgreen' : 'textred' }}" data-flag="auto_charge">
                        {{ $client->auto_charge ? __('common.status.yes') : __('common.status.no') }}
                    </button>
                </span>
                <span>
                    {{ __('admin.clients.send_overdue_reminders') }}:
                    @php
                        $overdueOn = ! (bool) ($client->overdue_notices_overide ?? false);
                    @endphp
                    <button type="button" class="csajaxtoggle {{ $overdueOn ? 'textgreen' : 'textred' }}" data-flag="overdue_notices_overide">
                        {{ $overdueOn ? __('common.status.yes') : __('common.status.no') }}
                    </button>
                </span>
                <span>
                    {{ __('admin.clients.apply_late_fees') }}:
                    @php
                        $lateFeeOn = ! (bool) ($client->late_fee_overide ?? false);
                    @endphp
                    <button type="button" class="csajaxtoggle {{ $lateFeeOn ? 'textgreen' : 'textred' }}" data-flag="late_fee_overide">
                        {{ $lateFeeOn ? __('common.status.yes') : __('common.status.no') }}
                    </button>
                </span>
            </div>
        </div>

        <div style="margin-bottom:8px;">
            {!! hook_output('AdminAreaClientSummaryOutput', ['client' => $client]) !!}
        </div>

        <div class="client-summary-panels">
            {{-- Column 1: Clients Information, Contacts, Pay Methods --}}
            <div>
                <div class="clientssummarybox">
                    <div class="title">{{ __('admin.clients.clients_info_heading') }}</div>
                    @if($identityGaps)
                    <div style="margin-bottom:6px;padding:5px 7px;background:#fcf8e3;border:1px solid #faebcc;border-radius:3px;color:#8a6d3b;font-size:11px;">
                        {{ __('admin.clients.billing_missing', ['fields' => implode(', ', \App\Support\BillingIdentity::labels($identityGaps))]) }}
                    </div>
                    @endif
                    <table class="clientssummarystats" cellspacing="0" cellpadding="2">
                        <tr>
                            <td width="105">{{ __('admin.clients.first_name_label') }}</td>
                            <td>
                                <div class="whmcs-summary-copy-cell">
                                    <span>{{ $client->first_name }}</span>
                                    <x-copy-value :value="$client->full_name" />
                                </div>
                            </td>
                        </tr>
                        <tr class="altrow">
                            <td>{{ __('admin.clients.last_name_label') }}</td>
                            <td>{{ $client->last_name }}</td>
                        </tr>
                        <tr>
                            <td>{{ __('admin.clients.company_name_label') }}</td>
                            <td>
                                <div class="whmcs-summary-copy-cell">
                                    <span>{{ $client->company_name ?: '' }}</span>
                                    <x-copy-value :value="$client->company_name" />
                                </div>
                            </td>
                        </tr>
                        <tr class="altrow">
                            <td>{{ __('admin.clients.email_address_label') }}</td>
                            <td>
                                <div class="whmcs-summary-copy-cell">
                                    <a href="mailto:{{ $client->email }}">{{ $client->email }}</a>
                                    <x-copy-value :value="$client->email" />
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td>{{ __('admin.clients.address_1_label') }}</td>
                            <td>
                                <div class="whmcs-summary-copy-cell">
                                    <span>{{ $client->address1 ?: '' }}</span>
                                    <x-copy-value :value="$addressCopy" />
                                </div>
                            </td>
                        </tr>
                        <tr class="altrow">
                            <td>{{ __('admin.clients.address_2_label') }}</td>
                            <td>{{ $client->address2 ?: '' }}</td>
                        </tr>
                        <tr>
                            <td>{{ __('admin.clients.city_label') }}</td>
                            <td>{{ $client->city ?: '' }}</td>
                        </tr>
                        <tr class="altrow">
                            <td>{{ __('admin.clients.state_region_label') }}</td>
                            <td>{{ $client->state ?: '' }}</td>
                        </tr>
                        <tr>
                            <td>{{ __('admin.clients.postcode_label') }}</td>
                            <td>{{ $client->postcode ?: '' }}</td>
                        </tr>
                        <tr class="altrow">
                            <td>{{ __('admin.clients.country') }}</td>
                            <td>{{ $countryDisplay }}</td>
                        </tr>
                        <tr>
                            <td>{{ __('admin.clients.phone_number_label') }}</td>
                            <td>
                                <div class="whmcs-summary-copy-cell">
                                    <span>{{ $displayPhone }}</span>
                                    <x-copy-value :value="$client->full_phone" />
                                </div>
                            </td>
                        </tr>
                        @if($identityType === 'company')
                        <tr class="altrow">
                            <td>{{ __('admin.clients.billing_tax_office') }}</td>
                            <td>
                                <div class="whmcs-summary-copy-cell">
                                    <span>{{ $client->tax_office ?: '-' }}</span>
                                    <x-copy-value :value="$client->tax_office" />
                                </div>
                            </td>
                        </tr>
                        @endif
                        @if($client->tax_id || $identityType === 'company' || $identityType === 'individual')
                        <tr>
                            <td>{{ __('common.form.tax_id') }}</td>
                            <td>
                                <div class="whmcs-summary-copy-cell">
                                    <span>{{ $client->tax_id ?: '-' }}</span>
                                    <x-copy-value :value="$client->tax_id" />
                                </div>
                            </td>
                        </tr>
                        @else
                        <tr style="display:none;">
                            <td><x-copy-value :value="$client->tax_id" /></td>
                            <td><x-copy-value :value="$client->billing_email" /></td>
                        </tr>
                        @endif
                        @if($identityType === 'individual')
                        <tr class="altrow">
                            <td>{{ __('admin.clients.billing_national_id') }}</td>
                            <td>
                                <div class="whmcs-summary-copy-cell">
                                    <span>{{ $client->national_id ?: '-' }}</span>
                                    <x-copy-value :value="$client->national_id" />
                                </div>
                            </td>
                        </tr>
                        @endif
                        @if($client->billing_email || $identityType)
                        <tr>
                            <td>{{ __('common.form.billing_email') }}</td>
                            <td>
                                <div class="whmcs-summary-copy-cell">
                                    <span>@if($client->billing_email)<a href="mailto:{{ $client->billing_email }}">{{ $client->billing_email }}</a>@else - @endif</span>
                                    <x-copy-value :value="$client->billing_email" />
                                </div>
                            </td>
                        </tr>
                        @endif
                        @if($ownerLogin)
                        <tr class="altrow">
                            <td>{{ __('admin.clients.email_verification') }}</td>
                            <td>
                                @if($ownerLogin->hasVerifiedEmail())
                                    <span class="badge-active">{{ __('admin.clients.email_verified', ['date' => $ownerLogin->email_verified_at->format(date_fmt())]) }}</span>
                                @else
                                    <span style="color:#a94442;">{{ __('admin.clients.email_unverified') }}</span>
                                    @if(auth('admin')->user()?->hasPermission('edit_clients'))
                                    <form method="POST" action="{{ route('admin.clients.verify-email', $client) }}" style="display:inline;margin-left:4px;">
                                        @csrf
                                        <button type="submit" class="btn btn-default btn-xs" onclick="return pnConfirm(event, @js(__('admin.clients.verify_email_confirm', ['email' => $ownerLogin->email])))">{{ __('admin.clients.verify_email') }}</button>
                                    </form>
                                    @endif
                                @endif
                            </td>
                        </tr>
                        @endif
                    </table>
                    <ul>
                        <li>
                            <form method="POST" action="{{ route('admin.clients.impersonate', $client) }}">
                                @csrf
                                <button type="submit" class="whmcs-link-btn" onclick="return pnConfirm(event, @js(__('admin.clients.confirm_login_as')))">
                                    <img src="{{ asset('admin-assets/images/icons/clientlogin.png') }}" alt="{{ '' }}">
                                    {{ __('admin.clients.login_as_owner') }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.clients.impersonate', $client) }}" target="_blank" style="margin-left:4px;">
                                @csrf
                                <button type="submit" class="whmcs-link-btn" title="{{ __('admin.clients.open_in_new_window') }}">
                                    <i class="fas fa-window-restore" style="font-size:12px;" aria-hidden="true"></i>
                                </button>
                            </form>
                        </li>
                        <li>
                            <button type="button" class="whmcs-link-btn" data-billing-copy data-copy-text="{{ $copyText }}" title="{{ __('admin.clients.billing_copy') }}" aria-label="{{ __('admin.clients.billing_copy') }}">
                                <i class="far fa-copy" aria-hidden="true"></i> {{ __('common.actions.copy') }}
                            </button>
                        </li>
                    </ul>
                </div>

                <div class="clientssummarybox">
                    <div class="title">{{ __('admin.clients.contacts_heading') }}</div>
                    <table class="clientssummarystats" cellspacing="0" cellpadding="2">
                        @forelse($client->contacts as $contact)
                            <tr @if($loop->even) class="altrow" @endif>
                                <td style="text-align:center;">
                                    <a href="{{ route('admin.clients.show', ['client' => $client, 'tab' => 'contacts']) }}">{{ $contact->full_name }}</a> - {{ $contact->email }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td style="text-align:center;">{{ __('admin.clients.no_additional_contacts') }}</td>
                            </tr>
                        @endforelse
                    </table>
                    <ul>
                        <li>
                            <a href="{{ route('admin.clients.show', ['client' => $client, 'tab' => 'contacts']) }}">
                                <img src="{{ asset('admin-assets/images/icons/clientsadd.png') }}" alt="{{ '' }}">
                                {{ __('admin.clients.add_contact') }}
                            </a>
                        </li>
                    </ul>
                </div>

                <div class="clientssummarybox">
                    <div class="title">{{ __('admin.clients.pay_methods_heading') }}</div>
                    <table class="clientssummarystats" cellspacing="0" cellpadding="2">
                        @forelse($paymentMethodRows as $pmRow)
                            <tr @if($loop->even) class="altrow" @endif>
                                <td>
                                    <i class="far fa-credit-card" aria-hidden="true"></i>
                                    {{ $pmRow->description ?: ($pmRow->card_brand ? strtoupper($pmRow->card_brand) . ' ****' . $pmRow->last_four : $pmRow->gateway_name) }}
                                    @if($pmRow->is_default)
                                        <span style="float:right;color:#468847;"><i class="fas fa-check" aria-hidden="true"></i></span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td style="text-align:center;">{{ __('admin.clients.no_pay_methods') }}</td>
                            </tr>
                        @endforelse
                        @if($cardRequestOffered || $storedCardCount > 0)
                            <tr class="altrow">
                                <td>
                                    {{ __('admin.clients.stored_cards') }}: {{ $storedCardCount }}
                                    @if($cardRequestOffered && auth('admin')->user()?->hasPermission('edit_clients'))
                                        <form method="POST" action="{{ route('admin.clients.card-request', $client) }}" style="display:inline;margin-left:4px;">
                                            @csrf
                                            <button type="submit" class="btn btn-default btn-xs" title="{{ __('admin.clients.card_request_hint') }}" onclick="return pnConfirm(event, @js(__('admin.clients.card_request_confirm', ['email' => $client->email])))">{{ __('admin.clients.card_request') }}</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endif
                    </table>
                    <ul>
                        <li>
                            <a href="{{ route('admin.clients.edit', $client) }}">
                                <img src="{{ asset('admin-assets/images/icons/add.png') }}" alt="{{ '' }}">
                                {{ __('admin.clients.add_credit_card') }}
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            {{-- Column 2: Invoices/Billing & Other Information --}}
            <div>
                <div class="clientssummarybox">
                    <div class="title">{{ __('admin.clients.invoices_billing_heading') }}</div>
                    <table class="clientssummarystats" cellspacing="0" cellpadding="2">
                        <tr>
                            <td width="110">{{ __('common.status.paid') }}</td>
                            <td>{{ $invoiceStats['paid']['count'] }} ({{ $fmtMoney($invoiceStats['paid']['amount']) }})</td>
                        </tr>
                        <tr class="altrow">
                            <td>{{ __('common.status.draft') }}</td>
                            <td>{{ $invoiceStats['draft']['count'] }} ({{ $fmtMoney($invoiceStats['draft']['amount']) }})</td>
                        </tr>
                        <tr>
                            <td>{{ __('admin.clients.unpaid_due_label') }}</td>
                            <td>{{ $invoiceStats['unpaid_due']['count'] }} ({{ $fmtMoney($unpaidInvoices) }})</td>
                        </tr>
                        <tr class="altrow">
                            <td>{{ __('admin.clients.cancelled_label') }}</td>
                            <td>{{ $invoiceStats['cancelled']['count'] }} ({{ $fmtMoney($invoiceStats['cancelled']['amount']) }})</td>
                        </tr>
                        <tr>
                            <td>{{ __('admin.clients.refunded_label') }}</td>
                            <td>{{ $invoiceStats['refunded']['count'] }} ({{ $fmtMoney($invoiceStats['refunded']['amount']) }})</td>
                        </tr>
                        <tr class="altrow">
                            <td>{{ __('admin.clients.collections_label') }}</td>
                            <td>{{ $invoiceStats['collections']['count'] }} ({{ $fmtMoney($invoiceStats['collections']['amount']) }})</td>
                        </tr>
                        <tr>
                            <td colspan="2"><strong>{{ __('admin.clients.income_heading') }}</strong></td>
                        </tr>
                        <tr class="altrow">
                            <td>{{ __('admin.clients.gross_revenue') }}</td>
                            <td>{{ $fmtMoney($incomeStats['gross']) }}</td>
                        </tr>
                        <tr>
                            <td>{{ __('admin.clients.client_expenses') }}</td>
                            <td>{{ $fmtMoney($incomeStats['expenses']) }}</td>
                        </tr>
                        <tr class="altrow">
                            <td>{{ __('admin.clients.net_income') }}</td>
                            <td><strong>{{ $fmtMoney($incomeStats['net']) }}</strong></td>
                        </tr>
                        <tr>
                            <td>{{ __('admin.clients.credit_balance') }}</td>
                            <td>{{ money_fmt($client->credit) }}</td>
                        </tr>
                    </table>
                    <ul>
                        <li>
                            <a href="{{ route('admin.invoices.create', ['client_id' => $client->id]) }}">
                                <img src="{{ asset('admin-assets/images/icons/invoicesedit.png') }}" alt="{{ '' }}">
                                {{ __('admin.clients.create_invoice') }}
                            </a>
                        </li>
                        @if(auth('admin')->user()?->hasPermission('manage_invoices'))
                        <li>
                            <button type="button" class="whmcs-link-btn" onclick="openWhmcsSummaryModal('modalAddFunds')">
                                <img src="{{ asset('admin-assets/images/icons/addfunds.png') }}" alt="{{ '' }}">
                                {{ __('admin.clients.create_add_funds_invoice') }}
                            </button>
                        </li>
                        <li>
                            <button type="button" class="whmcs-link-btn" onclick="openWhmcsSummaryModal('modalGenerateInvoices')">
                                <img src="{{ asset('admin-assets/images/icons/ticketspredefined.png') }}" alt="{{ '' }}">
                                {{ __('admin.clients.generate_due_invoices') }}
                            </button>
                        </li>
                        @endif
                        <li>
                            <a href="{{ route('admin.clients.show', ['client' => $client, 'tab' => 'billable-items', 'action' => 'manage']) }}">
                                <img src="{{ asset('admin-assets/images/icons/billableitems.png') }}" alt="{{ '' }}">
                                {{ __('admin.clients.add_billable_item') }}
                            </a>
                        </li>
                        @if(auth('admin')->user()?->hasPermission('manage_invoices'))
                        <li>
                            <a href="{{ route('admin.clients.credit', $client) }}">
                                <img src="{{ asset('admin-assets/images/icons/income.png') }}" alt="{{ '' }}">
                                {{ __('admin.clients.manage_credits') }}
                            </a>
                        </li>
                        @endif
                        <li>
                            <a href="{{ route('admin.quotes.create', ['client_id' => $client->id]) }}">
                                <img src="{{ asset('admin-assets/images/icons/quotes.png') }}" alt="{{ '' }}">
                                {{ __('admin.clients.create_new_quote') }}
                            </a>
                        </li>
                    </ul>
                </div>

                <div class="clientssummarybox">
                    <div class="title">{{ __('admin.clients.other_info_heading') }}</div>
                    <table class="clientssummarystats" cellspacing="0" cellpadding="2">
                        <tr>
                            <td width="105">{{ __('admin.clients.status') }}</td>
                            <td>{{ status_label($client->status->value) }}</td>
                        </tr>
                        <tr class="altrow">
                            <td>{{ __('admin.clients.client_group_label') }}</td>
                            <td>{{ $client->group?->name ?: __('common.none') }}</td>
                        </tr>
                        <tr>
                            <td>{{ __('admin.clients.signup_date_label') }}</td>
                            <td>{{ $client->created_at?->format('d/m/Y') ?: '-' }}</td>
                        </tr>
                        <tr class="altrow">
                            <td>{{ __('admin.clients.client_for_label') }}</td>
                            <td>{{ $clientAge }}</td>
                        </tr>
                        <tr>
                            <td>{{ __('admin.clients.last_login') }}</td>
                            <td>
                                @if($lastLoginDetails)
                                    {{ __('common.form.date') }}: {{ $lastLoginDetails['date'] }}<br>
                                    {{ __('admin.clients.ip_address_label') }}: {{ $lastLoginDetails['ip'] }}<br>
                                    {{ __('admin.clients.host_label') }}: {{ $lastLoginDetails['host'] }}
                                @else
                                    {{ __('common.none') }}
                                @endif
                            </td>
                        </tr>
                    </table>
                </div>
            </div>

            {{-- Column 3: Products/Services, Files, Recent Emails --}}
            <div>
                <div class="clientssummarybox">
                    <div class="title">{{ __('admin.clients.products_services_heading') }}</div>
                    <table class="clientssummarystats" cellspacing="0" cellpadding="2">
                        <tr>
                            <td width="135">{{ __('admin.clients.shared_hosting') }}</td>
                            <td>{{ $productStats['hosting']['active'] }} ({{ $productStats['hosting']['total'] }} {{ __('admin.clients.total_suffix') }})</td>
                        </tr>
                        <tr class="altrow">
                            <td>{{ __('admin.clients.reseller_hosting') }}</td>
                            <td>{{ $productStats['reseller']['active'] }} ({{ $productStats['reseller']['total'] }} {{ __('admin.clients.total_suffix') }})</td>
                        </tr>
                        <tr>
                            <td>{{ __('admin.clients.vps_server') }}</td>
                            <td>{{ $productStats['server']['active'] }} ({{ $productStats['server']['total'] }} {{ __('admin.clients.total_suffix') }})</td>
                        </tr>
                        <tr class="altrow">
                            <td>{{ __('admin.clients.product_service_label') }}</td>
                            <td>{{ $productStats['other']['active'] }} ({{ $productStats['other']['total'] }} {{ __('admin.clients.total_suffix') }})</td>
                        </tr>
                        <tr>
                            <td>{{ __('admin.clients.domains') }}</td>
                            <td>{{ $activeDomainCount }} ({{ $domainCount }} {{ __('admin.clients.total_suffix') }})</td>
                        </tr>
                        <tr class="altrow">
                            <td>{{ __('admin.clients.accepted_quotes') }}</td>
                            <td>{{ $acceptedQuotesCount }} ({{ $quotesCount }} {{ __('admin.clients.total_suffix') }})</td>
                        </tr>
                        <tr>
                            <td>{{ __('admin.clients.support_tickets') }}</td>
                            <td>{{ $activeTicketCount }} ({{ $ticketCount }} {{ __('admin.clients.total_suffix') }})</td>
                        </tr>
                        <tr class="altrow">
                            <td>{{ __('admin.clients.affiliate_signups') }}</td>
                            <td>{{ $affiliateSignupsCount }}</td>
                        </tr>
                    </table>
                    <ul>
                        <li>
                            <a href="{{ route('admin.orders.index', ['search' => $client->email]) }}">
                                <img src="{{ asset('admin-assets/images/icons/orders.png') }}" alt="{{ '' }}">
                                {{ __('admin.clients.view_orders') }}
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.orders.create', ['client' => $client->id]) }}">
                                <img src="{{ asset('admin-assets/images/icons/ordersadd.png') }}" alt="{{ '' }}">
                                {{ __('admin.clients.add_new_order') }}
                            </a>
                        </li>
                    </ul>
                </div>

                <div class="clientssummarybox">
                    <div class="title">{{ __('admin.clients.files_heading') }}</div>
                    <table class="clientssummarystats" cellspacing="0" cellpadding="2">
                        @forelse($files as $file)
                            <tr @if($loop->even) class="altrow" @endif>
                                <td style="text-align:center;">
                                    <a href="{{ route('admin.clients.files.download', [$client, $file]) }}">
                                        <i class="far fa-file" aria-hidden="true"></i> {{ $file->title }}
                                    </a>
                                    @if($file->admin_only)
                                        <span>({{ __('admin.clients.file_admin_only') }})</span>
                                    @endif
                                    @if(auth('admin')->user()?->hasPermission('edit_clients'))
                                        <form method="POST" action="{{ route('admin.clients.files.destroy', [$client, $file]) }}" style="display:inline;margin-left:4px;">
                                            @csrf @method('DELETE')
                                            <button type="submit" style="border:0;background:none;padding:0;cursor:pointer;" title="{{ __('common.actions.delete') }}" onclick="return pnConfirm(event, @js(__('admin.confirm_delete')))">
                                                <img src="{{ asset('admin-assets/images/icons/delete.png') }}" alt="{{ '' }}" style="width:13px;height:13px;">
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td style="text-align:center;">{{ __('admin.clients.no_files_uploaded') }}</td>
                            </tr>
                        @endforelse
                    </table>
                    <ul>
                        <li>
                            <button type="button" class="whmcs-link-btn" onclick="var f=document.getElementById('addfileform');if(f){f.style.display=f.style.display==='none'?'block':'none';}">
                                <img src="{{ asset('admin-assets/images/icons/add.png') }}" alt="{{ '' }}">
                                {{ __('admin.clients.add_file') }}
                            </button>
                        </li>
                    </ul>
                    <div id="addfileform" style="display:none;margin-top:6px;">
                        <form method="POST" action="{{ route('admin.clients.files.store', $client) }}" enctype="multipart/form-data">
                            @csrf
                            <table class="clientssummarystats" cellspacing="0" cellpadding="2">
                                <tr>
                                    <td width="55">{{ __('admin.clients.file_title') }}</td>
                                    <td><input type="text" name="title" class="form-control" style="width:95%;height:26px;font-size:12px;" required></td>
                                </tr>
                                <tr>
                                    <td>{{ __('admin.clients.file_filename') }}</td>
                                    <td><input type="file" name="file" style="width:95%;font-size:11px;" required></td>
                                </tr>
                                <tr>
                                    <td></td>
                                    <td>
                                        <label style="font-size:11px;display:inline-flex;align-items:center;gap:4px;margin:0;font-weight:400;">
                                            <input type="checkbox" name="admin_only" value="1"> {{ __('admin.clients.file_admin_only') }}
                                        </label>
                                        <button type="submit" class="btn btn-default btn-xs" style="margin-left:8px;">{{ __('common.actions.submit') }}</button>
                                    </td>
                                </tr>
                            </table>
                        </form>
                    </div>
                </div>

                <div class="clientssummarybox">
                    <div class="title">{{ __('admin.clients.recent_emails_heading') }}</div>
                    <table class="clientssummarystats" cellspacing="0" cellpadding="2">
                        @forelse($recentEmails as $em)
                            <tr @if($loop->even) class="altrow" @endif>
                                <td style="text-align:center;">
                                    {{ $em->date?->format('d/m/Y H:i') }} -
                                    <a href="{{ route('admin.clients.show', ['client' => $client, 'tab' => 'emails']) }}"
                                       onclick="openWhmcsEmailModal(@js($em->subject), @js($em->date?->format('d/m/Y H:i')), @js($em->to), @js($em->message)); return false;">
                                        {{ $em->subject }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td style="text-align:center;">{{ __('admin.clients.no_emails_sent') }}</td>
                            </tr>
                        @endforelse
                    </table>
                </div>
            </div>

            {{-- Column 4: Other Actions, Send Email, Admin Notes --}}
            <div>
                <div class="clientssummarybox">
                    <div class="title">{{ __('admin.clients.other_actions_heading') }}</div>
                    <ul>
                        <li>
                            <a href="{{ route('admin.projects.index', ['search' => $client->email]) }}">
                                <img src="{{ asset('admin-assets/images/icons/todolist.png') }}" alt="{{ '' }}">
                                {{ __('admin.clients.view_projects') }}
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.reports.show', ['slug' => 'client-statement', 'client_id' => $client->id]) }}">
                                <img src="{{ asset('admin-assets/images/icons/reports.png') }}" alt="{{ '' }}">
                                {{ __('admin.clients.view_account_statement') }}
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.tickets.create', ['client' => $client->id]) }}">
                                <img src="{{ asset('admin-assets/images/icons/ticketsopen.png') }}" alt="{{ '' }}">
                                {{ __('admin.clients.open_new_support_ticket') }}
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.clients.show', ['client' => $client, 'tab' => 'tickets']) }}">
                                <img src="{{ asset('admin-assets/images/icons/ticketsother.png') }}" alt="{{ '' }}">
                                {{ __('admin.clients.view_all_support_tickets') }}
                            </a>
                        </li>
                        <li>
                            @if($affiliate)
                                <a href="{{ route('admin.affiliates.show', $affiliate) }}">
                                    <img src="{{ asset('admin-assets/images/icons/affiliates.png') }}" alt="{{ '' }}">
                                    {{ __('admin.clients.view_affiliate') }}
                                </a>
                            @else
                                <form method="POST" action="{{ route('admin.clients.activate-affiliate', $client) }}">
                                    @csrf
                                    <button type="submit" class="whmcs-link-btn">
                                        <img src="{{ asset('admin-assets/images/icons/affiliates.png') }}" alt="{{ '' }}">
                                        {{ __('admin.clients.activate_as_affiliate') }}
                                    </button>
                                </form>
                            @endif
                        </li>
                        <li>
                            <button type="button" class="whmcs-link-btn" onclick="openWhmcsSummaryModal('modalMergeClients')">
                                <img src="{{ asset('admin-assets/images/icons/clients.png') }}" alt="{{ '' }}">
                                {{ __('admin.clients.merge_clients_accounts') }}
                            </button>
                        </li>
                        <li>
                            <form method="POST" action="{{ route('admin.clients.close', $client) }}">
                                @csrf
                                <button type="submit" class="whmcs-link-btn" style="color:#000;" onclick="return pnConfirm(event, @js(__('admin.clients.close_client_confirm')))">
                                    <img src="{{ asset('admin-assets/images/icons/delete.png') }}" alt="{{ '' }}">
                                    {{ __('admin.clients.close_clients_account') }}
                                </button>
                            </form>
                        </li>
                        <li>
                            <form method="POST" action="{{ route('admin.clients.destroy', $client) }}" onsubmit="return pnConfirm(event, @js(__('admin.clients.confirm_delete')))">
                                @csrf @method('DELETE')
                                <button type="submit" class="whmcs-link-btn" style="color:#cc0000;">
                                    <img src="{{ asset('admin-assets/images/icons/delete.png') }}" alt="{{ '' }}">
                                    {{ __('admin.clients.delete_clients_account') }}
                                </button>
                            </form>
                        </li>
                        <li>
                            <form method="POST" action="{{ route('admin.clients.personal-data', $client) }}" title="{{ __('admin.clients.personal_data_hint') }}">
                                @csrf
                                <button type="submit" class="whmcs-link-btn">
                                    <img src="{{ asset('admin-assets/images/icons/csvexports.png') }}" alt="{{ '' }}">
                                    {{ __('admin.clients.export_client_data') }}
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>

                <div class="clientssummarybox">
                    <div class="title">{{ __('admin.clients.send_email_heading') }}</div>
                    <form method="POST" action="{{ route('admin.clients.send-email', $client) }}">
                        @csrf
                        <div style="display:flex;align-items:center;justify-content:center;gap:6px;">
                            <select name="template_id" class="form-control" style="max-width:170px;height:29px;font-size:12px;padding:2px 6px;">
                                <option value="new">{{ __('admin.clients.new_message') }}</option>
                                @foreach($emailTemplates as $tpl)
                                    <option value="{{ $tpl->id }}">{{ $tpl->name }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="btn btn-default btn-sm">{{ __('admin.clients.go') }}</button>
                        </div>
                    </form>
                </div>

                <div class="clientssummarybox">
                    <div class="title">{{ __('admin.clients.admin_notes') }}</div>
                    <form method="POST" action="{{ route('admin.clients.admin-notes', $client) }}">
                        @csrf
                        <div style="text-align:center;">
                            <textarea name="notes" rows="5" class="form-control" style="font-size:12px;resize:vertical;margin-bottom:8px;">{{ $client->notes }}</textarea>
                            <button type="submit" class="btn btn-default btn-sm">{{ __('common.actions.submit') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Status Filter Toggle --}}
        <div class="whmcs-status-filter-row">
            <button type="button" id="btnStatusEnabled" class="whmcs-status-filter-btn" onclick="toggleWhmcsStatusFilterPanel()">
                {{ __('admin.clients.status_filter') }}: <span id="statusFilterStateLabel">{{ 'Off' }}</span>
            </button>
        </div>
        <div id="whmcsStatusFilterPanel" class="whmcs-status-filter-panel">
            <label style="display:flex;align-items:center;gap:6px;margin-bottom:6px;font-weight:700;cursor:pointer;">
                <input type="checkbox" id="statusFilterCheckAll" checked onchange="toggleAllStatusFilter(this.checked)"> {{ __('admin.clients.check_all') }}
            </label>
            <div style="border-top:1px solid #eee;border-bottom:1px solid #eee;padding:4px 0;margin-bottom:6px;">
                @foreach(['pending', 'active', 'completed', 'suspended', 'terminated', 'cancelled', 'fraud'] as $stOpt)
                <label style="display:flex;align-items:center;gap:6px;margin:2px 0;font-weight:400;cursor:pointer;">
                    <input type="checkbox" class="status-filter-cb" value="{{ $stOpt }}" checked> {{ status_label($stOpt) }}
                </label>
                @endforeach
            </div>
            <div style="text-align:right;">
                <button type="button" class="btn btn-primary btn-xs" onclick="applyWhmcsStatusFilter()">{{ __('common.actions.apply') }}</button>
            </div>
        </div>

        {{-- Bottom 4 Summary Tables + With Selected + Bulk Actions --}}
        <form method="POST" action="{{ route('admin.clients.bulk-action', $client) }}" id="frmSummaryMassAction">
            @csrf

            {{-- 1. Products/Services --}}
            <div class="whmcs-dt-card" data-dt-table="summaryServices">
                <div class="whmcs-dt-card-title">{{ __('admin.clients.products_services_heading') }}</div>
                <table id="summaryServices" class="whmcs-dt-table">
                    <thead>
                        <tr>
                            <th class="no-sort" style="width:26px;text-align:center;"><input type="checkbox" onchange="toggleSummaryGroupChecks('.checkprods', this.checked)"></th>
                            <th style="width:65px;" onclick="sortWhmcsDt('summaryServices', 1)">{{ __('common.table.id') }} <span class="sort-ind">&varr;</span></th>
                            <th onclick="sortWhmcsDt('summaryServices', 2)">{{ __('admin.clients.product_service_label') }} <span class="sort-ind">&varr;</span></th>
                            <th onclick="sortWhmcsDt('summaryServices', 3)">{{ __('common.table.amount') }} <span class="sort-ind">&varr;</span></th>
                            <th onclick="sortWhmcsDt('summaryServices', 4)">{{ __('admin.clients.billing_cycle') }} <span class="sort-ind">&varr;</span></th>
                            <th onclick="sortWhmcsDt('summaryServices', 5)">{{ __('admin.clients.signup_date_label') }} <span class="sort-ind">&varr;</span></th>
                            <th onclick="sortWhmcsDt('summaryServices', 6)">{{ __('admin.clients.next_due_date') }} <span class="sort-ind">&varr;</span></th>
                            <th onclick="sortWhmcsDt('summaryServices', 7)">{{ __('common.table.status') }} <span class="sort-ind">&varr;</span></th>
                            <th class="no-sort" style="width:28px;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($summaryServices as $svc)
                        <tr data-status="{{ strtolower((string) $svc->status) }}">
                            <td style="text-align:center;"><input type="checkbox" name="selproducts[]" value="{{ $svc->id }}" class="checkprods"></td>
                            <td><a href="{{ route('admin.services.show', $svc) }}">{{ $svc->id }}</a></td>
                            <td>
                                <a href="{{ route('admin.services.show', $svc) }}">{{ $svc->product?->name ?? $svc->whmcs_product_name ?? '-' }}</a>
                                @if($svc->domain) - <a href="http://{{ $svc->domain }}" target="_blank" rel="noopener">{{ $svc->domain }}</a>@endif
                            </td>
                            <td>{{ $fmtMoney($svc->amount) }}</td>
                            <td>{{ cycle_label($svc->billing_cycle) }}</td>
                            <td>{{ $svc->registration_date?->format('d/m/Y') ?? $svc->created_at?->format('d/m/Y') ?? '-' }}</td>
                            <td>{{ $svc->next_due_date?->format('d/m/Y') ?? '-' }}</td>
                            <td><span class="whmcs-status {{ strtolower((string) $svc->status) }}">{{ status_label($svc->status) }}</span></td>
                            <td style="text-align:center;"><a href="{{ route('admin.services.show', $svc) }}" title="{{ __('common.actions.edit') }}"><i class="fas fa-edit" style="color:#1a4d80;" aria-hidden="true"></i></a></td>
                        </tr>
                        @endforeach
                        <tr class="dt-empty-row" style="{{ $summaryServices->isEmpty() ? '' : 'display:none;' }}">
                            <td colspan="9" style="text-align:center;color:#555;padding:8px;">{{ __('admin.clients.no_records_found') }}</td>
                        </tr>
                    </tbody>
                </table>
                <div class="whmcs-dt-footer">
                    <div>
                        {{ __('admin.clients.show_entries') }}
                        <select onchange="setWhmcsDtPageSize('summaryServices', this.value)">
                            <option value="10" selected>10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                        </select>
                        {{ __('admin.clients.entries') }}
                    </div>
                    <div class="dt-info-label"></div>
                    <div class="whmcs-dt-pager">
                        <button type="button" class="dt-prev" onclick="moveWhmcsDtPage('summaryServices', -1)">{{ __('admin.clients.previous') }}</button>
                        <button type="button" class="dt-next" onclick="moveWhmcsDtPage('summaryServices', 1)">{{ __('admin.clients.next') }}</button>
                    </div>
                </div>
            </div>

            {{-- 2. Addons --}}
            <div class="whmcs-dt-card" data-dt-table="summaryAddons">
                <div class="whmcs-dt-card-title">{{ __('admin.clients.addons_heading') }}</div>
                <table id="summaryAddons" class="whmcs-dt-table">
                    <thead>
                        <tr>
                            <th class="no-sort" style="width:26px;text-align:center;"><input type="checkbox" onchange="toggleSummaryGroupChecks('.checkaddons', this.checked)"></th>
                            <th style="width:65px;" onclick="sortWhmcsDt('summaryAddons', 1)">{{ __('common.table.id') }} <span class="sort-ind">&varr;</span></th>
                            <th onclick="sortWhmcsDt('summaryAddons', 2)">{{ __('common.table.name') }} <span class="sort-ind">&varr;</span></th>
                            <th onclick="sortWhmcsDt('summaryAddons', 3)">{{ __('common.table.amount') }} <span class="sort-ind">&varr;</span></th>
                            <th onclick="sortWhmcsDt('summaryAddons', 4)">{{ __('admin.clients.billing_cycle') }} <span class="sort-ind">&varr;</span></th>
                            <th onclick="sortWhmcsDt('summaryAddons', 5)">{{ __('admin.clients.signup_date_label') }} <span class="sort-ind">&varr;</span></th>
                            <th onclick="sortWhmcsDt('summaryAddons', 6)">{{ __('admin.clients.next_due_date') }} <span class="sort-ind">&varr;</span></th>
                            <th onclick="sortWhmcsDt('summaryAddons', 7)">{{ __('common.table.status') }} <span class="sort-ind">&varr;</span></th>
                            <th class="no-sort" style="width:28px;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($summaryAddons as $addonRow)
                        <tr data-status="{{ strtolower((string) $addonRow->status) }}">
                            <td style="text-align:center;"><input type="checkbox" name="seladdons[]" value="{{ $addonRow->id }}" class="checkaddons"></td>
                            <td><a href="{{ route('admin.services.show', $addonRow->service_id) }}">{{ $addonRow->id }}</a></td>
                            <td>{{ $addonRow->label() }}@if($addonRow->service?->product) - {{ $addonRow->service->product->name }}@endif</td>
                            <td>{{ $fmtMoney($addonRow->amount) }}</td>
                            <td>{{ cycle_label($addonRow->billing_cycle) }}</td>
                            <td>{{ $addonRow->created_at?->format('d/m/Y') ?? '-' }}</td>
                            <td>{{ $addonRow->next_due_date?->format('d/m/Y') ?? '-' }}</td>
                            <td><span class="whmcs-status {{ strtolower((string) $addonRow->status) }}">{{ status_label($addonRow->status) }}</span></td>
                            <td style="text-align:center;"><a href="{{ route('admin.services.show', $addonRow->service_id) }}" title="{{ __('common.actions.edit') }}"><i class="fas fa-edit" style="color:#1a4d80;" aria-hidden="true"></i></a></td>
                        </tr>
                        @endforeach
                        <tr class="dt-empty-row" style="{{ $summaryAddons->isEmpty() ? '' : 'display:none;' }}">
                            <td colspan="9" style="text-align:center;color:#555;padding:8px;">{{ __('admin.clients.no_records_found') }}</td>
                        </tr>
                    </tbody>
                </table>
                <div class="whmcs-dt-footer">
                    <div>
                        {{ __('admin.clients.show_entries') }}
                        <select onchange="setWhmcsDtPageSize('summaryAddons', this.value)">
                            <option value="10" selected>10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                        </select>
                        {{ __('admin.clients.entries') }}
                    </div>
                    <div class="dt-info-label"></div>
                    <div class="whmcs-dt-pager">
                        <button type="button" class="dt-prev" onclick="moveWhmcsDtPage('summaryAddons', -1)">{{ __('admin.clients.previous') }}</button>
                        <button type="button" class="dt-next" onclick="moveWhmcsDtPage('summaryAddons', 1)">{{ __('admin.clients.next') }}</button>
                    </div>
                </div>
            </div>

            {{-- 3. Domains --}}
            <div class="whmcs-dt-card" data-dt-table="summaryDomains">
                <div class="whmcs-dt-card-title">{{ __('admin.clients.domains') }}</div>
                <table id="summaryDomains" class="whmcs-dt-table">
                    <thead>
                        <tr>
                            <th class="no-sort" style="width:26px;text-align:center;"><input type="checkbox" onchange="toggleSummaryGroupChecks('.checkdomains', this.checked)"></th>
                            <th style="width:65px;" onclick="sortWhmcsDt('summaryDomains', 1)">{{ __('common.table.id') }} <span class="sort-ind">&varr;</span></th>
                            <th onclick="sortWhmcsDt('summaryDomains', 2)">{{ __('common.table.domain') }} <span class="sort-ind">&varr;</span></th>
                            <th onclick="sortWhmcsDt('summaryDomains', 3)">{{ __('admin.clients.registrar') }} <span class="sort-ind">&varr;</span></th>
                            <th onclick="sortWhmcsDt('summaryDomains', 4)">{{ __('admin.clients.registration_date') }} <span class="sort-ind">&varr;</span></th>
                            <th onclick="sortWhmcsDt('summaryDomains', 5)">{{ __('admin.clients.next_due_date') }} <span class="sort-ind">&varr;</span></th>
                            <th onclick="sortWhmcsDt('summaryDomains', 6)">{{ __('admin.clients.expiry_date') }} <span class="sort-ind">&varr;</span></th>
                            <th onclick="sortWhmcsDt('summaryDomains', 7)">{{ __('common.table.status') }} <span class="sort-ind">&varr;</span></th>
                            <th class="no-sort" style="width:28px;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($summaryDomains as $domRow)
                        <tr data-status="{{ strtolower((string) $domRow->status) }}">
                            <td style="text-align:center;"><input type="checkbox" name="seldomains[]" value="{{ $domRow->id }}" class="checkdomains"></td>
                            <td><a href="{{ route('admin.domains.show', $domRow) }}">{{ $domRow->id }}</a></td>
                            <td><a href="{{ route('admin.domains.show', $domRow) }}">{{ $domRow->domain }}</a></td>
                            <td>{{ $domRow->registrar ?: '-' }}</td>
                            <td>{{ $domRow->registration_date?->format('d/m/Y') ?? '-' }}</td>
                            <td>{{ $domRow->next_due_date?->format('d/m/Y') ?? '-' }}</td>
                            <td>{{ $domRow->expiry_date?->format('d/m/Y') ?? '-' }}</td>
                            <td><span class="whmcs-status {{ strtolower((string) $domRow->status) }}">{{ status_label($domRow->status) }}</span></td>
                            <td style="text-align:center;"><a href="{{ route('admin.domains.show', $domRow) }}" title="{{ __('common.actions.edit') }}"><i class="fas fa-edit" style="color:#1a4d80;" aria-hidden="true"></i></a></td>
                        </tr>
                        @endforeach
                        <tr class="dt-empty-row" style="{{ $summaryDomains->isEmpty() ? '' : 'display:none;' }}">
                            <td colspan="9" style="text-align:center;color:#555;padding:8px;">{{ __('admin.clients.no_records_found') }}</td>
                        </tr>
                    </tbody>
                </table>
                <div class="whmcs-dt-footer">
                    <div>
                        {{ __('admin.clients.show_entries') }}
                        <select onchange="setWhmcsDtPageSize('summaryDomains', this.value)">
                            <option value="10" selected>10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                        </select>
                        {{ __('admin.clients.entries') }}
                    </div>
                    <div class="dt-info-label"></div>
                    <div class="whmcs-dt-pager">
                        <button type="button" class="dt-prev" onclick="moveWhmcsDtPage('summaryDomains', -1)">{{ __('admin.clients.previous') }}</button>
                        <button type="button" class="dt-next" onclick="moveWhmcsDtPage('summaryDomains', 1)">{{ __('admin.clients.next') }}</button>
                    </div>
                </div>
            </div>

            {{-- 4. Current Quotes --}}
            <div class="whmcs-dt-card" data-dt-table="summaryQuotes">
                <div class="whmcs-dt-card-title">{{ __('admin.clients.current_quotes_heading') }}</div>
                <table id="summaryQuotes" class="whmcs-dt-table">
                    <thead>
                        <tr>
                            <th style="width:65px;" onclick="sortWhmcsDt('summaryQuotes', 0)">{{ __('common.table.id') }} <span class="sort-ind">&varr;</span></th>
                            <th onclick="sortWhmcsDt('summaryQuotes', 1)">{{ __('common.form.subject') }} <span class="sort-ind">&varr;</span></th>
                            <th onclick="sortWhmcsDt('summaryQuotes', 2)">{{ __('common.table.date') }} <span class="sort-ind">&varr;</span></th>
                            <th onclick="sortWhmcsDt('summaryQuotes', 3)">{{ __('common.table.total') }} <span class="sort-ind">&varr;</span></th>
                            <th onclick="sortWhmcsDt('summaryQuotes', 4)">{{ __('admin.clients.valid_until_date') }} <span class="sort-ind">&varr;</span></th>
                            <th onclick="sortWhmcsDt('summaryQuotes', 5)">{{ __('common.table.status') }} <span class="sort-ind">&varr;</span></th>
                            <th class="no-sort" style="width:28px;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($summaryQuotes as $qRow)
                        <tr>
                            <td><a href="{{ route('admin.quotes.show', $qRow) }}">{{ $qRow->id }}</a></td>
                            <td><a href="{{ route('admin.quotes.show', $qRow) }}">{{ $qRow->subject }}</a></td>
                            <td>{{ $qRow->date?->format('d/m/Y') ?? '-' }}</td>
                            <td>{{ $qRow->formatMoney($qRow->total) }}</td>
                            <td>{{ $qRow->valid_until?->format('d/m/Y') ?? '-' }}</td>
                            <td><span class="whmcs-status {{ strtolower((string) $qRow->status) }}">{{ status_label(strtolower((string) $qRow->status)) }}</span></td>
                            <td style="text-align:center;"><a href="{{ route('admin.quotes.show', $qRow) }}" title="{{ __('common.actions.edit') }}"><i class="fas fa-edit" style="color:#1a4d80;" aria-hidden="true"></i></a></td>
                        </tr>
                        @endforeach
                        <tr class="dt-empty-row" style="{{ $summaryQuotes->isEmpty() ? '' : 'display:none;' }}">
                            <td colspan="7" style="text-align:center;color:#555;padding:8px;">{{ __('admin.clients.no_records_found') }}</td>
                        </tr>
                    </tbody>
                </table>
                <div class="whmcs-dt-footer">
                    <div>
                        {{ __('admin.clients.show_entries') }}
                        <select onchange="setWhmcsDtPageSize('summaryQuotes', this.value)">
                            <option value="10" selected>10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                        </select>
                        {{ __('admin.clients.entries') }}
                    </div>
                    <div class="dt-info-label"></div>
                    <div class="whmcs-dt-pager">
                        <button type="button" class="dt-prev" onclick="moveWhmcsDtPage('summaryQuotes', -1)">{{ __('admin.clients.previous') }}</button>
                        <button type="button" class="dt-next" onclick="moveWhmcsDtPage('summaryQuotes', 1)">{{ __('admin.clients.next') }}</button>
                    </div>
                </div>
            </div>

            {{-- With Selected Action Row --}}
            <div class="whmcs-with-selected">
                <span>{{ __('admin.clients.with_selected') }}:</span>
                <button type="submit" name="inv" value="1" class="btn btn-default btn-sm">
                    <i class="fas fa-sync" aria-hidden="true"></i> {{ __('admin.clients.invoice_selected_items') }}
                </button>
                <button type="submit" name="del" value="1" class="btn btn-danger btn-sm" onclick="return pnConfirm(event, @js(__('admin.clients.delete_selected_confirm')))">
                    <i class="fas fa-trash-alt" aria-hidden="true"></i> {{ __('admin.clients.delete_selected_items') }}
                </button>
            </div>

            {{-- Bulk Actions Bar + Advanced Options --}}
            <div class="whmcs-bulk-bar">
                <div class="whmcs-bulk-top">
                    <div class="whmcs-bulk-controls">
                        <span class="heading">{{ __('admin.clients.bulk_actions') }}</span>
                        <select name="status">
                            <option value="">{{ __('admin.clients.set_status') }}</option>
                            <option value="pending">{{ __('common.status.pending') }}</option>
                            <option value="active">{{ __('common.status.active') }}</option>
                            <option value="completed">{{ __('common.status.completed') }}</option>
                            <option value="suspended">{{ __('common.status.suspended') }}</option>
                            <option value="terminated">{{ __('common.status.terminated') }}</option>
                            <option value="cancelled">{{ __('common.status.cancelled') }}</option>
                            <option value="fraud">{{ __('common.status.fraud') }}</option>
                        </select>
                        <select name="paymentmethod">
                            <option value="">{{ __('admin.clients.set_payment_method') }}</option>
                            @foreach($paymentMethods as $pm)
                                <option value="{{ $pm }}">{{ \payment_method_label($pm) }}</option>
                            @endforeach
                        </select>
                        <label style="display:inline-flex;align-items:center;gap:5px;margin:0;font-weight:400;cursor:pointer;">
                            <input type="checkbox" name="overideautosuspend" value="1">
                            {{ __('admin.clients.do_not_suspend_until') }}
                        </label>
                        <input type="date" name="overidesuspenduntil">
                    </div>
                    <div style="display:flex;align-items:center;gap:8px;">
                        <button type="button" class="btn btn-link btn-sm" onclick="var a=document.getElementById('bulkUpdateAdvancedOptions');if(a){a.style.display=a.style.display==='block'?'none':'block';}">
                            {{ __('admin.clients.show_advanced_options') }}
                        </button>
                        <button type="submit" name="massupdate" value="1" class="btn btn-default btn-sm">{{ __('common.actions.apply') }}</button>
                    </div>
                </div>

                <div id="bulkUpdateAdvancedOptions" class="whmcs-bulk-adv">
                    <table class="form" width="100%" border="0" cellspacing="2" cellpadding="3">
                        <tr>
                            <td width="15%" class="fieldlabel">{{ __('admin.clients.first_payment_amount') }}</td>
                            <td width="35%" class="fieldarea"><input type="text" name="firstpaymentamount" class="form-control input-200"></td>
                            <td width="15%" class="fieldlabel">{{ __('admin.clients.recurring_amount') }}</td>
                            <td width="35%" class="fieldarea"><input type="text" name="recurringamount" class="form-control input-200"></td>
                        </tr>
                        <tr>
                            <td class="fieldlabel">{{ __('admin.clients.next_due_date') }}</td>
                            <td class="fieldarea">
                                <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                                    <input type="date" name="nextduedate" class="form-control input-150">
                                    <label style="display:inline-flex;align-items:center;gap:5px;margin:0;font-weight:400;">
                                        <input type="checkbox" name="proratabill" value="1"> {{ __('admin.clients.create_prorata_invoice') }}
                                    </label>
                                </div>
                            </td>
                            <td class="fieldlabel">{{ __('admin.clients.billing_cycle') }}</td>
                            <td class="fieldarea">
                                <select name="billingcycle" class="form-control input-200">
                                    <option value="">{{ __('admin.clients.no_change') }}</option>
                                    <option value="Free Account">{{ __('common.billing.free') }}</option>
                                    <option value="One Time">{{ __('common.billing.one_time') }}</option>
                                    <option value="Monthly">{{ __('common.billing.monthly') }}</option>
                                    <option value="Quarterly">{{ __('common.billing.quarterly') }}</option>
                                    <option value="Semi-Annually">{{ __('common.billing.semi_annually') }}</option>
                                    <option value="Annually">{{ __('common.billing.annually') }}</option>
                                    <option value="Biennially">{{ __('common.billing.biennially') }}</option>
                                    <option value="Triennially">{{ __('common.billing.triennially') }}</option>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <td class="fieldlabel">{{ __('admin.clients.module_commands') }}</td>
                            <td class="fieldarea" colspan="3">
                                <div style="display:flex;flex-wrap:wrap;gap:6px;">
                                    <button type="submit" name="masscreate" value="1" class="btn btn-default btn-sm">{{ __('common.actions.create') }}</button>
                                    <button type="submit" name="masssuspend" value="1" class="btn btn-default btn-sm">{{ __('common.status.suspended') === 'common.status.suspended' ? 'Suspend' : __('admin.addons.service_suspend') }}</button>
                                    <button type="submit" name="massunsuspend" value="1" class="btn btn-default btn-sm">{{ __('admin.addons.service_resume') === 'Resume' ? 'Unsuspend' : __('admin.addons.service_resume') }}</button>
                                    <button type="submit" name="massterminate" value="1" class="btn btn-default btn-sm">{{ __('common.status.terminated') }}</button>
                                    <button type="submit" name="masschangepackage" value="1" class="btn btn-default btn-sm">{{ __('admin.clients.change_package') }}</button>
                                    <button type="submit" name="masschangepassword" value="1" class="btn btn-default btn-sm">{{ __('admin.clients.change_password') }}</button>
                                </div>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </form>

        {{-- Modals for Create Add Funds Invoice, Generate Due Invoices, Merge Clients, Email Preview --}}
        <div class="whmcs-modal-backdrop" id="modalAddFunds" onclick="if(event.target===this) closeWhmcsSummaryModal('modalAddFunds')">
            <form method="POST" action="{{ route('admin.clients.add-funds-invoice', $client) }}" class="whmcs-modal-dialog">
                @csrf
                <div class="whmcs-modal-hdr">
                    <span>{{ __('admin.clients.create_add_funds_invoice') }}</span>
                    <button type="button" onclick="closeWhmcsSummaryModal('modalAddFunds')" style="background:none;border:0;color:#fff;font-size:18px;cursor:pointer;">&times;</button>
                </div>
                <div class="whmcs-modal-body">
                    <p style="margin:0 0 10px;">{{ __('admin.clients.add_funds_amount_hint') }}</p>
                    <table class="form" width="100%">
                        <tr>
                            <td class="fieldlabel" width="35%">{{ __('common.form.amount') }}</td>
                            <td class="fieldarea"><input type="number" step="0.01" min="0.01" name="amount" required class="form-control input-150"></td>
                        </tr>
                    </table>
                </div>
                <div class="whmcs-modal-ftr">
                    <button type="button" class="btn btn-default btn-sm" onclick="closeWhmcsSummaryModal('modalAddFunds')">{{ __('common.actions.cancel') }}</button>
                    <button type="submit" class="btn btn-primary btn-sm">{{ __('common.actions.submit') }}</button>
                </div>
            </form>
        </div>

        <div class="whmcs-modal-backdrop" id="modalGenerateInvoices" onclick="if(event.target===this) closeWhmcsSummaryModal('modalGenerateInvoices')">
            <form method="POST" action="{{ route('admin.clients.generate-due-invoices', $client) }}" class="whmcs-modal-dialog">
                @csrf
                <div class="whmcs-modal-hdr">
                    <span>{{ __('admin.clients.generate_due_invoices') }}</span>
                    <button type="button" onclick="closeWhmcsSummaryModal('modalGenerateInvoices')" style="background:none;border:0;color:#fff;font-size:18px;cursor:pointer;">&times;</button>
                </div>
                <div class="whmcs-modal-body">
                    <p style="margin:0;">{{ __('admin.clients.generate_due_confirm') }}</p>
                </div>
                <div class="whmcs-modal-ftr">
                    <button type="button" class="btn btn-default btn-sm" onclick="closeWhmcsSummaryModal('modalGenerateInvoices')">{{ __('common.actions.cancel') }}</button>
                    <button type="submit" class="btn btn-primary btn-sm">{{ __('common.actions.confirm') }}</button>
                </div>
            </form>
        </div>

        <div class="whmcs-modal-backdrop" id="modalMergeClients" onclick="if(event.target===this) closeWhmcsSummaryModal('modalMergeClients')">
            <form method="POST" action="{{ route('admin.clients.merge', $client) }}" class="whmcs-modal-dialog">
                @csrf
                <div class="whmcs-modal-hdr">
                    <span>{{ __('admin.clients.merge_clients_accounts') }}</span>
                    <button type="button" onclick="closeWhmcsSummaryModal('modalMergeClients')" style="background:none;border:0;color:#fff;font-size:18px;cursor:pointer;">&times;</button>
                </div>
                <div class="whmcs-modal-body">
                    <table class="form" width="100%">
                        <tr>
                            <td class="fieldlabel" width="35%">{{ __('admin.clients.merge_client_select') }}</td>
                            <td class="fieldarea">
                                <select name="other_client_id" class="form-control" required>
                                    @foreach(($switcherClients ?? collect())->where('id', '!=', $client->id) as $oc)
                                        <option value="{{ $oc->id }}">#{{ $oc->id }} - {{ $oc->first_name }} {{ $oc->last_name }} ({{ $oc->email }})</option>
                                    @endforeach
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <td class="fieldlabel">{{ __('common.table.type') }}</td>
                            <td class="fieldarea">
                                <label style="display:block;font-weight:400;margin-bottom:4px;">
                                    <input type="radio" name="direction" value="from_other" checked> {{ __('admin.clients.merge_direction_from_other', ['id' => $client->id]) }}
                                </label>
                                <label style="display:block;font-weight:400;">
                                    <input type="radio" name="direction" value="into_other"> {{ __('admin.clients.merge_direction_into_other', ['id' => $client->id]) }}
                                </label>
                            </td>
                        </tr>
                    </table>
                </div>
                <div class="whmcs-modal-ftr">
                    <button type="button" class="btn btn-default btn-sm" onclick="closeWhmcsSummaryModal('modalMergeClients')">{{ __('common.actions.cancel') }}</button>
                    <button type="submit" class="btn btn-primary btn-sm">{{ __('admin.clients.merge_submit') }}</button>
                </div>
            </form>
        </div>

        <div class="whmcs-modal-backdrop" id="modalEmailPreview" onclick="if(event.target===this) closeWhmcsSummaryModal('modalEmailPreview')">
            <div class="whmcs-modal-dialog" style="width:620px;">
                <div class="whmcs-modal-hdr">
                    <span id="emailModalSubject">{{ __('admin.clients.view_email_message') }}</span>
                    <button type="button" onclick="closeWhmcsSummaryModal('modalEmailPreview')" style="background:none;border:0;color:#fff;font-size:18px;cursor:pointer;">&times;</button>
                </div>
                <div class="whmcs-modal-body">
                    <div id="emailModalMeta" style="font-size:12px;color:#666;margin-bottom:10px;border-bottom:1px solid #eee;padding-bottom:6px;"></div>
                    <div id="emailModalBody" style="max-height:360px;overflow-y:auto;white-space:pre-wrap;font-size:12.5px;"></div>
                </div>
                <div class="whmcs-modal-ftr">
                    <button type="button" class="btn btn-default btn-sm" onclick="closeWhmcsSummaryModal('modalEmailPreview')">{{ __('common.actions.close') }}</button>
                </div>
            </div>
        </div>

        @elseif($tab === 'users')

        <div class="context-btn-container" style="justify-content:flex-start;">
            <button type="button" class="btn btn-default btn-sm" onclick="document.getElementById('modal-associate-user').classList.add('open');">
                <i class="fas fa-plus" aria-hidden="true"></i> {{ __('admin.clients.associate_user') }}
            </button>
        </div>

        @if($errors->has('email'))
        <div class="alert alert-danger" style="font-size:13px;">{{ $errors->first('email') }}</div>
        @endif

        <div class="tablebg">
            <table class="datatable" width="100%" border="0" cellspacing="1" cellpadding="3">
                <thead>
                    <tr>
                        <th class="text-left">{{ __('admin.clients.name_email_address') }}</th>
                        <th>{{ __('admin.clients.last_login_time') }}</th>
                        <th>{{ __('common.table.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($clientUsers as $usr)
                    <tr>
                        <td>
                            <span style="font-weight:600;">{{ $usr->full_name }}</span>
                            @if($usr->pivot?->owner)
                                <span class="whmcs-user-owner">Owner</span>
                            @endif
                            <div style="font-size:12px;color:#555;">{{ $usr->email }}</div>
                        </td>
                        <td>{{ $usr->last_login?->format('d/m/Y H:i') ?? '-' }}</td>
                        <td>
                            <div class="whmcs-user-actions">
                                <button type="button" class="btn btn-default btn-sm" onclick="openManageUser({{ $usr->id }}, @js($usr->full_name), @js($usr->email))">{{ __('admin.clients.manage_user') }}</button>
                                @unless($usr->pivot?->owner)
                                <form method="POST" action="{{ route('admin.clients.users.destroy', [$client, $usr]) }}" style="display:inline;" onsubmit="return pnConfirm(event, @js(__('admin.confirm_delete')));">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">{{ __('admin.clients.remove') }}</button>
                                </form>
                                @endunless
                                <span class="whmcs-user-menu-wrap">
                                    <button type="button" class="btn btn-danger btn-sm whmcs-user-menu-toggle" aria-haspopup="true" aria-expanded="false" aria-label="More actions" onclick="toggleUserMenu(event, this)"><i class="fas fa-caret-down" aria-hidden="true"></i></button>
                                    <ul class="whmcs-user-menu">
                                        <li>
                                            <form method="POST" action="{{ route('admin.clients.users.reset-password', [$client, $usr]) }}">
                                                @csrf
                                                <button type="submit">{{ __('admin.clients.send_password_reset_email') }}</button>
                                            </form>
                                        </li>
                                        <li>
                                            <button type="button" onclick="closeAllUserMenus(); openManageUser({{ $usr->id }}, @js($usr->full_name), @js($usr->email))">{{ __('admin.clients.change_password') }}</button>
                                        </li>
                                    </ul>
                                </span>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" style="text-align:center;color:#777;padding:18px;">{{ __('admin.clients.no_additional_users') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="whmcs-modal-backdrop" id="modal-associate-user" onclick="if(event.target===this) closeWhmcsSummaryModal('modal-associate-user')">
            <form method="POST" action="{{ route('admin.clients.users.store', $client) }}" class="whmcs-modal-dialog">
                @csrf
                <div class="whmcs-modal-hdr">
                    <strong>{{ __('admin.clients.associate_user') }}</strong>
                    <button type="button" class="whmcs-modal-close" onclick="closeWhmcsSummaryModal('modal-associate-user')" aria-label="Close">&times;</button>
                </div>
                <div class="whmcs-modal-body">
                    <table class="form" width="100%">
                        <tr>
                            <td class="fieldlabel" style="width:35%;">{{ __('common.form.email') }}</td>
                            <td class="fieldarea"><input type="email" name="email" class="form-control" value="{{ old('email') }}" required></td>
                        </tr>
                    </table>
                </div>
                <div class="whmcs-modal-ftr">
                    <button type="button" class="btn btn-default btn-sm" onclick="closeWhmcsSummaryModal('modal-associate-user')">{{ __('common.actions.cancel') }}</button>
                    <button type="submit" class="btn btn-primary btn-sm">{{ __('admin.clients.associate_user') }}</button>
                </div>
            </form>
        </div>

        <div class="whmcs-modal-backdrop" id="modal-manage-user" onclick="if(event.target===this) closeWhmcsSummaryModal('modal-manage-user')">
            <form method="POST" action="" id="manageUserForm" class="whmcs-modal-dialog">
                @csrf
                <div class="whmcs-modal-hdr">
                    <strong>{{ __('admin.clients.manage_user') }} &mdash; <span id="manageUserName"></span></strong>
                    <button type="button" class="whmcs-modal-close" onclick="closeWhmcsSummaryModal('modal-manage-user')" aria-label="Close">&times;</button>
                </div>
                <div class="whmcs-modal-body">
                    <div id="manageUserEmail" style="font-size:12px;color:#666;margin-bottom:10px;"></div>
                    <table class="form" width="100%">
                        <tr>
                            <td class="fieldlabel" style="width:45%;">{{ __('admin.clients.new_password') }}</td>
                            <td class="fieldarea"><input type="password" name="password" class="form-control" autocomplete="new-password" required></td>
                        </tr>
                        <tr>
                            <td class="fieldlabel">{{ __('admin.clients.confirm_new_password') }}</td>
                            <td class="fieldarea"><input type="password" name="password_confirmation" class="form-control" autocomplete="new-password" required></td>
                        </tr>
                    </table>
                </div>
                <div class="whmcs-modal-ftr">
                    <button type="button" class="btn btn-default btn-sm" onclick="closeWhmcsSummaryModal('modal-manage-user')">{{ __('common.actions.cancel') }}</button>
                    <button type="submit" class="btn btn-primary btn-sm">{{ __('admin.clients.save_changes') }}</button>
                </div>
            </form>
        </div>

        @elseif($tab === 'contacts')
        @php
            $ct = $editingContact;
            $ctVal = fn (string $field, $default = '') => old($field, $ct?->{$field} ?? $default);
            $ctCountry = strtoupper((string) $ctVal('country', $client->country ?: 'BD'));
            $notify = [
                'general_emails' => __('admin.clients.email_pref_general'),
                'invoice_emails' => __('admin.clients.email_pref_invoice'),
                'support_emails' => __('admin.clients.email_pref_support'),
                'product_emails' => __('admin.clients.email_pref_product'),
                'domain_emails' => __('admin.clients.email_pref_domain'),
            ];
            $ctPhonePrefix = trim((string) $ctVal('phone_prefix'));
            $ctPhoneNumber = (string) $ctVal('phone_number');
        @endphp

        <div class="context-btn-container" style="justify-content:flex-start;gap:8px;">
            <label for="contactSelect" style="margin:0;font-weight:400;">{{ __('admin.clients.contacts_label') }}</label>
            <select id="contactSelect" class="form-control select-inline" style="width:240px;" data-base="{{ route('admin.clients.show', $client) }}" data-add="{{ route('admin.clients.show', ['client' => $client, 'tab' => 'contacts']) }}"
                    onchange="window.location = this.value ? this.dataset.base + '?tab=contacts&contact=' + this.value : this.dataset.add;">
                <option value="">{{ __('admin.clients.add_new_contact') }}</option>
                @foreach($contacts as $ctRow)
                <option value="{{ $ctRow->id }}" @selected($ct?->id === $ctRow->id)>{{ $ctRow->full_name }} - {{ $ctRow->email }}</option>
                @endforeach
            </select>
        </div>

        @if($errors->any())
        <div class="alert alert-danger" style="font-size:13px;">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ $ct ? route('admin.clients.contacts.update', [$client, $ct]) : route('admin.clients.contacts.store', $client) }}" id="add">
            @csrf
            @if($ct)
                @method('PUT')
            @endif
            <table class="form" width="100%" border="0" cellspacing="2" cellpadding="3">
                <tr>
                    <td width="15%" class="fieldlabel">{{ __('common.form.first_name') }}</td>
                    <td width="35%" class="fieldarea"><input type="text" name="first_name" value="{{ $ctVal('first_name') }}" required class="form-control input-250"></td>
                    <td width="15%" class="fieldlabel">{{ __('common.form.address1') }}</td>
                    <td width="35%" class="fieldarea"><input type="text" name="address1" value="{{ $ctVal('address1') }}" class="form-control input-300"></td>
                </tr>
                <tr>
                    <td class="fieldlabel">{{ __('common.form.last_name') }}</td>
                    <td class="fieldarea"><input type="text" name="last_name" value="{{ $ctVal('last_name') }}" required class="form-control input-250"></td>
                    <td class="fieldlabel">{{ __('common.form.address2') }}</td>
                    <td class="fieldarea">
                        <input type="text" name="address2" value="{{ $ctVal('address2') }}" class="form-control input-300">
                        <span style="font-size:11px;color:#999;">{{ __('admin.clients.optional_label') }}</span>
                    </td>
                </tr>
                <tr>
                    <td class="fieldlabel">{{ __('common.form.company_name') }}</td>
                    <td class="fieldarea">
                        <input type="text" name="company_name" value="{{ $ctVal('company_name') }}" class="form-control input-250">
                        <span style="font-size:11px;color:#999;">{{ __('admin.clients.optional_label') }}</span>
                    </td>
                    <td class="fieldlabel">{{ __('common.form.city') }}</td>
                    <td class="fieldarea"><input type="text" name="city" value="{{ $ctVal('city') }}" class="form-control input-250"></td>
                </tr>
                <tr>
                    <td class="fieldlabel">{{ __('common.form.email') }}</td>
                    <td class="fieldarea"><input type="email" name="email" value="{{ $ctVal('email') }}" required class="form-control input-250"></td>
                    <td class="fieldlabel">{{ __('common.form.state') }}</td>
                    <td class="fieldarea"><input type="text" name="state" value="{{ $ctVal('state') }}" class="form-control input-250"></td>
                </tr>
                <tr>
                    <td class="fieldlabel"></td>
                    <td class="fieldarea"></td>
                    <td class="fieldlabel">{{ __('common.form.postcode') }}</td>
                    <td class="fieldarea"><input type="text" name="postcode" value="{{ $ctVal('postcode') }}" class="form-control input-150"></td>
                </tr>
                <tr>
                    <td class="fieldlabel"></td>
                    <td class="fieldarea"></td>
                    <td class="fieldlabel">{{ __('common.form.country') }}</td>
                    <td class="fieldarea">
                        <select name="country" class="form-control select-inline">
                            @foreach(\App\Support\Countries::all() as $code => $name)
                            <option value="{{ $code }}" @selected($ctCountry === $code)>{{ $name }}</option>
                            @endforeach
                        </select>
                    </td>
                </tr>
                <tr>
                    <td class="fieldlabel"></td>
                    <td class="fieldarea"></td>
                    <td class="fieldlabel">{{ __('admin.clients.phone_number_label') }}</td>
                    <td class="fieldarea">
                        <div class="whmcs-phone-group">
                            <div class="whmcs-phone-prefix-wrap">
                                <select name="phone_prefix" id="ct_phone_prefix">
                                    @foreach(\App\Support\Countries::PHONE_PREFIXES as $code => $prefix)
                                    <option value="{{ $prefix }}" data-cc="{{ $code }}" @selected($ctPhonePrefix === $prefix || ($ctPhonePrefix === '' && $code === $ctCountry))>{{ $prefix }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <input type="text" name="phone_number" value="{{ $ctPhoneNumber }}">
                        </div>
                    </td>
                </tr>
                <tr>
                    <td class="fieldlabel">{{ __('admin.clients.email_notifications') }}</td>
                    <td class="fieldarea" colspan="3">
                        @foreach($notify as $field => $label)
                        <div style="margin-bottom:2px;">
                            <label style="font-weight:400;margin:0;display:inline-flex;align-items:flex-start;gap:6px;cursor:pointer;">
                                <input type="checkbox" name="{{ $field }}" value="1" style="margin-top:2px;" class="ct-notify" @checked(old($field, $ct ? (bool) $ct->{$field} : true))>
                                <span>{{ $label }}</span>
                            </label>
                        </div>
                        @endforeach
                        <div style="margin-top:4px;">
                            <button type="button" class="btn btn-link btn-xs" style="padding:0;font-size:12px;" onclick="var on=this.textContent.trim()==='{{ __('admin.clients.check_all') }}';document.querySelectorAll('.ct-notify').forEach(function(c){c.checked=on;});this.textContent=on?'{{ __('admin.clients.uncheck_all') }}':'{{ __('admin.clients.check_all') }}';">{{ __('admin.clients.check_all') }}</button>
                        </div>
                    </td>
                </tr>
            </table>
            <div class="btn-container">
                <button type="submit" class="btn btn-primary">{{ $ct ? __('admin.clients.save_changes') : __('admin.clients.add_contact') }}</button>
                <a href="{{ route('admin.clients.show', ['client' => $client, 'tab' => 'contacts']) }}" class="btn btn-default">{{ __('admin.clients.cancel_changes') }}</a>
                @if($ct)
                <button type="button" class="btn btn-danger" onclick="if(confirm(@js(__('admin.confirm_delete')))) document.getElementById('delete-contact-form').submit();">{{ __('admin.clients.delete_contact') }}</button>
                @endif
            </div>
        </form>
        @if($ct)
        <form id="delete-contact-form" method="POST" action="{{ route('admin.clients.contacts.destroy', [$client, $ct]) }}" style="display:none;">
            @csrf @method('DELETE')
        </form>
        @endif

        @elseif($tab === 'billable-items')
        @php
            $biMoney = function ($amount) use ($client) {
                $amount = (float) $amount;
                $formatted = fmod($amount, 1.0) === 0.0 ? number_format($amount, 0) : number_format($amount, 2);
                $suffix = trim((string) ($client->currency->suffix ?? ''));
                return $suffix !== '' ? $formatted . $suffix : number_format($amount, 2);
            };
        @endphp

        @if($billableAction === 'manage')

        <h3 class="whmcs-bi-heading">{{ __('admin.clients.add_billable_item_title') }}</h3>

        @if($errors->any())
        <div class="alert alert-danger" style="font-size:13px;">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('admin.clients.billable-items.store', $client) }}">
            @csrf
            <div class="whmcs-bi-form-panel">
                <table class="form" width="100%" border="0" cellspacing="0" cellpadding="0">
                    <tr>
                        <td class="fieldlabel" style="width:24%;">{{ __('admin.clients.product_service') }}</td>
                        <td class="fieldarea">
                            <select name="product_id" class="form-control select-inline" style="width:420px;max-width:100%;">
                                <option value="">{{ __('admin.clients.none_option') }}</option>
                                @foreach($billableProducts as $bp)
                                <option value="{{ $bp->id }}">{{ $bp->group?->name ? $bp->group->name . ' - ' : '' }}{{ $bp->name }}</option>
                                @endforeach
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <td class="fieldlabel">{{ __('common.form.description') }}</td>
                        <td class="fieldarea"><input type="text" name="description" class="form-control" required></td>
                    </tr>
                    <tr>
                        <td class="fieldlabel">{{ __('admin.clients.hours_qty') }}</td>
                        <td class="fieldarea">
                            <input type="number" step="0.01" min="0" name="quantity" value="0" class="form-control" style="width:90px;display:inline-block;vertical-align:middle;">
                            <label class="whmcs-inline-radio"><input type="radio" name="unit" value="hours" checked> {{ __('admin.clients.hours') }}</label>
                            <label class="whmcs-inline-radio"><input type="radio" name="unit" value="qty"> {{ __('common.table.qty') }}</label>
                        </td>
                    </tr>
                    <tr>
                        <td class="fieldlabel">{{ __('common.table.amount') }}</td>
                        <td class="fieldarea"><input type="number" step="0.01" min="0" name="amount" value="0.00" class="form-control" style="width:120px;" required></td>
                    </tr>
                    <tr>
                        <td class="fieldlabel">{{ __('admin.clients.invoice_action') }}</td>
                        <td class="fieldarea">
                            <label class="whmcs-radio-line"><input type="radio" name="invoice_action" value="dont_invoice" checked> {{ __('admin.clients.invoice_action_dont') }}</label>
                            <label class="whmcs-radio-line"><input type="radio" name="invoice_action" value="next_cron"> {{ __('admin.clients.invoice_action_next_cron') }}</label>
                            <label class="whmcs-radio-line"><input type="radio" name="invoice_action" value="next_invoice"> {{ __('admin.clients.invoice_action_next_invoice') }}</label>
                            <label class="whmcs-radio-line"><input type="radio" name="invoice_action" value="normal_due"> {{ __('admin.clients.invoice_action_normal') }}</label>
                            <label class="whmcs-radio-line">
                                <input type="radio" name="invoice_action" value="recur"> {{ __('admin.clients.recur_every') }}
                                <input type="number" min="0" name="recur_interval" value="0" class="form-control" style="width:60px;display:inline-block;">
                                <select name="recur_cycle" class="form-control" style="width:150px;display:inline-block;">
                                    <option value="never" selected>{{ __('admin.clients.never') }}</option>
                                    <option value="Monthly">Monthly</option>
                                    <option value="Quarterly">Quarterly</option>
                                    <option value="Semi-Annually">Semi-Annually</option>
                                    <option value="Annually">Annually</option>
                                    <option value="Biennially">Biennially</option>
                                    <option value="Triennially">Triennially</option>
                                </select>
                                {{ __('admin.clients.for_times') }}
                                <input type="number" min="0" name="recur_for" value="0" class="form-control" style="width:60px;display:inline-block;">
                                {{ __('admin.clients.times') }}
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <td class="fieldlabel">{{ __('admin.clients.next_due_date') }}</td>
                        <td class="fieldarea"><input type="date" name="due_date" value="{{ now()->format('Y-m-d') }}" class="form-control" style="width:160px;"></td>
                    </tr>
                    <tr>
                        <td class="fieldlabel">{{ __('admin.clients.invoice_count') }}</td>
                        <td class="fieldarea"><input type="number" min="0" name="invoice_count" value="0" class="form-control" style="width:90px;"></td>
                    </tr>
                </table>
            </div>
            <div class="whmcs-bi-save">
                <button type="submit" class="btn btn-default">{{ __('admin.clients.save_changes') }}</button>
            </div>
        </form>

        @elseif($billableAction === 'timebilling')

        <h3 class="whmcs-bi-heading">{{ __('admin.clients.add_time_billing_entries') }}</h3>

        @if($errors->any())
        <div class="alert alert-danger" style="font-size:13px;">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('admin.clients.billable-items.time', $client) }}">
            @csrf
            <table class="whmcs-time-billing" width="100%" border="0" cellspacing="1" cellpadding="3">
                <thead>
                    <tr>
                        <th style="width:20%;">{{ __('admin.clients.item') }}</th>
                        <th>{{ __('common.table.description') }}</th>
                        <th style="width:10%;">{{ __('admin.clients.hours') }}</th>
                        <th style="width:12%;">{{ __('common.table.rate') }}</th>
                    </tr>
                </thead>
                <tbody>
                @for($i = 0; $i < 10; $i++)
                    <tr>
                        <td>
                            <select name="entries[{{ $i }}][product_id]" class="form-control">
                                <option value="">{{ __('admin.clients.none_option') }}</option>
                                @foreach($billableProducts as $bp)
                                <option value="{{ $bp->id }}">{{ $bp->group?->name ? $bp->group->name . ' - ' : '' }}{{ $bp->name }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td><input type="text" name="entries[{{ $i }}][description]" class="form-control"></td>
                        <td><input type="number" step="0.01" min="0" name="entries[{{ $i }}][hours]" value="0" class="form-control"></td>
                        <td><input type="number" step="0.01" min="0" name="entries[{{ $i }}][rate]" value="0.00" class="form-control"></td>
                    </tr>
                @endfor
                </tbody>
            </table>
            <div class="whmcs-bi-save">
                <button type="submit" class="btn btn-default">{{ __('admin.clients.add_entries') }}</button>
            </div>
        </form>

        @else

        <div class="context-btn-container" style="justify-content:flex-end;gap:6px;">
            <a href="{{ route('admin.clients.show', ['client' => $client, 'tab' => 'billable-items', 'action' => 'timebilling']) }}" class="btn btn-default btn-sm">{{ __('admin.clients.add_time_billing_entries') }}</a>
            <a href="{{ route('admin.clients.show', ['client' => $client, 'tab' => 'billable-items', 'action' => 'manage']) }}" class="btn btn-primary btn-sm"><i class="fas fa-plus" aria-hidden="true"></i> {{ __('admin.clients.add_billable_item') }}</a>
        </div>

        @if($errors->any())
        <div class="alert alert-danger" style="font-size:13px;">{{ $errors->first() }}</div>
        @endif

        <h3 class="whmcs-bi-heading">{{ __('admin.clients.uninvoiced_items') }} - {{ $biMoney($uninvoicedItems->sum('amount')) }} ({{ $uninvoicedItems->count() }})</h3>

        @if($uninvoicedItems->isEmpty())
        <div class="tablebg">
            <table class="datatable" width="100%" border="0" cellspacing="1" cellpadding="3">
                <thead>
                    <tr>
                        <th style="width:26px;"><input type="checkbox" disabled aria-label="Select all"></th>
                        <th>{{ __('common.table.id') }}</th>
                        <th class="text-left">{{ __('common.table.description') }}</th>
                        <th>{{ __('admin.clients.hours') }}</th>
                        <th>{{ __('common.table.amount') }}</th>
                        <th>{{ __('admin.clients.invoice_action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr><td colspan="6" style="text-align:left;padding:6px 8px;">{{ __('admin.clients.no_records_found') }}</td></tr>
                </tbody>
            </table>
        </div>
        @else
        <form method="POST" action="{{ route('admin.clients.billable-items.invoice', $client) }}">
            @csrf
            <div class="tablebg">
                <table class="datatable" width="100%" border="0" cellspacing="1" cellpadding="3">
                    <thead>
                        <tr>
                            <th style="width:26px;"><input type="checkbox" aria-label="Select all" onclick="document.querySelectorAll('.bi-check').forEach(function(c){c.checked=this.checked;}.bind(this))"></th>
                            <th>{{ __('common.table.id') }}</th>
                            <th class="text-left">{{ __('common.table.description') }}</th>
                            <th>{{ __('admin.clients.hours') }}</th>
                            <th>{{ __('common.table.amount') }}</th>
                            <th>{{ __('admin.clients.invoice_action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach($uninvoicedItems as $bi)
                        <tr>
                            <td><input type="checkbox" class="bi-check" name="ids[]" value="{{ $bi->id }}" aria-label="Select item {{ $bi->id }}"></td>
                            <td>{{ $bi->id }}</td>
                            <td class="text-left">{{ $bi->description }}</td>
                            <td>-</td>
                            <td>{{ $biMoney($bi->amount) }}</td>
                            <td></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="whmcs-bi-bulk">
                <span>{{ __('admin.clients.with_selected') }}:</span>
                <button type="submit" class="btn btn-default btn-sm">{{ __('admin.clients.invoice_selected_items') }}</button>
                <button type="submit" class="btn btn-danger btn-sm" formaction="{{ route('admin.clients.billable-items.destroy', $client) }}" onclick="return confirm(@js(__('admin.confirm_delete')));">{{ __('common.actions.delete') }}</button>
            </div>
        </form>
        @endif

        <h3 class="whmcs-bi-heading" style="margin-top:16px;">{{ __('admin.clients.invoiced_items') }}</h3>
        <div class="whmcs-bi-meta" style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">
            <span>{{ __('admin.clients.records_found', ['count' => $invoicedItems->count()]) }}</span>
            <span style="display:inline-flex;align-items:center;gap:6px;">
                {{ __('admin.clients.jump_to_page') }}
                <select class="form-control input-80" aria-label="Jump to page" onchange="if(this.value){window.location=this.value;}">
                    <option value="" selected>1</option>
                </select>
                <button type="button" class="btn btn-default btn-xs" onclick="var s=this.previousElementSibling;if(s.value){window.location=s.value;}">{{ __('admin.clients.go') }}</button>
            </span>
        </div>
        <div class="tablebg">
            <table class="datatable" width="100%" border="0" cellspacing="1" cellpadding="3">
                <thead>
                    <tr>
                        <th>{{ __('common.table.id') }}</th>
                        <th class="text-left">{{ __('common.table.description') }}</th>
                        <th>{{ __('admin.clients.hours') }}</th>
                        <th>{{ __('common.table.amount') }}</th>
                        <th>{{ __('admin.clients.invoice_numbers') }}</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($invoicedItems as $bi)
                    <tr>
                        <td>{{ $bi->id }}</td>
                        <td class="text-left">{{ $bi->description }}</td>
                        <td>-</td>
                        <td>{{ $biMoney($bi->amount) }}</td>
                        <td>
                            <a href="{{ route('admin.invoices.show', $bi->invoice_id) }}">#{{ $bi->invoice_id }}</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" style="text-align:left;padding:6px 8px;">{{ __('admin.clients.no_records_found') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="whmcs-bi-pager">
            <button type="button" class="btn btn-default btn-sm" disabled>&laquo; {{ __('admin.clients.previous_page') }}</button>
            <button type="button" class="btn btn-default btn-sm" disabled>{{ __('admin.clients.next_page') }} &raquo;</button>
        </div>

        @endif

        @elseif($tab === 'quotes')

        <div class="context-btn-container" style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
            <strong>{{ __('admin.clients.tab_quotes') }}</strong>
            <a href="{{ route('admin.quotes.create', ['client_id' => $client->id]) }}" class="btn btn-primary btn-sm">{{ __('admin.clients.create_new_quote') }}</a>
        </div>
        <div class="tablebg">
            <table class="datatable" width="100%" border="0" cellspacing="1" cellpadding="3">
                <thead>
                    <tr>
                        <th>{{ __('common.table.id') }}</th>
                        <th>{{ __('common.form.subject') }}</th>
                        <th>{{ __('common.table.date') }}</th>
                        <th>{{ __('admin.clients.valid_until_date') }}</th>
                        <th>{{ __('common.table.total') }}</th>
                        <th>{{ __('common.table.status') }}</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($quotes as $qt)
                    <tr>
                        <td><a href="{{ route('admin.quotes.show', $qt) }}">{{ $qt->id }}</a></td>
                        <td><a href="{{ route('admin.quotes.show', $qt) }}">{{ $qt->subject }}</a></td>
                        <td>{{ $qt->date?->format('d/m/Y') ?? '-' }}</td>
                        <td>{{ $qt->valid_until?->format('d/m/Y') ?? '-' }}</td>
                        <td>{{ $qt->formatMoney($qt->total) }}</td>
                        <td><span class="whmcs-status {{ strtolower((string) $qt->status) }}">{{ status_label(strtolower((string) $qt->status)) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="text-align:center;color:#777;padding:18px;">{{ __('admin.clients.no_records_found') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if(!$quotes->isEmpty())
        <div style="margin-top:10px;">{{ $quotes->appends(['tab' => 'quotes'])->links() }}</div>
        @endif

        @elseif($tab === 'transactions')
        @php
            $txMoney = function ($amount) use ($client) {
                $amount = (float) $amount;
                $formatted = fmod($amount, 1.0) === 0.0 ? number_format($amount, 0) : number_format($amount, 2);
                $suffix = trim((string) ($client->currency?->suffix ?? ''));
                return $suffix !== '' ? $formatted . $suffix : (string) ($client->currency?->prefix ?? '') . number_format($amount, 2);
            };
            $txCards = [
                [__('admin.clients.total_in'), $transactionTotals['in']],
                [__('admin.clients.total_fees'), $transactionTotals['fees']],
                [__('admin.clients.total_out'), $transactionTotals['out']],
                [__('admin.clients.balance'), $transactionTotals['balance']],
            ];
        @endphp

        @if($transactionAction === 'add')

        <h3 class="whmcs-bi-heading">{{ __('admin.clients.add_new_transaction') }}</h3>

        @if($errors->any())
        <div class="alert alert-danger" style="font-size:13px;">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('admin.config.transactions.store') }}">
            @csrf
            <input type="hidden" name="client_id" value="{{ $client->id }}">
            <input type="hidden" name="return_to" value="{{ route('admin.clients.show', ['client' => $client, 'tab' => 'transactions']) }}">
            <div class="whmcs-bi-form-panel">
                <table class="form" width="100%" border="0" cellspacing="0" cellpadding="0">
                    <tr>
                        <td class="fieldlabel" style="width:16%;">{{ __('common.table.date') }}</td>
                        <td class="fieldarea" style="width:34%;"><input type="date" name="date" value="{{ now()->format('Y-m-d') }}" class="form-control" style="width:150px;" required></td>
                        <td class="fieldlabel" style="width:16%;">{{ __('admin.clients.amount_in') }}</td>
                        <td class="fieldarea" style="width:34%;"><input type="number" step="0.01" min="0" name="amount_in" class="form-control" style="width:120px;"></td>
                    </tr>
                    <tr>
                        <td class="fieldlabel">{{ __('common.table.description') }}</td>
                        <td class="fieldarea"><input type="text" name="description" class="form-control" required></td>
                        <td class="fieldlabel">{{ __('admin.clients.fees') }}</td>
                        <td class="fieldarea"><input type="number" step="0.01" min="0" name="fees" class="form-control" style="width:120px;"></td>
                    </tr>
                    <tr>
                        <td class="fieldlabel">{{ __('admin.clients.transaction_id_label') }}</td>
                        <td class="fieldarea"><input type="text" name="transaction_id" class="form-control" style="width:280px;"></td>
                        <td class="fieldlabel">{{ __('admin.clients.amount_out') }}</td>
                        <td class="fieldarea"><input type="number" step="0.01" min="0" name="amount_out" class="form-control" style="width:120px;"></td>
                    </tr>
                    <tr>
                        <td class="fieldlabel">{{ __('admin.clients.invoice_id') }}</td>
                        <td class="fieldarea"><input type="text" name="invoice_id" class="form-control" style="width:180px;"></td>
                        <td class="fieldlabel">{{ __('admin.clients.credit_label') }}</td>
                        <td class="fieldarea">
                            <label class="whmcs-inline-radio" style="margin-left:0;">
                                <input type="checkbox" name="add_to_credit" value="1"> {{ __('admin.clients.add_to_credit_balance') }}
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <td class="fieldlabel">{{ __('admin.clients.payment_method_label') }}</td>
                        <td class="fieldarea">
                            <select name="gateway" class="form-control select-inline" style="width:180px;">
                                <option value="">{{ __('admin.clients.none_option') }}</option>
                                @foreach($gateways as $gwKey => $gwLabel)
                                <option value="{{ $gwKey }}">{{ $gwLabel }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td class="fieldlabel"></td>
                        <td class="fieldarea"></td>
                    </tr>
                </table>
            </div>
            <div class="whmcs-bi-save">
                <button type="submit" class="btn btn-default">{{ __('admin.clients.add_transaction_button') }}</button>
            </div>
        </form>

        @else

        <div class="context-btn-container" style="justify-content:flex-end;">
            <a href="{{ route('admin.clients.show', ['client' => $client, 'tab' => 'transactions', 'action' => 'add']) }}" class="btn btn-primary btn-sm"><i class="fas fa-plus" aria-hidden="true"></i> {{ __('admin.clients.add_new_transaction') }}</a>
        </div>

        <div class="whmcs-stat-row">
            @foreach($txCards as [$cardLabel, $cardValue])
            <div class="whmcs-stat-card">
                <div class="whmcs-stat-value">{{ fmod((float) $cardValue, 1.0) === 0.0 ? number_format((float) $cardValue, 0) : number_format((float) $cardValue, 2) }}</div>
                <div class="whmcs-stat-label">{{ $cardLabel }}</div>
            </div>
            @endforeach
        </div>

        <div class="whmcs-dt-toolbar">
            <span>{{ __('admin.clients.records_found_paged', ['count' => $transactions->total(), 'page' => $transactions->currentPage(), 'pages' => max(1, $transactions->lastPage())]) }}</span>
            @if($transactions->lastPage() > 1)
            <span style="display:inline-flex;align-items:center;gap:6px;">
                {{ __('admin.clients.jump_to_page') }}
                <select class="form-control input-80" aria-label="Jump to page" onchange="if(this.value){window.location=this.value;}">
                    @for($p = 1; $p <= $transactions->lastPage(); $p++)
                    <option value="{{ $transactions->url($p) }}" @selected($transactions->currentPage() === $p)>{{ $p }}</option>
                    @endfor
                </select>
                <button type="button" class="btn btn-default btn-xs" onclick="var s=this.previousElementSibling;if(s.value){window.location=s.value;}">{{ __('admin.clients.go') }}</button>
            </span>
            @endif
        </div>

        <div class="tablebg">
            <table class="datatable" width="100%" border="0" cellspacing="1" cellpadding="3">
                <thead>
                    <tr>
                        <th>{{ __('common.table.date') }} <i class="fas fa-caret-down" aria-hidden="true"></i></th>
                        <th>{{ __('admin.clients.payment_method_label') }}</th>
                        <th>{{ __('common.table.description') }}</th>
                        <th>{{ __('admin.clients.amount_in') }}</th>
                        <th>{{ __('admin.clients.fees') }}</th>
                        <th>{{ __('admin.clients.amount_out') }}</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($transactions as $tx)
                    <tr>
                        <td>{{ $tx->date?->format(date_fmt()) ?? '-' }}</td>
                        <td>{{ $tx->gateway ? payment_method_label($tx->gateway) : '-' }}</td>
                        <td>{{ $tx->description }} @if($tx->transaction_id) ({{ $tx->transaction_id }})@endif</td>
                        <td>{{ $txMoney($tx->amount_in) }}</td>
                        <td>{{ $txMoney($tx->fees) }}</td>
                        <td>{{ $txMoney($tx->amount_out) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="text-align:left;padding:6px 8px;">{{ __('admin.clients.no_records_found') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="whmcs-page-nav">
            @if($transactions->previousPageUrl())
            <a href="{{ $transactions->previousPageUrl() }}" class="btn btn-default btn-sm">&laquo; {{ __('admin.clients.previous_page') }}</a>
            @else
            <button type="button" class="btn btn-default btn-sm" disabled>&laquo; {{ __('admin.clients.previous_page') }}</button>
            @endif
            @if($transactions->nextPageUrl())
            <a href="{{ $transactions->nextPageUrl() }}" class="btn btn-default btn-sm">{{ __('admin.clients.next_page') }} &raquo;</a>
            @else
            <button type="button" class="btn btn-default btn-sm" disabled>{{ __('admin.clients.next_page') }} &raquo;</button>
            @endif
        </div>

        @endif

        @elseif($tab === 'emails')

        <div class="tablebg">
            <table class="datatable" width="100%" border="0" cellspacing="1" cellpadding="3">
                <thead>
                    <tr>
                        <th>{{ __('common.table.date') }}</th>
                        <th>{{ __('common.form.subject') }}</th>
                        <th>{{ __('common.form.email') }}</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($emails as $em)
                    <tr>
                        <td>{{ $em->date?->format('d/m/Y H:i') ?? '-' }}</td>
                        <td>{{ $em->subject }}</td>
                        <td>{{ $em->to }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" style="text-align:center;color:#777;padding:18px;">{{ __('admin.clients.no_emails_sent') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if(!$emails->isEmpty())
        <div style="margin-top:10px;">{{ $emails->appends(['tab' => 'emails'])->links() }}</div>
        @endif

        @elseif($tab === 'services')

        <div class="context-btn-container" style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
            <strong>{{ __('admin.clients.tab_services') }}</strong>
            <button type="button" class="btn btn-primary btn-sm" onclick="var f=document.getElementById('add-service-form');f.style.display=f.style.display==='none'?'block':'none';">{{ __('admin.clients.add_service') }}</button>
        </div>

        <div id="add-service-form" style="display:none;margin-bottom:16px;">
            <div class="infobox">{{ __('admin.clients.add_service_hint') }}</div>
            @if($errors->any())
            <div class="alert alert-danger" style="font-size:13px;">{{ $errors->first() }}</div>
            @endif
            <form method="POST" action="{{ route('admin.clients.services.store', $client) }}">
                @csrf
                <table class="form" width="100%" border="0" cellspacing="2" cellpadding="3">
                    <tr>
                        <td width="15%" class="fieldlabel">{{ __('common.table.product') }} <span style="color:#d9534f;">*</span></td>
                        <td width="35%" class="fieldarea">
                            <select name="product_id" class="form-control select-inline" required>
                                <option value="">—</option>
                                @foreach($products as $p)
                                <option value="{{ $p->id }}" @selected(old('product_id')==$p->id)>{{ $p->name }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td width="15%" class="fieldlabel">{{ __('admin.clients.service_server') }}</td>
                        <td width="35%" class="fieldarea">
                            <select name="server_id" id="svc-server" class="form-control select-inline">
                                <option value="">{{ __('admin.clients.service_no_server') }}</option>
                                @foreach($servers as $s)
                                <option value="{{ $s->id }}" @selected(old('server_id')==$s->id)>{{ $s->name }}</option>
                                @endforeach
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <td class="fieldlabel">{{ __('common.table.domain') }}</td>
                        <td class="fieldarea">
                            <input type="text" name="domain" value="{{ old('domain') }}" class="form-control input-250" placeholder="{{ 'example.com' }}">
                        </td>
                        <td class="fieldlabel">{{ __('common.table.billing_cycle') }} <span style="color:#d9534f;">*</span></td>
                        <td class="fieldarea">
                            <select name="billing_cycle" class="form-control select-inline" required>
                                @foreach(['Monthly','Quarterly','Semi-Annually','Annually','Biennially','Triennially','One-Time'] as $c)
                                <option value="{{ $c }}" @selected(old('billing_cycle')==$c)>{{ $c }}</option>
                                @endforeach
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <td class="fieldlabel">{{ __('common.table.amount') }} <span style="color:#d9534f;">*</span></td>
                        <td class="fieldarea">
                            <input type="number" step="0.01" min="0" name="amount" value="{{ old('amount', '0.00') }}" class="form-control input-150" required>
                        </td>
                        <td class="fieldlabel">{{ __('admin.clients.next_due') }}</td>
                        <td class="fieldarea">
                            <input type="date" name="next_due_date" value="{{ old('next_due_date') }}" class="form-control input-200">
                        </td>
                    </tr>
                    <tr>
                        <td class="fieldlabel">{{ __('common.table.status') }} <span style="color:#d9534f;">*</span></td>
                        <td class="fieldarea">
                            <select name="status" class="form-control select-inline" required>
                                <option value="active" @selected(old('status','active')=='active')>{{ __('common.status.active') }}</option>
                                <option value="pending" @selected(old('status')=='pending')>{{ __('common.status.pending') }}</option>
                                <option value="suspended" @selected(old('status')=='suspended')>{{ __('common.status.suspended') }}</option>
                                <option value="cancelled" @selected(old('status')=='cancelled')>{{ __('common.status.cancelled') }}</option>
                                <option value="terminated" @selected(old('status')=='terminated')>{{ __('common.status.terminated') }}</option>
                            </select>
                        </td>
                        <td class="fieldlabel">{{ __('admin.clients.provision_now') }}</td>
                        <td class="fieldarea">
                            <label style="display:inline-flex;align-items:flex-start;gap:6px;font-size:12px;cursor:pointer;margin:0;font-weight:400;">
                                <input type="checkbox" name="provision" value="1" id="svc-provision" {{ old('provision') ? 'checked' : '' }} style="margin-top:2px;">
                                <span><strong>{{ __('admin.clients.provision_now') }}</strong><br><span style="color:#777;font-size:11px;">{{ __('admin.clients.provision_now_hint') }}</span></span>
                            </label>
                        </td>
                    </tr>
                    <tr id="link-account-row" style="display:none;">
                        <td class="fieldlabel">{{ __('admin.clients.link_existing') }}</td>
                        <td class="fieldarea" colspan="3">
                            <select name="link_user_id" id="link-user-id" class="form-control select-inline">
                                <option value="">{{ __('admin.clients.link_none') }}</option>
                            </select>
                            <div style="color:#777;font-size:11px;margin-top:3px;">{{ __('admin.clients.link_existing_hint') }}</div>
                        </td>
                    </tr>
                </table>

                <div id="svc-options" style="display:none;margin-top:10px;">
                    <div style="font-weight:600;font-size:13px;color:#1a4d80;margin-bottom:6px;">{{ __('client.cart.configurable_options') }}</div>
                    <table class="form" width="100%" border="0" cellspacing="2" cellpadding="3">
                        <tbody id="svc-options-body"></tbody>
                    </table>
                </div>

                <div class="btn-container">
                    <button type="submit" class="btn btn-primary">{{ __('admin.clients.add_service') }}</button>
                </div>
            </form>
            <script>
            (function () {
                var opts = @json($productOptions ?? []);
                var product = document.querySelector('#add-service-form select[name=product_id]');
                var box = document.getElementById('svc-options'), body = document.getElementById('svc-options-body');
                if (!product || !box || !body) return;
                var old = @json((array) old('config_options', []));
                function render() {
                    var list = opts[product.value] || [];
                    box.style.display = list.length ? '' : 'none';
                    body.replaceChildren();
                    list.forEach(function (o) {
                        var tr = document.createElement('tr');
                        var tdLabel = document.createElement('td');
                        tdLabel.className = 'fieldlabel';
                        tdLabel.style.width = '15%';
                        tdLabel.textContent = o.name;
                        var tdField = document.createElement('td');
                        tdField.className = 'fieldarea';
                        var name = 'config_options[' + o.id + ']', prev = old[o.id];
                        if (o.type === 'choice') {
                            var sel = document.createElement('select');
                            sel.name = name;
                            sel.className = 'form-control select-inline';
                            (o.subs || []).forEach(function (s) {
                                var opt = document.createElement('option');
                                opt.value = s.id;
                                if (String(prev) === String(s.id)) opt.selected = true;
                                opt.textContent = s.label;
                                sel.appendChild(opt);
                            });
                            tdField.appendChild(sel);
                        } else if (o.type === 'checkbox') {
                            var lbl = document.createElement('label');
                            lbl.style.cssText = 'font-size:13px;display:inline-flex;gap:6px;align-items:center;margin:0;font-weight:400;';
                            var cb = document.createElement('input');
                            cb.type = 'checkbox';
                            cb.name = name;
                            cb.value = '1';
                            if (prev) cb.checked = true;
                            lbl.appendChild(cb);
                            lbl.appendChild(document.createTextNode(' ' + ((o.subs && o.subs[0]) ? o.subs[0].label : '')));
                            tdField.appendChild(lbl);
                        } else {
                            var inp = document.createElement('input');
                            inp.type = 'number';
                            inp.name = name;
                            inp.className = 'form-control input-150';
                            if (o.min !== undefined && o.min !== null) inp.min = o.min;
                            if (o.max) inp.max = o.max;
                            inp.value = (prev !== undefined ? prev : o.min);
                            tdField.appendChild(inp);
                        }
                        tr.appendChild(tdLabel);
                        tr.appendChild(tdField);
                        body.appendChild(tr);
                    });
                }
                product.addEventListener('change', render);
                render();
            })();
            </script>
            <script>
            (function () {
                var srv = document.getElementById('svc-server'),
                    link = document.getElementById('link-user-id'),
                    row = document.getElementById('link-account-row'),
                    prov = document.getElementById('svc-provision');
                if (!srv || !link || !row) return;
                var base = "{{ url('admin/servers') }}";
                function toggleRow() { row.style.display = (prov && prov.checked) ? 'none' : (srv.value ? '' : 'none'); }
                function resetLinkOptions() {
                    link.replaceChildren();
                    var defOpt = document.createElement('option');
                    defOpt.value = '';
                    defOpt.textContent = @json(__('admin.clients.link_none'));
                    link.appendChild(defOpt);
                }
                function loadAccounts() {
                    resetLinkOptions();
                    if (!srv.value) { toggleRow(); return; }
                    fetch(base + '/' + srv.value + '/accounts', {headers: {'X-Requested-With': 'XMLHttpRequest'}})
                        .then(function (r) { return r.json(); })
                        .then(function (d) {
                            (d.accounts || []).forEach(function (a) {
                                var o = document.createElement('option');
                                o.value = a.id;
                                o.textContent = a.username + (a.email ? ' (' + a.email + ')' : '') + (a.status && a.status !== 'active' ? ' — ' + a.status : '');
                                link.appendChild(o);
                            });
                        })
                        .catch(function () {});
                    toggleRow();
                }
                srv.addEventListener('change', loadAccounts);
                if (prov) prov.addEventListener('change', toggleRow);
                if (srv.value) loadAccounts();
            })();
            </script>
        </div>

        @if($services->isEmpty())
        <div class="whmcs-empty-state">
            {{ __('admin.clients.no_products_services_prefix') }}<a href="#add-service-form" onclick="var f=document.getElementById('add-service-form');f.style.display='block';return false;">{{ __('admin.clients.place_new_order_link') }}</a>
        </div>
        @else
        <div class="tablebg">
            <table class="datatable" width="100%" border="0" cellspacing="1" cellpadding="3">
                <thead>
                    <tr>
                        <th class="text-left">{{ __('common.table.product') }}</th>
                        <th>{{ __('common.table.domain') }}</th>
                        <th>{{ __('common.table.billing_cycle') }}</th>
                        <th>{{ __('common.table.amount') }}</th>
                        <th>{{ __('admin.clients.next_due') }}</th>
                        <th>{{ __('common.table.status') }}</th>
                        <th>{{ __('common.table.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                @foreach($services as $service)
                    <tr>
                        <td><a href="{{ route('admin.services.show', $service) }}" style="font-weight:600;">{{ $service->product?->name ?? 'N/A' }}</a></td>
                        <td>{{ $service->domain ?? '-' }}</td>
                        <td>{{ cycle_label($service->billing_cycle) }}</td>
                        <td>{{ money_fmt($service->amount) }}</td>
                        <td>{{ $service->next_due_date?->format(date_fmt()) ?? '-' }}</td>
                        <td><span class="whmcs-status badge-{{ strtolower($service->status) }}">{{ status_label($service->status) }}</span></td>
                        <td><a href="{{ route('admin.services.show', $service) }}" class="btn btn-default btn-xs">{{ __('common.actions.manage') }}</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div style="margin-top:10px;">{{ $services->appends(['tab' => 'services'])->links() }}</div>
        @endif

        @elseif($tab === 'domains')

        <div class="context-btn-container" style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
            <strong>{{ __('admin.clients.tab_domains') }}</strong>
            <button type="button" class="btn btn-primary btn-sm" onclick="var f=document.getElementById('add-domain-form');f.style.display=f.style.display==='none'?'block':'none';">{{ __('admin.clients.add_domain') }}</button>
        </div>

        <div id="add-domain-form" style="display:{{ $errors->any() ? 'block' : 'none' }};margin-bottom:16px;">
            <div class="infobox">{{ __('admin.clients.add_domain_hint') }}</div>
            @if($errors->any())
            <div class="alert alert-danger" style="font-size:13px;">{{ $errors->first() }}</div>
            @endif
            <form method="POST" action="{{ route('admin.clients.domains.store', $client) }}">
                @csrf
                <table class="form" width="100%" border="0" cellspacing="2" cellpadding="3">
                    <tr>
                        <td width="15%" class="fieldlabel">{{ __('common.table.domain') }} <span style="color:#d9534f;">*</span></td>
                        <td width="35%" class="fieldarea">
                            <input type="text" name="domain" value="{{ old('domain') }}" class="form-control input-250" placeholder="{{ 'example.com' }}" required>
                        </td>
                        <td width="15%" class="fieldlabel">{{ __('admin.clients.domain_registrar') }}</td>
                        <td width="35%" class="fieldarea">
                            <select name="registrar" class="form-control select-inline">
                                <option value="">{{ __('admin.clients.domain_registrar_placeholder') }}</option>
                                @foreach($registrars as $key => $label)
                                <option value="{{ $key }}" @selected(old('registrar') === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <td class="fieldlabel">{{ __('admin.clients.registered') }}</td>
                        <td class="fieldarea">
                            <input type="date" name="registration_date" value="{{ old('registration_date') }}" class="form-control input-200">
                        </td>
                        <td class="fieldlabel">{{ __('admin.domains.expiry_date') }}</td>
                        <td class="fieldarea">
                            <input type="date" name="expiry_date" value="{{ old('expiry_date') }}" class="form-control input-200">
                        </td>
                    </tr>
                    <tr>
                        <td class="fieldlabel">{{ __('admin.clients.next_due') }}</td>
                        <td class="fieldarea">
                            <input type="date" name="next_due_date" value="{{ old('next_due_date') }}" class="form-control input-200">
                        </td>
                        <td class="fieldlabel">{{ __('admin.clients.domain_recurring') }} <span style="color:#d9534f;">*</span></td>
                        <td class="fieldarea">
                            <input type="number" step="0.01" min="0" name="recurring_amount" value="{{ old('recurring_amount', '0.00') }}" class="form-control input-150" required>
                        </td>
                    </tr>
                    <tr>
                        <td class="fieldlabel">{{ __('admin.clients.domain_first_payment') }}</td>
                        <td class="fieldarea">
                            <input type="number" step="0.01" min="0" name="first_payment_amount" value="{{ old('first_payment_amount') }}" class="form-control input-150">
                        </td>
                        <td class="fieldlabel">{{ __('common.table.status') }} <span style="color:#d9534f;">*</span></td>
                        <td class="fieldarea">
                            <select name="status" class="form-control select-inline" required>
                                <option value="active" @selected(old('status','active')=='active')>{{ __('common.status.active') }}</option>
                                <option value="grace" @selected(old('status')=='grace')>{{ __('admin.domain_pricing.grace') }}</option>
                                <option value="pending" @selected(old('status')=='pending')>{{ __('common.status.pending') }}</option>
                                <option value="expired" @selected(old('status')=='expired')>{{ __('common.status.expired') }}</option>
                                <option value="cancelled" @selected(old('status')=='cancelled')>{{ __('common.status.cancelled') }}</option>
                            </select>
                        </td>
                    </tr>
                </table>
                <div style="font-size:12px;color:#777;margin:6px 0;">{{ __('admin.clients.add_domain_renewal_note') }}</div>
                <div class="btn-container">
                    <button type="submit" class="btn btn-primary">{{ __('admin.clients.add_domain') }}</button>
                </div>
            </form>
        </div>

        @if($domains->isEmpty())
        <div class="whmcs-empty-state">
            {{ __('admin.clients.no_domains_prefix') }}<a href="#add-domain-form" onclick="var f=document.getElementById('add-domain-form');f.style.display='block';return false;">{{ __('admin.clients.place_new_order_link') }}</a>
        </div>
        @else
        <div class="tablebg">
            <table class="datatable" width="100%" border="0" cellspacing="1" cellpadding="3">
                <thead>
                    <tr>
                        <th class="text-left">{{ __('common.table.domain') }}</th>
                        <th>{{ __('common.table.registrar') }}</th>
                        <th>{{ __('admin.clients.registered') }}</th>
                        <th>{{ __('admin.domains.expiry_date') }}</th>
                        <th>{{ __('common.table.status') }}</th>
                        <th>{{ __('common.table.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                @foreach($domains as $domain)
                    <tr>
                        <td style="font-weight:600;"><a href="{{ route('admin.domains.show', $domain) }}">{{ $domain->domain }}</a></td>
                        <td>{{ $domain->registrar ?? '-' }}</td>
                        <td>{{ $domain->registration_date?->format(date_fmt()) ?? '-' }}</td>
                        <td>{{ $domain->expiry_date?->format(date_fmt()) ?? '-' }}</td>
                        <td><span class="whmcs-status badge-{{ strtolower($domain->status) }}">{{ status_label($domain->status) }}</span></td>
                        <td><a href="{{ route('admin.domains.show', $domain) }}" class="btn btn-default btn-xs">{{ __('common.actions.manage') }}</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div style="margin-top:10px;">{{ $domains->appends(['tab' => 'domains'])->links() }}</div>
        @endif

        @elseif($tab === 'invoices')
        @php
            $invMoney = function ($amount) use ($client) {
                $amount = (float) $amount;
                $formatted = fmod($amount, 1.0) === 0.0 ? number_format($amount, 0) : number_format($amount, 2);
                $suffix = trim((string) ($client->currency?->suffix ?? ''));
                return $suffix !== '' ? $formatted . $suffix : (string) ($client->currency?->prefix ?? '') . number_format($amount, 2);
            };
            $invColors = ['unpaid' => '#d9534f', 'overdue' => '#d9534f', 'collections' => '#d9534f', 'paid' => '#3c763d', 'refunded' => '#8a6d3b', 'cancelled' => '#777', 'draft' => '#777'];
        @endphp

        <div class="context-btn-container" style="justify-content:flex-end;gap:6px;">
            <button type="submit" form="clientInvoiceFilter" class="btn btn-default btn-sm"><i class="fas fa-search" aria-hidden="true"></i> {{ __('admin.clients.search_button') }}</button>
            <form method="POST" action="{{ route('admin.invoices.draft') }}" style="display:inline;margin:0;">
                @csrf
                <input type="hidden" name="client_id" value="{{ $client->id }}">
                <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-plus" aria-hidden="true"></i> {{ __('admin.clients.create_invoice_button') }}</button>
            </form>
        </div>

        <form method="GET" action="{{ route('admin.clients.show', $client) }}" id="clientInvoiceFilter">
            <input type="hidden" name="tab" value="invoices">
            <table class="form" width="100%" border="0" cellspacing="2" cellpadding="3">
                <tr>
                    <td width="15%" class="fieldlabel">{{ __('common.table.invoice_num') }}</td>
                    <td width="35%" class="fieldarea"><input type="text" name="invoice_num" value="{{ request('invoice_num') }}" class="form-control input-250"></td>
                    <td width="15%" class="fieldlabel">{{ __('admin.clients.invoice_date_label') }}</td>
                    <td width="35%" class="fieldarea"><input type="date" name="invoice_date" value="{{ request('invoice_date') }}" class="form-control input-200"></td>
                </tr>
                <tr>
                    <td class="fieldlabel">{{ __('admin.clients.line_item_description_label') }}</td>
                    <td class="fieldarea"><input type="text" name="line_item" value="{{ request('line_item') }}" class="form-control input-250"></td>
                    <td class="fieldlabel">{{ __('common.table.due_date') }}</td>
                    <td class="fieldarea"><input type="date" name="due_date" value="{{ request('due_date') }}" class="form-control input-200"></td>
                </tr>
                <tr>
                    <td class="fieldlabel">{{ __('admin.clients.payment_method_label') }}</td>
                    <td class="fieldarea">
                        <select name="payment_method" class="form-control select-inline">
                            <option value="">{{ __('admin.clients.any_option') }}</option>
                            @foreach($invoicePaymentMethods as $pmKey)
                            <option value="{{ $pmKey }}" @selected(request('payment_method') === $pmKey)>{{ payment_method_label((string) $pmKey) }}</option>
                            @endforeach
                        </select>
                    </td>
                    <td class="fieldlabel">{{ __('admin.clients.date_paid_label') }}</td>
                    <td class="fieldarea"><input type="date" name="date_paid" value="{{ request('date_paid') }}" class="form-control input-200"></td>
                </tr>
                <tr>
                    <td class="fieldlabel">{{ __('common.table.status') }}</td>
                    <td class="fieldarea">
                        <select name="status" class="form-control select-inline">
                            <option value="">{{ __('admin.clients.any_option') }}</option>
                            @foreach(\App\Enums\InvoiceStatus::cases() as $statusCase)
                            <option value="{{ $statusCase->value }}" @selected(request('status') === $statusCase->value)>{{ invoice_status_label($statusCase->value) }}</option>
                            @endforeach
                        </select>
                    </td>
                    <td class="fieldlabel">{{ __('admin.clients.last_capture_attempt_label') }}</td>
                    <td class="fieldarea"><input type="date" class="form-control input-200" disabled></td>
                </tr>
                <tr>
                    <td class="fieldlabel">{{ __('admin.clients.total_due_label') }}</td>
                    <td class="fieldarea">
                        <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                            <span>{{ __('admin.clients.from_label') }}</span>
                            <input type="number" step="0.01" name="total_from" value="{{ request('total_from') }}" class="form-control input-100">
                            <span>{{ __('admin.clients.to_label') }}</span>
                            <input type="number" step="0.01" name="total_to" value="{{ request('total_to') }}" class="form-control input-100">
                        </div>
                    </td>
                    <td class="fieldlabel">{{ __('admin.clients.date_refunded_label') }}</td>
                    <td class="fieldarea"><input type="date" class="form-control input-200" disabled></td>
                </tr>
                <tr>
                    <td class="fieldlabel"></td>
                    <td class="fieldarea"></td>
                    <td class="fieldlabel">{{ __('admin.clients.date_cancelled_label') }}</td>
                    <td class="fieldarea"><input type="date" class="form-control input-200" disabled></td>
                </tr>
            </table>
        </form>

        <div class="whmcs-bi-meta" style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-top:10px;">
            <span>{{ __('admin.clients.records_found_paged', ['count' => $invoices->total(), 'page' => $invoices->currentPage(), 'pages' => max(1, $invoices->lastPage())]) }}</span>
            @if($invoices->lastPage() > 1)
            <span style="display:inline-flex;align-items:center;gap:6px;">
                {{ __('admin.clients.jump_to_page') }}
                <select class="form-control input-80" onchange="if(this.value){window.location=this.value;}">
                    @for($p = 1; $p <= $invoices->lastPage(); $p++)
                    <option value="{{ $invoices->url($p) }}" @selected($invoices->currentPage() === $p)>{{ $p }}</option>
                    @endfor
                </select>
                <button type="button" class="btn btn-default btn-xs" onclick="var s=this.previousElementSibling;if(s.value){window.location=s.value;}">{{ __('admin.clients.go') }}</button>
            </span>
            @endif
        </div>

        <div class="tablebg">
            <table class="datatable" width="100%" border="0" cellspacing="1" cellpadding="3">
                <thead>
                    <tr>
                        <th style="width:26px;"><input type="checkbox" aria-label="Select all" onclick="document.querySelectorAll('.inv-check').forEach(function(c){c.checked=this.checked;}.bind(this))"></th>
                        <th>{{ __('common.table.invoice_num') }}</th>
                        <th>{{ __('admin.clients.invoice_date_label') }}</th>
                        <th>{{ __('common.table.due_date') }}</th>
                        <th>{{ __('admin.clients.date_paid_label') }}</th>
                        <th>{{ __('common.table.total') }}</th>
                        <th>{{ __('admin.clients.payment_method_label') }}</th>
                        <th>{{ __('common.table.status') }}</th>
                        <th>{{ __('common.table.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($invoices as $inv)
                    <tr>
                        <td><input type="checkbox" class="inv-check" value="{{ $inv->id }}" aria-label="Select invoice {{ $inv->invoice_num }}"></td>
                        <td><a href="{{ route('admin.invoices.show', $inv) }}">{{ $inv->invoice_num }}</a></td>
                        <td>{{ $inv->date?->format(date_fmt()) ?? '-' }}</td>
                        <td>{{ $inv->due_date?->format(date_fmt()) ?? '-' }}</td>
                        <td>{{ $inv->date_paid?->format(date_fmt()) ?? '-' }}</td>
                        <td>{{ $invMoney($inv->total) }}</td>
                        <td>{{ $inv->payment_method ? payment_method_label((string) $inv->payment_method) : '-' }}</td>
                        <td style="color:{{ $invColors[strtolower((string) $inv->status)] ?? '#333' }};">{{ invoice_status_label($inv->status) }}</td>
                        <td style="white-space:nowrap;">
                            <a href="{{ route('admin.invoices.show', $inv) }}" class="btn btn-default btn-xs">{{ __('common.actions.view') }}</a>
                            <a href="{{ route('admin.invoices.show', $inv) }}" class="btn btn-default btn-xs">{{ __('common.actions.edit') }}</a>
                            <form method="POST" action="{{ route('admin.invoices.destroy', $inv) }}" style="display:inline;" onsubmit="return pnConfirm(event, @js(__('admin.confirm_delete')));">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-xs">{{ __('common.actions.delete') }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" style="text-align:left;padding:6px 8px;">{{ __('admin.clients.no_records_found') }}</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @elseif($tab === 'tickets')
        @php
            $ticketCards = [
                [__('admin.clients.opened_this_month'), $ticketStats['month']],
                [__('admin.clients.opened_last_month'), $ticketStats['last_month']],
                [__('admin.clients.opened_this_year'), $ticketStats['year']],
                [__('admin.clients.opened_last_year'), $ticketStats['last_year']],
            ];
            $ticketColors = ['open' => '#d9534f', 'answered' => '#3c763d', 'customer-reply' => '#8a6d3b', 'closed' => '#777', 'in-progress' => '#31708f'];
        @endphp

        <div class="context-btn-container" style="justify-content:flex-end;gap:6px;">
            <button type="submit" form="ticketsFilter" class="btn btn-primary btn-sm" aria-label="{{ __('admin.clients.search_button') }}"><i class="fas fa-search" aria-hidden="true"></i></button>
            <a href="{{ route('admin.tickets.create', ['client' => $client->id]) }}" class="btn btn-primary btn-sm"><i class="fas fa-plus" aria-hidden="true"></i> {{ __('admin.clients.open_new_ticket') }}</a>
        </div>

        <div class="whmcs-stat-row">
            @foreach($ticketCards as [$cardLabel, $cardValue])
            <div class="whmcs-stat-card">
                <div class="whmcs-stat-value">{{ number_format((int) $cardValue) }}</div>
                <div class="whmcs-stat-label">{{ $cardLabel }}</div>
            </div>
            @endforeach
        </div>

        <form method="GET" action="{{ route('admin.clients.show', $client) }}" id="ticketsFilter">
            <input type="hidden" name="tab" value="tickets">
            <input type="hidden" name="limit" value="{{ $tickets->perPage() }}">
            <div class="whmcs-dt-toolbar">
                <span>{{ __('admin.clients.showing_entries', ['from' => $tickets->firstItem() ?? 0, 'to' => $tickets->lastItem() ?? 0, 'total' => $tickets->total()]) }}</span>
                <span style="display:inline-flex;align-items:center;gap:6px;">
                    {{ __('admin.clients.search_subject') }}
                    <input type="text" name="subject" value="{{ request('subject') }}" class="form-control input-200" style="display:inline-block;width:220px;">
                </span>
            </div>
        </form>

        <div class="tablebg">
            <table class="datatable" width="100%" border="0" cellspacing="1" cellpadding="3">
                <thead>
                    <tr>
                        <th style="width:26px;"><input type="checkbox" aria-label="Select all"></th>
                        <th>{{ __('admin.clients.date_opened') }} <i class="fas fa-sort" aria-hidden="true"></i></th>
                        <th>{{ __('common.table.department') }}</th>
                        <th>{{ __('common.table.subject') }}</th>
                        <th>{{ __('common.table.status') }} <i class="fas fa-sort" aria-hidden="true"></i></th>
                        <th>{{ __('common.table.last_reply') }} <i class="fas fa-sort" aria-hidden="true"></i></th>
                    </tr>
                </thead>
                <tbody>
                @forelse($tickets as $ticket)
                    <tr>
                        <td><input type="checkbox" value="{{ $ticket->id }}" aria-label="Select ticket {{ $ticket->tid }}"></td>
                        <td>{{ $ticket->created_at?->format(date_fmt()) ?? '-' }}</td>
                        <td>{{ $ticket->department->name ?? '-' }}</td>
                        <td><a href="{{ route('admin.tickets.show', $ticket) }}">{{ $ticket->title }}</a></td>
                        <td style="color:{{ $ticketColors[strtolower((string) $ticket->status)] ?? '#333' }};">{{ status_label($ticket->status) }}</td>
                        <td>{{ $ticket->last_reply?->format(date_fmt()) ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align:center;color:#777;padding:10px;">{{ __('admin.clients.no_data_available') }}</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="whmcs-dt-footer">
            <form method="GET" action="{{ route('admin.clients.show', $client) }}" style="display:inline-flex;align-items:center;gap:6px;margin:0;">
                <input type="hidden" name="tab" value="tickets">
                @if(request('subject'))<input type="hidden" name="subject" value="{{ request('subject') }}">@endif
                <span>{{ __('admin.clients.show_entries') }}</span>
                <select name="limit" class="form-control input-80" onchange="this.form.submit()">
                    @foreach([10, 25, 50, 100] as $option)
                    <option value="{{ $option }}" @selected($tickets->perPage() === $option)>{{ $option }}</option>
                    @endforeach
                </select>
                <span>{{ __('admin.clients.entries') }}</span>
            </form>
            <div style="display:flex;gap:4px;">
                @if($tickets->previousPageUrl())
                <a href="{{ $tickets->previousPageUrl() }}" class="btn btn-default btn-xs">{{ __('admin.clients.previous') }}</a>
                @else
                <button type="button" class="btn btn-default btn-xs" disabled>{{ __('admin.clients.previous') }}</button>
                @endif
                @if($tickets->nextPageUrl())
                <a href="{{ $tickets->nextPageUrl() }}" class="btn btn-default btn-xs">{{ __('admin.clients.next') }}</a>
                @else
                <button type="button" class="btn btn-default btn-xs" disabled>{{ __('admin.clients.next') }}</button>
                @endif
            </div>
        </div>

        @elseif($tab === 'notes')

        <div class="tablebg" style="margin-bottom:16px;">
            <table class="datatable" width="100%" border="0" cellspacing="1" cellpadding="3">
                <thead>
                    <tr>
                        <th class="text-left">{{ __('admin.clients.created') }}</th>
                        <th class="text-left">{{ __('admin.clients.note') }}</th>
                        <th class="text-left">{{ __('admin.clients.admin_label') }}</th>
                        <th class="text-left">{{ __('admin.clients.last_modified') }}</th>
                        <th style="width:26px;"></th>
                        <th style="width:26px;"></th>
                    </tr>
                </thead>
                <tbody>
                @forelse($notes as $note)
                    <tr class="note-row" data-note-id="{{ $note->id }}"
                        data-note-text="{{ $note->note }}"
                        data-note-sticky="{{ $note->sticky ? '1' : '0' }}"
                        data-update-url="{{ route('admin.clients.notes.update', [$client, $note]) }}"
                        data-delete-url="{{ route('admin.clients.notes.destroy', [$client, $note]) }}">
                        <td class="text-left" style="white-space:nowrap;">{{ $note->created_at->timezone(display_tz())->format(datetime_fmt()) }}</td>
                        <td class="text-left">
                            @if($note->sticky)<span class="whmcs-note-sticky">{{ __('admin.clients.sticky') }}</span>@endif
                            <span class="note-body" style="white-space:pre-line;">{{ $note->note }}</span>
                            <button type="button" class="btn btn-link btn-xs note-edit-btn" style="padding:0 4px;">{{ __('common.actions.edit') }}</button>
                        </td>
                        <td class="text-left">{{ $note->admin }}</td>
                        <td class="text-left" style="white-space:nowrap;">
                            {{ $note->updated_at->timezone(display_tz())->format(datetime_fmt()) }}@if($note->edited_by) &mdash; {{ $note->edited_by }}@endif
                        </td>
                        <td></td>
                        <td style="text-align:center;">
                            <button type="button" class="note-delete btn btn-danger btn-xs" title="{{ __('common.actions.delete') }}">&times;</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="text-align:left;padding:6px 8px;">{{ __('admin.clients.no_records_found') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <form method="POST" action="{{ route('admin.clients.notes.store', $client) }}" id="noteComposer" class="whmcs-note-composer">
            @csrf
            <div class="whmcs-note-main">
                <div class="whmcs-note-toolbar">
                    <button type="button" data-note-wrap="**" title="Bold"><b>B</b></button>
                    <button type="button" data-note-wrap="_" title="Italic"><i>I</i></button>
                    <button type="button" data-note-prefix="# " title="Heading">H</button>
                    <button type="button" data-note-link="1" title="Link"><i class="fas fa-link" aria-hidden="true"></i></button>
                    <button type="button" data-note-prefix="- " title="Bulleted list"><i class="fas fa-list" aria-hidden="true"></i></button>
                    <button type="button" data-note-prefix="1. " title="Numbered list"><i class="fas fa-list-ol" aria-hidden="true"></i></button>
                    <button type="button" data-note-prefix="  " title="Indent"><i class="fas fa-indent" aria-hidden="true"></i></button>
                    <button type="button" data-note-prefix="> " title="Quote"><i class="fas fa-quote-right" aria-hidden="true"></i></button>
                    <button type="button" class="btn btn-primary btn-xs" id="notePreviewBtn">{{ __('admin.clients.preview') }}</button>
                    <button type="button" class="btn btn-default btn-xs" title="Formatting help" onclick="this.nextElementSibling.style.display=this.nextElementSibling.style.display==='block'?'none':'block';">?</button>
                    <span style="display:none;font-size:11px;color:#666;background:#fff;border:1px solid #ddd;padding:4px 6px;border-radius:3px;">**bold** &nbsp; _italic_ &nbsp; # heading &nbsp; - list &nbsp; 1. list &nbsp; &gt; quote &nbsp; [text](url)</span>
                </div>
                <textarea name="note" id="noteInput" class="whmcs-note-area" rows="8" required placeholder="{{ __('admin.clients.type_your_note') }}"></textarea>
                <div class="whmcs-note-counter">
                    <span>{{ __('admin.clients.lines_label') }} <span id="noteLines">0</span></span>
                    <span>{{ __('admin.clients.words_label') }} <span id="noteWords">0</span></span>
                    <span id="noteSaved">{{ __('admin.clients.saved_label') }}</span>
                </div>
                <div id="notePreview" class="whmcs-note-preview" style="display:none;"></div>
            </div>
            <div class="whmcs-note-side">
                <button type="submit" class="btn btn-primary">{{ __('admin.clients.add_new_note') }}</button>
                <label style="display:flex;align-items:flex-start;gap:6px;font-weight:400;font-size:12.5px;cursor:pointer;margin-top:4px;">
                    <input type="checkbox" name="sticky" value="1" style="margin-top:2px;">
                    <span>{{ __('admin.clients.make_sticky') }}<br>{{ __('admin.clients.important_label') }}</span>
                </label>
            </div>
        </form>

        <div class="whmcs-modal-backdrop" id="modal-edit-note" onclick="if(event.target===this) closeWhmcsSummaryModal('modal-edit-note')">
            <div class="whmcs-modal-dialog" style="width:620px;">
                <div class="whmcs-modal-hdr">
                    <strong>{{ __('common.actions.edit') }}</strong>
                    <button type="button" class="whmcs-modal-close" onclick="closeWhmcsSummaryModal('modal-edit-note')" aria-label="Close">&times;</button>
                </div>
                <div class="whmcs-modal-body">
                    <textarea id="editNoteInput" class="form-control" rows="7"></textarea>
                    <label style="display:flex;align-items:center;gap:6px;font-weight:400;margin-top:8px;font-size:12.5px;">
                        <input type="checkbox" id="editNoteSticky"> {{ __('admin.clients.sticky_note') }}
                    </label>
                </div>
                <div class="whmcs-modal-ftr">
                    <button type="button" class="btn btn-default btn-sm" onclick="closeWhmcsSummaryModal('modal-edit-note')">{{ __('common.actions.cancel') }}</button>
                    <button type="button" class="btn btn-primary btn-sm" id="editNoteSave">{{ __('admin.clients.save_changes') }}</button>
                </div>
            </div>
        </div>

        <script>
        (function () {
            var token = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
            function post(url, method, data) {
                return fetch(url, {
                    method: method,
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify(data),
                }).then(function (r) { return r.json(); });
            }

            var input = document.getElementById('noteInput');
            var lines = document.getElementById('noteLines');
            var words = document.getElementById('noteWords');
            function count() {
                if (!input) return;
                var text = input.value;
                if (lines) lines.textContent = text === '' ? 0 : text.split('\n').length;
                if (words) words.textContent = text.trim() === '' ? 0 : text.trim().split(/\s+/).length;
            }
            if (input) { input.addEventListener('input', count); count(); }

            function insert(text) {
                if (!input) return;
                var start = input.selectionStart, end = input.selectionEnd, value = input.value;
                input.value = value.slice(0, start) + text + value.slice(end);
                input.selectionStart = input.selectionEnd = start + text.length;
                input.focus();
                count();
            }
            function wrap(before, after) {
                if (!input) return;
                var start = input.selectionStart, end = input.selectionEnd, value = input.value;
                var selected = value.slice(start, end);
                input.value = value.slice(0, start) + before + selected + after + value.slice(end);
                input.selectionStart = start + before.length;
                input.selectionEnd = start + before.length + selected.length;
                input.focus();
                count();
            }
            function prefixLines(prefix) {
                if (!input) return;
                var start = input.selectionStart, end = input.selectionEnd, value = input.value;
                var lineStart = value.lastIndexOf('\n', start - 1) + 1;
                var block = value.slice(lineStart, end);
                var updated = block.split('\n').map(function (l) { return prefix + l; }).join('\n');
                input.value = value.slice(0, lineStart) + updated + value.slice(end);
                input.focus();
                count();
            }
            document.querySelectorAll('[data-note-wrap]').forEach(function (b) { b.addEventListener('click', function () { var w = b.getAttribute('data-note-wrap'); wrap(w, w); }); });
            document.querySelectorAll('[data-note-prefix]').forEach(function (b) { b.addEventListener('click', function () { prefixLines(b.getAttribute('data-note-prefix')); }); });
            document.querySelectorAll('[data-note-link]').forEach(function (b) {
                b.addEventListener('click', function () {
                    var url = window.prompt('URL', 'https://');
                    if (!url) return;
                    wrap('[', '](' + url + ')');
                });
            });

            function renderNote(text) {
                var html = text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                html = html.replace(/^#{1,6}\s+(.*)$/gm, '<strong>$1</strong>');
                html = html.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>').replace(/_(.+?)_/g, '<em>$1</em>');
                html = html.replace(/\[(.+?)\]\((https?:[^)]+)\)/g, '<a href="$2" target="_blank" rel="noopener">$1</a>');
                html = html.replace(/^\s*[-*]\s+(.*)$/gm, '<div style="padding-left:16px;">&bull; $1</div>');
                html = html.replace(/^\s*\d+\.\s+(.*)$/gm, '<div style="padding-left:16px;">$1</div>');
                html = html.replace(/^&gt;\s?(.*)$/gm, '<blockquote style="margin:4px 0;padding-left:8px;border-left:3px solid #ddd;">$1</blockquote>');
                return html.replace(/\n/g, '<br>');
            }
            var previewBtn = document.getElementById('notePreviewBtn');
            var previewBox = document.getElementById('notePreview');
            if (previewBtn && previewBox && input) {
                previewBtn.addEventListener('click', function () {
                    var showing = previewBox.style.display === 'block';
                    previewBox.style.display = showing ? 'none' : 'block';
                    previewBtn.classList.toggle('btn-primary', showing);
                    previewBtn.classList.toggle('btn-default', !showing);
                    if (!showing) previewBox.innerHTML = renderNote(input.value) || '<span style="color:#999;">Nothing to preview yet.</span>';
                });
            }

            var editRow = null;
            var editArea = document.getElementById('editNoteInput');
            var editSticky = document.getElementById('editNoteSticky');
            document.querySelectorAll('.note-edit-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    editRow = btn.closest('.note-row');
                    if (!editRow || !editArea) return;
                    editArea.value = editRow.getAttribute('data-note-text') || '';
                    editSticky.checked = editRow.getAttribute('data-note-sticky') === '1';
                    openWhmcsSummaryModal('modal-edit-note');
                });
            });
            var saveBtn = document.getElementById('editNoteSave');
            if (saveBtn) {
                saveBtn.addEventListener('click', function () {
                    if (!editRow) return;
                    post(editRow.getAttribute('data-update-url'), 'POST', { note: editArea.value, sticky: editSticky.checked })
                        .then(function (d) { if (d && d.success) { window.location.reload(); } })
                        .catch(function () {});
                });
            }

            document.querySelectorAll('.note-delete').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var row = btn.closest('.note-row');
                    if (!row) return;
                    pnDialog.confirm(@js(__('admin.confirm_delete')), { danger: true }).then(function (yes) {
                        if (!yes) return;
                        post(row.getAttribute('data-delete-url'), 'DELETE', {})
                            .then(function (d) { if (d && d.success) { row.remove(); } })
                            .catch(function () {});
                    });
                });
            });
        })();
        </script>

        @elseif($tab === 'log')

        <div class="context-btn-container" style="justify-content:flex-end;">
            <button type="submit" form="clientLogFilter" class="btn btn-default btn-sm">{{ __('admin.clients.filter_log') }}</button>
        </div>

        <form method="GET" action="{{ route('admin.clients.show', $client) }}" id="clientLogFilter">
            <input type="hidden" name="tab" value="log">
            <table class="form" width="100%" border="0" cellspacing="2" cellpadding="3">
                <tr>
                    <td width="15%" class="fieldlabel">{{ __('common.table.date') }}</td>
                    <td width="35%" class="fieldarea"><input type="date" name="date" value="{{ request('date') }}" class="form-control input-200"></td>
                    <td width="15%" class="fieldlabel">{{ __('common.table.description') }}</td>
                    <td width="35%" class="fieldarea"><input type="text" name="description" value="{{ request('description') }}" class="form-control input-300"></td>
                </tr>
                <tr>
                    <td class="fieldlabel">{{ __('admin.clients.username_label') }}</td>
                    <td class="fieldarea">
                        <select name="user" class="form-control select-inline">
                            <option value="">{{ __('admin.clients.any_option') }}</option>
                            @foreach($logUsers as $logUser)
                            <option value="{{ $logUser }}" @selected(request('user') === $logUser)>{{ $logUser }}</option>
                            @endforeach
                        </select>
                    </td>
                    <td class="fieldlabel">{{ __('admin.clients.ip_address') }}</td>
                    <td class="fieldarea"><input type="text" name="ip" value="{{ request('ip') }}" class="form-control input-200"></td>
                </tr>
            </table>
        </form>

        <div class="whmcs-dt-toolbar" style="margin-top:10px;">
            <span>{{ __('admin.clients.records_found_paged', ['count' => $logs->total(), 'page' => $logs->currentPage(), 'pages' => max(1, $logs->lastPage())]) }}</span>
            @if($logs->lastPage() > 1)
            <span style="display:inline-flex;align-items:center;gap:6px;">
                {{ __('admin.clients.jump_to_page') }}
                <select class="form-control input-80" aria-label="Jump to page" onchange="if(this.value){window.location=this.value;}">
                    @for($p = 1; $p <= $logs->lastPage(); $p++)
                    <option value="{{ $logs->url($p) }}" @selected($logs->currentPage() === $p)>{{ $p }}</option>
                    @endfor
                </select>
                <button type="button" class="btn btn-default btn-xs" onclick="var s=this.previousElementSibling;if(s.value){window.location=s.value;}">{{ __('admin.clients.go') }}</button>
            </span>
            @endif
        </div>

        <div class="tablebg">
            <table class="datatable whmcs-log-table" width="100%" border="0" cellspacing="1" cellpadding="3">
                <thead>
                    <tr>
                        <th>{{ __('common.table.date') }}</th>
                        <th class="text-left">{{ __('admin.clients.log_entry') }}</th>
                        <th>{{ __('admin.clients.user') }}</th>
                        <th>{{ __('admin.clients.ip_address') }}</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td style="font-size:12px;white-space:nowrap;">{{ $log->date?->timezone(display_tz())->format(date_fmt() . ' H:i') ?? '-' }}</td>
                        <td class="text-left">{{ $log->description }}</td>
                        <td style="font-size:12px;">{{ $log->user ?: 'System/Automated' }}</td>
                        <td style="font-size:12px;">{{ $log->ip_address }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" style="text-align:left;padding:6px 8px;">{{ __('admin.clients.no_records_found') }}</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @endif
    </div>
</div>

@push('scripts')
<script>
(function () {
    // 1. Copy helpers (preserving exact copy-value behaviour)
    function done(button, ok) {
        var icon = ok ? 'fa-check' : 'fa-times';
        var label = ok ? @json(__('admin.clients.billing_copied')) : @json(__('common.actions.copy_failed'));

        if (button.hasAttribute('data-billing-copy')) {
            var savedNodes = Array.prototype.slice.call(button.childNodes);
            var iEl = document.createElement('i');
            iEl.className = 'fas ' + icon;
            iEl.setAttribute('aria-hidden', 'true');
            button.replaceChildren(iEl, document.createTextNode(' ' + label));
            setTimeout(function () { button.replaceChildren.apply(button, savedNodes); }, 1500);
            return;
        }

        var savedIconNodes = Array.prototype.slice.call(button.childNodes);
        var wasTitle = button.getAttribute('title');
        var iconEl = document.createElement('i');
        iconEl.className = 'fas ' + icon;
        button.replaceChildren(iconEl);
        if (! ok) { button.setAttribute('title', label); }
        setTimeout(function () {
            button.replaceChildren.apply(button, savedIconNodes);
            if (wasTitle !== null) { button.setAttribute('title', wasTitle); }
        }, 1500);
    }

    function copy(text, button) {
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(function () { done(button, true); }, function () { fallback(text, button); });
            return;
        }
        fallback(text, button);
    }

    function fallback(text, button) {
        var area = document.createElement('textarea');
        area.value = text;
        area.style.position = 'fixed';
        area.style.opacity = '0';
        document.body.appendChild(area);
        area.select();
        var ok = false;
        try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
        area.remove();
        done(button, ok);
    }

    document.querySelectorAll('[data-copy-value], [data-billing-copy]').forEach(function (button) {
        button.addEventListener('click', function () {
            var text = button.hasAttribute('data-copy-value')
                ? button.getAttribute('data-copy-value')
                : (button.getAttribute('data-copy-text') || '');
            copy(text, button);
        });
    });

    // 2. Live Summary topbar toggles (Exempt from Tax, Auto CC, Overdue Reminders, Late Fees)
    var togglesWrap = document.querySelector('.whmcs-summary-toggles');
    var csrfToken = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
    if (togglesWrap) {
        var toggleUrl = togglesWrap.getAttribute('data-toggle-url');
        togglesWrap.querySelectorAll('.csajaxtoggle').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var flag = btn.getAttribute('data-flag');
                fetch(toggleUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({ flag: flag }),
                })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    if (d && d.success) {
                        btn.textContent = d.display;
                        btn.classList.toggle('textgreen', !!d.enabled);
                        btn.classList.toggle('textred', !d.enabled);
                    }
                })
                .catch(function () {});
            });
        });
    }
})();

// 3. Modals
function openWhmcsSummaryModal(id) {
    var m = document.getElementById(id);
    if (m) m.classList.add('open');
}
function closeWhmcsSummaryModal(id) {
    var m = document.getElementById(id);
    if (m) m.classList.remove('open');
}
function openWhmcsEmailModal(subject, dateStr, toAddr, bodyText) {
    var subEl = document.getElementById('emailModalSubject');
    var metaEl = document.getElementById('emailModalMeta');
    var bodyEl = document.getElementById('emailModalBody');
    if (subEl) subEl.textContent = subject || '';
    if (metaEl) metaEl.textContent = (toAddr ? toAddr + ' · ' : '') + (dateStr || '');
    if (bodyEl) bodyEl.textContent = (bodyText || '').replace(/<[^>]+>/g, '');
    openWhmcsSummaryModal('modalEmailPreview');
}
function toggleSummaryGroupChecks(selector, checked) {
    document.querySelectorAll(selector).forEach(function (cb) { cb.checked = !!checked; });
}
// Users tab: per-row action menu and the Manage User dialog.
function closeAllUserMenus() {
    document.querySelectorAll('.whmcs-user-menu-wrap.open').forEach(function (w) {
        w.classList.remove('open');
        var b = w.querySelector('.whmcs-user-menu-toggle');
        if (b) b.setAttribute('aria-expanded', 'false');
    });
}
function toggleUserMenu(e, btn) {
    e.stopPropagation();
    var wrap = btn.closest('.whmcs-user-menu-wrap');
    var open = !wrap.classList.contains('open');
    closeAllUserMenus();
    if (open) {
        wrap.classList.add('open');
        btn.setAttribute('aria-expanded', 'true');
    }
}
document.addEventListener('click', function (e) {
    if (!e.target.closest('.whmcs-user-menu-wrap')) closeAllUserMenus();
});
function openManageUser(id, name, email) {
    var form = document.getElementById('manageUserForm');
    if (!form) return;
    form.action = '{{ url('admin/clients/' . $client->id . '/users') }}/' + id + '/password';
    document.getElementById('manageUserName').textContent = name || '';
    document.getElementById('manageUserEmail').textContent = email || '';
    openWhmcsSummaryModal('modal-manage-user');
}

// 4. DataTable Paging, Sorting & Status Filter
var whmcsDtState = {
    summaryServices: { page: 1, size: 10, dir: 'asc', col: -1 },
    summaryAddons: { page: 1, size: 10, dir: 'asc', col: -1 },
    summaryDomains: { page: 1, size: 10, dir: 'asc', col: -1 },
    summaryQuotes: { page: 1, size: 10, dir: 'asc', col: -1 }
};
var whmcsActiveStatuses = null;

function renderWhmcsDt(tableId) {
    var card = document.querySelector('.whmcs-dt-card[data-dt-table="' + tableId + '"]');
    var tbl = document.getElementById(tableId);
    if (!card || !tbl) return;
    var state = whmcsDtState[tableId];
    var allRows = Array.prototype.slice.call(tbl.querySelectorAll('tbody tr:not(.dt-empty-row)'));
    var filtered = allRows.filter(function (tr) {
        if (!whmcsActiveStatuses || tableId === 'summaryQuotes') return true;
        var st = (tr.getAttribute('data-status') || '').toLowerCase();
        return whmcsActiveStatuses.indexOf(st) !== -1;
    });
    var emptyRow = tbl.querySelector('tbody tr.dt-empty-row');
    allRows.forEach(function (tr) { tr.style.display = 'none'; });
    var total = filtered.length;
    var totalPages = Math.max(1, Math.ceil(total / state.size));
    if (state.page > totalPages) state.page = totalPages;
    var startIdx = (state.page - 1) * state.size;
    var endIdx = Math.min(startIdx + state.size, total);
    filtered.slice(startIdx, endIdx).forEach(function (tr) { tr.style.display = ''; });
    if (emptyRow) emptyRow.style.display = total === 0 ? '' : 'none';
    var infoEl = card.querySelector('.dt-info-label');
    if (infoEl) {
        {{-- Js::from, not @json: Blade's @json splits its argument on commas, which broke this line. --}}
        var tpl = {{ \Illuminate\Support\Js::from(__('admin.clients.showing_entries', ['from' => ':from', 'to' => ':to', 'total' => ':total'])) }};
        infoEl.textContent = tpl
            .replace(':from', total === 0 ? 0 : startIdx + 1)
            .replace(':to', endIdx)
            .replace(':total', total);
    }
    var prevBtn = card.querySelector('.dt-prev');
    var nextBtn = card.querySelector('.dt-next');
    if (prevBtn) prevBtn.disabled = state.page <= 1;
    if (nextBtn) nextBtn.disabled = state.page >= totalPages;
}
function setWhmcsDtPageSize(tableId, val) {
    whmcsDtState[tableId].size = Math.max(1, parseInt(val, 10) || 10);
    whmcsDtState[tableId].page = 1;
    renderWhmcsDt(tableId);
}
function moveWhmcsDtPage(tableId, delta) {
    whmcsDtState[tableId].page = Math.max(1, whmcsDtState[tableId].page + delta);
    renderWhmcsDt(tableId);
}
function sortWhmcsDt(tableId, colIdx) {
    var tbl = document.getElementById(tableId);
    if (!tbl) return;
    var tbody = tbl.querySelector('tbody');
    var st = whmcsDtState[tableId];
    st.dir = (st.col === colIdx && st.dir === 'asc') ? 'desc' : 'asc';
    st.col = colIdx;
    var rows = Array.prototype.slice.call(tbody.querySelectorAll('tr:not(.dt-empty-row)'));
    rows.sort(function (a, b) {
        var va = (a.children[colIdx] ? a.children[colIdx].textContent : '').trim();
        var vb = (b.children[colIdx] ? b.children[colIdx].textContent : '').trim();
        var na = parseFloat(va.replace(/[^0-9.-]+/g, ''));
        var nb = parseFloat(vb.replace(/[^0-9.-]+/g, ''));
        var cmp = (!isNaN(na) && !isNaN(nb) && /^\d/.test(va)) ? (na - nb) : va.localeCompare(vb);
        return st.dir === 'asc' ? cmp : -cmp;
    });
    rows.forEach(function (r) { tbody.insertBefore(r, tbody.querySelector('.dt-empty-row')); });
    renderWhmcsDt(tableId);
}
function toggleWhmcsStatusFilterPanel() {
    var panel = document.getElementById('whmcsStatusFilterPanel');
    if (panel) panel.style.display = panel.style.display === 'block' ? 'none' : 'block';
}
function toggleAllStatusFilter(checked) {
    document.querySelectorAll('.status-filter-cb').forEach(function (cb) { cb.checked = !!checked; });
}
function applyWhmcsStatusFilter() {
    var checked = [];
    var all = document.querySelectorAll('.status-filter-cb');
    all.forEach(function (cb) { if (cb.checked) checked.push(cb.value); });
    var isFiltered = checked.length < all.length;
    whmcsActiveStatuses = isFiltered ? checked : null;
    var lbl = document.getElementById('statusFilterStateLabel');
    if (lbl) lbl.textContent = isFiltered ? 'On' : 'Off';
    ['summaryServices', 'summaryAddons', 'summaryDomains'].forEach(function (id) {
        whmcsDtState[id].page = 1;
        renderWhmcsDt(id);
    });
    var panel = document.getElementById('whmcsStatusFilterPanel');
    if (panel) panel.style.display = 'none';
}
['summaryServices', 'summaryAddons', 'summaryDomains', 'summaryQuotes'].forEach(renderWhmcsDt);
</script>
@endpush
@endsection
