@extends('admin.layouts.app')
@section('title', 'View/Search Clients')
@section('content')
@php
    $firstRecord = $clients->firstItem() ?? 0;
    $lastRecord = $clients->lastItem() ?? 0;
    $sortField = (string) request('sort', 'id');
    $sortDir = strtolower((string) request('dir', 'desc')) === 'asc' ? 'asc' : 'desc';
    $nextDir = $sortDir === 'asc' ? 'desc' : 'asc';
    $selectedGroupId = (string) request('clientgroupid', request('group_id', ''));
    $selectedPhoneCountry = strtoupper((string) request('phone_country', 'US'));
    $phonePrefixes = \App\Support\Countries::PHONE_PREFIXES;
    if (! isset($phonePrefixes[$selectedPhoneCountry])) {
        $selectedPhoneCountry = 'US';
    }
    $clientNameVal = request('clientname', request('search_field') !== 'Email Address' ? request('search') : '');
    $emailVal = request('email', request('search_field') === 'Email Address' ? request('search') : '');
    $customFieldInput = (array) request('customfield', []);

    $sortUrl = function (string $col) use ($sortField, $nextDir) {
        $dir = $sortField === $col ? $nextDir : ($col === 'id' ? 'desc' : 'asc');
        return route('admin.clients.index', array_merge(request()->except(['sort', 'dir', 'page']), ['sort' => $col, 'dir' => $dir]));
    };

    $toggleHideUrl = route('admin.clients.index', array_merge(
        request()->except(['hide_inactive', 'page']),
        ['hide_inactive' => $hideInactive ? 0 : 1]
    ));
@endphp

<style>
    .whmcs-clients-title {
        font-size: 20px;
        font-weight: 400;
        color: #333;
        margin: 0 0 12px;
    }
    .whmcs-client-search-box {
        background: #f5f5f5;
        padding: 15px 18px 16px;
        margin: 0 0 14px;
    }
    .whmcs-client-top-bar {
        display: flex;
        align-items: flex-end;
        gap: 10px;
        flex-wrap: wrap;
    }
    .whmcs-search-badge {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        background: #8cc63f;
        color: #fff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        flex-shrink: 0;
        margin-bottom: 1px;
    }
    .whmcs-top-field {
        flex: 1 1 155px;
        min-width: 145px;
    }
    .whmcs-top-field label,
    .whmcs-adv-field label {
        display: block;
        font-size: 13px;
        font-weight: 700;
        color: #333;
        margin: 0 0 5px;
        line-height: 1.25;
    }
    .whmcs-adv-field label {
        font-size: 12px;
    }
    .whmcs-top-field .whmcs-ctl,
    .whmcs-adv-field .whmcs-ctl {
        width: 100%;
        height: 34px;
        padding: 5px 10px;
        font-size: 13px;
        color: #333;
        background: #fff;
        border: 1px solid #ccc;
        border-radius: 3px;
        box-sizing: border-box;
    }
    .whmcs-top-field .whmcs-ctl:focus,
    .whmcs-adv-field .whmcs-ctl:focus {
        border-color: #66afe9;
        outline: none;
    }
    .whmcs-phone-composite {
        display: flex;
        align-items: stretch;
        height: 34px;
        background: #fff;
        border: 1px solid #ccc;
        border-radius: 3px;
        position: relative;
    }
    .whmcs-phone-prefix-wrap {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 0 6px 0 8px;
        background: #f8f8f8;
        border-right: 1px solid #e5e5e5;
        position: relative;
        cursor: pointer;
        flex-shrink: 0;
    }
    .whmcs-phone-prefix-wrap select {
        position: absolute;
        inset: 0;
        opacity: 0;
        cursor: pointer;
        width: 100%;
    }
    .whmcs-flag-icon {
        width: 18px;
        height: 12px;
        display: inline-block;
        border-radius: 1px;
        box-shadow: 0 0 1px rgba(0,0,0,0.35);
        background-size: cover;
        background-position: center;
        flex-shrink: 0;
    }
    .whmcs-dial-text {
        font-size: 12px;
        color: #333;
        white-space: nowrap;
    }
    .whmcs-phone-composite input {
        border: none;
        outline: none;
        padding: 5px 9px;
        font-size: 13px;
        color: #333;
        width: 100%;
        min-width: 105px;
        background: transparent;
    }
    .whmcs-phone-composite input::placeholder {
        color: #999;
    }
    .whmcs-top-actions {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        flex-shrink: 0;
    }
    .whmcs-btn-advanced {
        height: 34px;
        padding: 0 12px;
        font-size: 12.5px;
        font-weight: 400;
        color: #333;
        background: #fff;
        border: 1px solid #ccc;
        border-radius: 3px;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        cursor: pointer;
    }
    .whmcs-btn-advanced:hover {
        background: #ebebeb;
    }
    .whmcs-btn-advanced.is-open {
        border: 1.5px solid #333;
        background: #efefef;
        box-shadow: inset 0 1px 2px rgba(0,0,0,0.08);
    }
    .whmcs-btn-search {
        height: 34px;
        padding: 0 15px;
        font-size: 13px;
        font-weight: 400;
        color: #fff;
        background: #337ab7;
        border: 1px solid #2e6da4;
        border-radius: 3px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        cursor: pointer;
    }
    .whmcs-btn-search:hover {
        background: #286090;
    }
    .whmcs-adv-panel {
        margin-top: 16px;
        padding-top: 4px;
    }
    .whmcs-adv-cols {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 18px;
    }
    .whmcs-adv-col {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    .whmcs-adv-cf-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 10px 18px;
        margin-top: 12px;
    }
    .whmcs-signup-wrap {
        display: flex;
        align-items: stretch;
        height: 34px;
        background: #fff;
        border: 1px solid #ccc;
        border-radius: 3px;
        overflow: hidden;
    }
    .whmcs-signup-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0 9px;
        color: #555;
        font-size: 13px;
    }
    .whmcs-signup-wrap input {
        border: none;
        outline: none;
        width: 100%;
        font-size: 13px;
        padding: 5px 8px 5px 2px;
        color: #333;
    }
    .whmcs-clients-meta-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        margin: 0 0 8px;
        font-size: 13px;
        color: #333;
    }
    .whmcs-clients-meta-right {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 13px;
        color: #333;
    }
    .whmcs-inactive-pill {
        display: inline-flex;
        align-items: stretch;
        height: 26px;
        border: 1px solid #ccc;
        border-radius: 3px;
        overflow: hidden;
        text-decoration: none !important;
        font-size: 12px;
        line-height: 24px;
    }
    .whmcs-inactive-pill .sw-on {
        background: #337ab7;
        color: #fff;
        padding: 0 8px;
        font-weight: 600;
    }
    .whmcs-inactive-pill .sw-off {
        background: #eee;
        color: #555;
        padding: 0 8px;
        font-weight: 600;
        border-left: 1px solid #ccc;
    }
    .whmcs-inactive-pill .sw-label {
        background: #fff;
        color: #333;
        padding: 0 9px;
    }
    .whmcs-inactive-pill:hover .sw-label {
        background: #f7f7f7;
    }
    .whmcs-page-select {
        height: 26px;
        padding: 2px 6px;
        font-size: 12px;
        border: 1px solid #ccc;
        border-radius: 3px;
        background: #fff;
        color: #333;
    }
    table.whmcs-clients-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 1px;
        background: #ddd;
    }
    table.whmcs-clients-table thead th {
        background: #1a4d80;
        color: #fff;
        font-size: 12.5px;
        font-weight: 700;
        padding: 6px 8px;
        text-align: center;
        white-space: nowrap;
    }
    table.whmcs-clients-table thead th a {
        color: #fff;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }
    table.whmcs-clients-table thead th a:hover {
        text-decoration: underline;
    }
    table.whmcs-clients-table tbody tr td {
        background: #fff;
        padding: 5px 8px;
        font-size: 13px;
        color: #333;
        vertical-align: middle;
    }
    table.whmcs-clients-table tbody tr:nth-child(even) td {
        background: #f9f9f9;
    }
    table.whmcs-clients-table tbody tr:hover td {
        background: #f1f5f9;
    }
    table.whmcs-clients-table tbody td a {
        color: #204d74;
        text-decoration: none;
    }
    table.whmcs-clients-table tbody td a:hover {
        text-decoration: underline;
    }
    .whmcs-client-status {
        display: inline-block;
        padding: 2px 6px;
        font-size: 10px;
        font-weight: 700;
        line-height: 1.25;
        color: #fff;
        border-radius: 3px;
        text-transform: uppercase;
        letter-spacing: 0.2px;
    }
    .whmcs-client-status.status-active {
        background: #5cb85c;
    }
    .whmcs-client-status.status-inactive {
        background: #888888;
    }
    .whmcs-client-status.status-closed {
        background: #d9534f;
    }
    .whmcs-with-selected {
        margin: 12px 0 6px;
        font-size: 12.5px;
        color: #333;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .whmcs-pagination-wrap {
        display: flex;
        justify-content: center;
        margin: 10px 0 18px;
    }
    .whmcs-pagination {
        display: inline-flex;
        list-style: none;
        margin: 0;
        padding: 0;
        border-radius: 3px;
        overflow: hidden;
    }
    .whmcs-pagination li a,
    .whmcs-pagination li span {
        display: inline-block;
        padding: 6px 12px;
        font-size: 12.5px;
        line-height: 1.4;
        color: #337ab7;
        background: #fff;
        border: 1px solid #ddd;
        margin-left: -1px;
        text-decoration: none;
    }
    .whmcs-pagination li:first-child a,
    .whmcs-pagination li:first-child span {
        margin-left: 0;
        border-radius: 3px 0 0 3px;
    }
    .whmcs-pagination li:last-child a,
    .whmcs-pagination li:last-child span {
        border-radius: 0 3px 3px 0;
    }
    .whmcs-pagination li.active span {
        background: #1a4d80;
        border-color: #1a4d80;
        color: #fff;
        font-weight: 600;
    }
    .whmcs-pagination li.disabled span {
        color: #999;
        background: #fff;
        cursor: not-allowed;
    }
    .whmcs-pagination li a:hover {
        background: #eee;
    }
    @media (max-width: 991px) {
        .whmcs-adv-cols,
        .whmcs-adv-cf-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
</style>

<h1 class="whmcs-clients-title">{{ 'View/Search Clients' }}</h1>

<form method="GET" action="{{ route('admin.clients.index') }}" id="whmcsClientSearchForm">
    @if(! $hideInactive)
        <input type="hidden" name="hide_inactive" value="0">
    @endif

    <div class="whmcs-client-search-box">
        <div class="whmcs-client-top-bar">
            <span class="whmcs-search-badge" aria-hidden="true">
                <i class="fas fa-search"></i>
            </span>

            <div class="whmcs-top-field">
                <label for="f-clientname">{{ 'Client/Company Name' }}</label>
                <input type="text" id="f-clientname" name="clientname" value="{{ $clientNameVal }}" class="whmcs-ctl">
            </div>

            <div class="whmcs-top-field">
                <label for="f-email">{{ 'Email Address' }}</label>
                <input type="text" id="f-email" name="email" value="{{ $emailVal }}" class="whmcs-ctl">
            </div>

            <div class="whmcs-top-field" style="flex: 1.15 1 190px;">
                <label for="f-phonenumber">{{ 'Phone Number' }}</label>
                <div class="whmcs-phone-composite">
                    <div class="whmcs-phone-prefix-wrap">
                        <span id="whmcsPhoneFlag" class="whmcs-flag-icon" style="background-image:url('https://flagcdn.com/w20/{{ strtolower($selectedPhoneCountry) }}.png');"></span>
                        <span id="whmcsPhoneDial" class="whmcs-dial-text">{{ $phonePrefixes[$selectedPhoneCountry] }} &#9662;</span>
                        <select name="phone_country" id="whmcsPhoneCountrySelect" aria-label="{{ 'Phone Number' }}" onchange="whmcsUpdatePhonePrefix(this)">
                            @foreach($phonePrefixes as $iso => $dial)
                                <option value="{{ $iso }}" data-dial="{{ $dial }}" @selected($selectedPhoneCountry === $iso)>{{ (\App\Support\Countries::ALL[$iso] ?? $iso).' ('.$dial.')' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <input type="text" id="f-phonenumber" name="phonenumber" value="{{ request('phonenumber') }}" placeholder="{{ '201-555-0123' }}">
                </div>
            </div>

            <div class="whmcs-top-field">
                <label for="f-clientgroupid">{{ 'Client Group' }}</label>
                <select id="f-clientgroupid" name="clientgroupid" class="whmcs-ctl">
                    <option value="">{{ 'Any' }}</option>
                    @foreach($groups as $group)
                        <option value="{{ $group->id }}" @selected($selectedGroupId !== '' && (int) $selectedGroupId === (int) $group->id)>{{ $group->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="whmcs-top-field" style="flex: 0.9 1 135px;">
                <label for="f-status">{{ 'Status' }}</label>
                <select id="f-status" name="status" class="whmcs-ctl">
                    <option value="">{{ 'Any' }}</option>
                    <option value="active" @selected(strtolower((string) request('status')) === 'active')>{{ 'Active' }}</option>
                    <option value="inactive" @selected(strtolower((string) request('status')) === 'inactive')>{{ 'Inactive' }}</option>
                    <option value="closed" @selected(strtolower((string) request('status')) === 'closed')>{{ 'Closed' }}</option>
                </select>
            </div>

            <div class="whmcs-top-actions">
                <button type="button" id="btnClientAdvanced" class="whmcs-btn-advanced @if($hasAdvancedFilters) is-open @endif" onclick="whmcsToggleClientAdvanced()">
                    <i class="fas fa-plus" aria-hidden="true"></i> {{ 'Advanced' }}
                </button>
                <button type="submit" class="whmcs-btn-search">
                    <i class="fas fa-search" aria-hidden="true"></i> {{ 'Search' }}
                </button>
            </div>
        </div>

        <div id="whmcsClientAdvanced" class="whmcs-adv-panel" style="display: {{ $hasAdvancedFilters ? 'block' : 'none' }};">
            <div class="whmcs-adv-cols">
                {{-- Column 1 --}}
                <div class="whmcs-adv-col">
                    <div class="whmcs-adv-field">
                        <label for="adv-address1">{{ 'Address 1' }}</label>
                        <input type="text" id="adv-address1" name="address1" value="{{ request('address1') }}" class="whmcs-ctl">
                    </div>
                    <div class="whmcs-adv-field">
                        <label for="adv-address2">{{ 'Address 2' }}</label>
                        <input type="text" id="adv-address2" name="address2" value="{{ request('address2') }}" class="whmcs-ctl">
                    </div>
                    <div class="whmcs-adv-field">
                        <label for="adv-city">{{ 'City' }}</label>
                        <input type="text" id="adv-city" name="city" value="{{ request('city') }}" class="whmcs-ctl">
                    </div>
                    <div class="whmcs-adv-field">
                        <label for="adv-state">{{ 'State/Region' }}</label>
                        <input type="text" id="adv-state" name="state" value="{{ request('state') }}" class="whmcs-ctl">
                    </div>
                    <div class="whmcs-adv-field">
                        <label for="adv-postcode">{{ 'Postcode' }}</label>
                        <input type="text" id="adv-postcode" name="postcode" value="{{ request('postcode') }}" class="whmcs-ctl">
                    </div>
                    <div class="whmcs-adv-field">
                        <label for="adv-country">{{ 'Country' }}</label>
                        <select id="adv-country" name="country" class="whmcs-ctl">
                            <option value="">{{ 'Any' }}</option>
                            @foreach(\App\Support\Countries::all() as $isoCode => $countryName)
                                <option value="{{ $isoCode }}" @selected(strtoupper((string) request('country')) === $isoCode)>{{ $countryName }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Column 2 --}}
                <div class="whmcs-adv-col">
                    <div class="whmcs-adv-field">
                        <label for="adv-paymentmethod">{{ 'Payment Method' }}</label>
                        <select id="adv-paymentmethod" name="paymentmethod" class="whmcs-ctl">
                            <option value="">{{ 'Any' }}</option>
                            @foreach($paymentMethods as $pm)
                                <option value="{{ $pm }}" @selected((string) request('paymentmethod') === (string) $pm)>{{ \payment_method_label($pm) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="whmcs-adv-field">
                        <label for="adv-cardtype">{{ 'Credit Card Type' }}</label>
                        <select id="adv-cardtype" name="cardtype" class="whmcs-ctl">
                            <option value="">{{ 'Any' }}</option>
                            @foreach(['Visa', 'MasterCard', 'American Express', 'Discover', 'JCB', 'Diners Club'] as $ccType)
                                <option value="{{ $ccType }}" @selected((string) request('cardtype') === $ccType)>{{ $ccType }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="whmcs-adv-field">
                        <label for="adv-cardlastfour">{{ 'Credit Card Last Four' }}</label>
                        <input type="text" id="adv-cardlastfour" name="cardlastfour" value="{{ request('cardlastfour') }}" maxlength="4" class="whmcs-ctl">
                    </div>
                    <div class="whmcs-adv-field">
                        <label for="adv-autocc">{{ 'Automatic Credit Card Billing' }}</label>
                        <select id="adv-autocc" name="autocc" class="whmcs-ctl">
                            <option value="">{{ 'Any' }}</option>
                            <option value="Enabled" @selected(strtolower((string) request('autocc')) === 'enabled')>{{ 'Enabled' }}</option>
                            <option value="Disabled" @selected(strtolower((string) request('autocc')) === 'disabled')>{{ 'Disabled' }}</option>
                        </select>
                    </div>
                    <div class="whmcs-adv-field">
                        <label for="adv-creditbalance">{{ 'Credit Balance' }}</label>
                        <input type="text" id="adv-creditbalance" name="creditbalance" value="{{ request('creditbalance') }}" class="whmcs-ctl">
                    </div>
                    <div class="whmcs-adv-field">
                        <label for="adv-currency">{{ 'Currency' }}</label>
                        <select id="adv-currency" name="currency_id" class="whmcs-ctl">
                            <option value="">{{ 'Any' }}</option>
                            @foreach($currencies as $cur)
                                <option value="{{ $cur->id }}" @selected((string) request('currency_id') === (string) $cur->id)>{{ $cur->code }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Column 3 --}}
                <div class="whmcs-adv-col">
                    <div class="whmcs-adv-field">
                        <label for="adv-signupdate">{{ 'Signup Date' }}</label>
                        <div class="whmcs-signup-wrap">
                            <span class="whmcs-signup-icon"><i class="far fa-calendar-alt" aria-hidden="true"></i></span>
                            <input type="text" id="adv-signupdate" name="signupdate" value="{{ request('signupdate') }}">
                        </div>
                    </div>
                    <div class="whmcs-adv-field">
                        <label for="adv-language">{{ 'Language' }}</label>
                        <select id="adv-language" name="language" class="whmcs-ctl">
                            <option value="">{{ 'Any' }}</option>
                            @foreach($languages as $lang)
                                <option value="{{ $lang->code }}" @selected((string) request('language') === (string) $lang->code)>{{ $lang->name ?? $lang->native_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="whmcs-adv-field">
                        <label for="adv-marketingoptin">{{ 'Marketing Emails Opt-in' }}</label>
                        <select id="adv-marketingoptin" name="marketingoptin" class="whmcs-ctl">
                            <option value="">{{ 'Any' }}</option>
                            <option value="Opted-In" @selected(strtolower((string) request('marketingoptin')) === 'opted-in')>{{ 'Opted-In' }}</option>
                            <option value="Opted-Out" @selected(strtolower((string) request('marketingoptin')) === 'opted-out')>{{ 'Opted-Out' }}</option>
                        </select>
                    </div>
                    <div class="whmcs-adv-field">
                        <label for="adv-autostatusupdate">{{ 'Automatic Status Update' }}</label>
                        <select id="adv-autostatusupdate" name="autostatusupdate" class="whmcs-ctl">
                            <option value="">{{ 'Any' }}</option>
                            <option value="Enabled" @selected(strtolower((string) request('autostatusupdate')) === 'enabled')>{{ 'Enabled' }}</option>
                            <option value="Disabled" @selected(strtolower((string) request('autostatusupdate')) === 'disabled')>{{ 'Disabled' }}</option>
                        </select>
                    </div>
                </div>

                {{-- Column 4 --}}
                <div class="whmcs-adv-col">
                    <div class="whmcs-adv-field">
                        <label for="adv-taxexempt">{{ 'Tax Exempt Status' }}</label>
                        <select id="adv-taxexempt" name="taxexempt" class="whmcs-ctl">
                            <option value="">{{ 'Any' }}</option>
                            <option value="Exempt" @selected(strtolower((string) request('taxexempt')) === 'exempt')>{{ 'Exempt' }}</option>
                            <option value="Non-exempt" @selected(strtolower((string) request('taxexempt')) === 'non-exempt')>{{ 'Non-exempt' }}</option>
                        </select>
                    </div>
                    <div class="whmcs-adv-field">
                        <label for="adv-latefees">{{ 'Late Fees' }}</label>
                        <select id="adv-latefees" name="latefees" class="whmcs-ctl">
                            <option value="">{{ 'Any' }}</option>
                            <option value="Enabled" @selected(strtolower((string) request('latefees')) === 'enabled')>{{ 'Enabled' }}</option>
                            <option value="Disabled" @selected(strtolower((string) request('latefees')) === 'disabled')>{{ 'Disabled' }}</option>
                        </select>
                    </div>
                    <div class="whmcs-adv-field">
                        <label for="adv-overduenotices">{{ 'Overdue Notices' }}</label>
                        <select id="adv-overduenotices" name="overduenotices" class="whmcs-ctl">
                            <option value="">{{ 'Any' }}</option>
                            <option value="Enabled" @selected(strtolower((string) request('overduenotices')) === 'enabled')>{{ 'Enabled' }}</option>
                            <option value="Disabled" @selected(strtolower((string) request('overduenotices')) === 'disabled')>{{ 'Disabled' }}</option>
                        </select>
                    </div>
                    <div class="whmcs-adv-field">
                        <label for="adv-separateinvoices">{{ 'Separate Invoices' }}</label>
                        <select id="adv-separateinvoices" name="separateinvoices" class="whmcs-ctl">
                            <option value="">{{ 'Any' }}</option>
                            <option value="Enabled" @selected(strtolower((string) request('separateinvoices')) === 'enabled')>{{ 'Enabled' }}</option>
                            <option value="Disabled" @selected(strtolower((string) request('separateinvoices')) === 'disabled')>{{ 'Disabled' }}</option>
                        </select>
                    </div>
                </div>
            </div>

            @if($customFields->isNotEmpty())
            <div class="whmcs-adv-cf-grid">
                @foreach($customFields as $cf)
                <div class="whmcs-adv-field">
                    <label for="adv-cf-{{ $cf->id }}">{{ $cf->field_name }}</label>
                    @if(in_array(strtolower((string) $cf->field_type), ['select', 'dropdown'], true))
                        @php
                            $opts = array_filter(array_map('trim', explode(',', (string) $cf->field_options)));
                        @endphp
                        <select id="adv-cf-{{ $cf->id }}" name="customfield[{{ $cf->id }}]" class="whmcs-ctl">
                            <option value="">{{ 'Any' }}</option>
                            @foreach($opts as $opt)
                                <option value="{{ $opt }}" @selected((string) ($customFieldInput[$cf->id] ?? '') === $opt)>{{ $opt }}</option>
                            @endforeach
                        </select>
                    @else
                        <input type="text" id="adv-cf-{{ $cf->id }}" name="customfield[{{ $cf->id }}]" value="{{ $customFieldInput[$cf->id] ?? '' }}" class="whmcs-ctl">
                    @endif
                </div>
                @endforeach
            </div>
            @endif
        </div>
    </div>
</form>

<div class="whmcs-clients-meta-bar">
    <div>
        {{ $clients->total() }} {{ 'Records Found' }}@if($clients->total() > 0), {{ 'Showing' }} {{ $firstRecord }} {{ 'to' }} {{ $lastRecord }}@endif
    </div>
    <div class="whmcs-clients-meta-right">
        <span>{{ 'Jump to Page:' }}</span>
        <a href="{{ $toggleHideUrl }}" class="whmcs-inactive-pill">
            @if($hideInactive)
                <span class="sw-on">{{ 'ON' }}</span>
                <span class="sw-label">{{ 'Hide Inactive Clients' }} ({{ $inactiveCount }})</span>
            @else
                <span class="sw-label">{{ 'Hide Inactive Clients' }} ({{ $inactiveCount }})</span>
                <span class="sw-off">{{ 'OFF' }}</span>
            @endif
        </a>
        <select class="whmcs-page-select" aria-label="{{ 'Jump to Page:' }}" onchange="whmcsClientsJumpToPage(this.value)">
            @for($p = 1; $p <= max(1, $clients->lastPage()); $p++)
                <option value="{{ $p }}" @selected($clients->currentPage() === $p)>{{ $p }}</option>
            @endfor
        </select>
    </div>
</div>

<form method="GET" action="{{ route('admin.bulk.mass-email') }}" id="whmcsClientsBulkForm">
    <div class="whmcs-table-scroll">
        <table class="datatable whmcs-clients-table" width="100%" border="0" cellspacing="1" cellpadding="3">
            <thead>
                <tr>
                    <th style="width:28px;">
                        <input type="checkbox" onclick="whmcsToggleAllClients(this)" aria-label="{{ 'With Selected:' }}">
                    </th>
                    <th style="width:58px;">
                        <a href="{{ $sortUrl('id') }}">
                            {{ 'ID' }}
                            @if($sortField === 'id')
                                <i class="fas fa-caret-{{ $sortDir === 'asc' ? 'up' : 'down' }}" aria-hidden="true"></i>
                            @endif
                        </a>
                    </th>
                    <th>
                        <a href="{{ $sortUrl('first_name') }}">
                            {{ 'First Name' }}
                            @if($sortField === 'first_name')
                                <i class="fas fa-caret-{{ $sortDir === 'asc' ? 'up' : 'down' }}" aria-hidden="true"></i>
                            @endif
                        </a>
                    </th>
                    <th>
                        <a href="{{ $sortUrl('last_name') }}">
                            {{ 'Last Name' }}
                            @if($sortField === 'last_name')
                                <i class="fas fa-caret-{{ $sortDir === 'asc' ? 'up' : 'down' }}" aria-hidden="true"></i>
                            @endif
                        </a>
                    </th>
                    <th>
                        <a href="{{ $sortUrl('company_name') }}">
                            {{ 'Company Name' }}
                            @if($sortField === 'company_name')
                                <i class="fas fa-caret-{{ $sortDir === 'asc' ? 'up' : 'down' }}" aria-hidden="true"></i>
                            @endif
                        </a>
                    </th>
                    <th>
                        <a href="{{ $sortUrl('email') }}">
                            {{ 'Email Address' }}
                            @if($sortField === 'email')
                                <i class="fas fa-caret-{{ $sortDir === 'asc' ? 'up' : 'down' }}" aria-hidden="true"></i>
                            @endif
                        </a>
                    </th>
                    <th style="width:82px;">
                        <a href="{{ $sortUrl('services') }}">
                            {{ 'Services' }}
                            @if($sortField === 'services')
                                <i class="fas fa-caret-{{ $sortDir === 'asc' ? 'up' : 'down' }}" aria-hidden="true"></i>
                            @endif
                        </a>
                    </th>
                    <th style="width:95px;">
                        <a href="{{ $sortUrl('created_at') }}">
                            {{ 'Created' }}
                            @if($sortField === 'created_at')
                                <i class="fas fa-caret-{{ $sortDir === 'asc' ? 'up' : 'down' }}" aria-hidden="true"></i>
                            @endif
                        </a>
                    </th>
                    <th style="width:74px;">
                        <a href="{{ $sortUrl('status') }}">
                            {{ 'Status' }}
                            @if($sortField === 'status')
                                <i class="fas fa-caret-{{ $sortDir === 'asc' ? 'up' : 'down' }}" aria-hidden="true"></i>
                            @endif
                        </a>
                    </th>
                </tr>
            </thead>
            <tbody>
                @forelse($clients as $client)
                    @php
                        $statusVal = is_object($client->status) ? $client->status->value : (string) $client->status;
                        $groupColor = trim((string) ($client->group?->color ?? ''));
                        $hasGroupBg = $groupColor !== '' && ! in_array(strtolower($groupColor), ['#ffffff', '#fff', 'white'], true);
                    @endphp
                    <tr>
                        <td style="text-align:center;">
                            <input type="checkbox" name="client_ids[]" value="{{ $client->id }}" class="whmcs-client-cb" aria-label="{{ $client->full_name }}">
                        </td>
                        <td style="text-align:center;">
                            <a href="{{ route('admin.clients.show', $client) }}" @if($hasGroupBg) style="background-color:{{ $groupColor }};padding:0 3px;color:#000;" @endif>{{ $client->id }}</a>
                        </td>
                        <td>
                            <a href="{{ route('admin.clients.show', $client) }}" @if($hasGroupBg) style="background-color:{{ $groupColor }};padding:0 3px;color:#000;" @endif>{{ $client->first_name }}</a>
                            @if(request()->filled('search'))
                                <span style="display:none;" data-section="{{ __('admin.clients.tab_domains') }}">{{ $client->knownDomains()->implode(', ') }}</span>
                            @endif
                        </td>
                        <td>
                            <a href="{{ route('admin.clients.show', $client) }}" @if($hasGroupBg) style="background-color:{{ $groupColor }};padding:0 3px;color:#000;" @endif>{{ $client->last_name }}</a>
                        </td>
                        <td>{{ $client->company_name ?? '' }}</td>
                        <td><a href="mailto:{{ $client->email }}">{{ $client->email }}</a></td>
                        <td style="text-align:center;">{{ (int) ($client->active_services_count ?? 0) }} ({{ (int) ($client->services_count ?? 0) }})</td>
                        <td style="text-align:center;">{{ $client->created_at?->format('d/m/Y') ?? '' }}</td>
                        <td style="text-align:center;">
                            <span class="whmcs-client-status status-{{ strtolower($statusVal) }}">{{ status_label($statusVal) }}</span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" style="text-align:center;padding:20px;color:#777;">{{ __('admin.clients.no_clients') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="whmcs-with-selected">
        <span>{{ 'With Selected:' }}</span>
        <button type="submit" class="btn btn-default btn-sm" style="font-weight:400;padding:4px 10px;">{{ 'Send Message' }}</button>
    </div>
</form>

@if($clients->lastPage() > 1)
<div class="whmcs-pagination-wrap">
    <ul class="whmcs-pagination">
        @if($clients->onFirstPage())
            <li class="disabled"><span>&laquo; {{ 'Previous Page' }}</span></li>
        @else
            <li><a href="{{ $clients->previousPageUrl() }}">&laquo; {{ 'Previous Page' }}</a></li>
        @endif

        @for($p = 1; $p <= $clients->lastPage(); $p++)
            @if($p === $clients->currentPage())
                <li class="active"><span>{{ $p }}</span></li>
            @else
                <li><a href="{{ $clients->url($p) }}">{{ $p }}</a></li>
            @endif
        @endfor

        @if($clients->hasMorePages())
            <li><a href="{{ $clients->nextPageUrl() }}">{{ 'Next Page' }} &raquo;</a></li>
        @else
            <li class="disabled"><span>{{ 'Next Page' }} &raquo;</span></li>
        @endif
    </ul>
</div>
@endif

<script>
    function whmcsToggleClientAdvanced() {
        var panel = document.getElementById('whmcsClientAdvanced');
        var btn = document.getElementById('btnClientAdvanced');
        if (!panel || !btn) return;
        var open = panel.style.display === 'none';
        panel.style.display = open ? 'block' : 'none';
        btn.classList.toggle('is-open', open);
    }

    function whmcsUpdatePhonePrefix(sel) {
        var opt = sel.options[sel.selectedIndex];
        if (!opt) return;
        var iso = (sel.value || 'US').toLowerCase();
        var dial = opt.getAttribute('data-dial') || '+1';
        var flagEl = document.getElementById('whmcsPhoneFlag');
        var dialEl = document.getElementById('whmcsPhoneDial');
        if (flagEl) {
            flagEl.style.backgroundImage = "url('https://flagcdn.com/w20/" + iso + ".png')";
        }
        if (dialEl) {
            dialEl.innerHTML = dial + ' &#9662;';
        }
    }

    function whmcsToggleAllClients(master) {
        document.querySelectorAll('.whmcs-client-cb').forEach(function (cb) {
            cb.checked = master.checked;
        });
    }

    function whmcsClientsJumpToPage(page) {
        var url = new URL(window.location.href);
        url.searchParams.set('page', page);
        window.location.href = url.toString();
    }
</script>
@endsection
