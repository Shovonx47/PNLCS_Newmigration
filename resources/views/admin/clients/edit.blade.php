@extends('admin.layouts.app')
@section('title', __('admin.clients.edit_client') . ': ' . $client->full_name)
@section('content')
<style>
    .whmcs-profile-top-actions {
        display: flex;
        justify-content: flex-end;
        margin-bottom: 10px;
    }
    table.whmcs-profile-form {
        width: 100%;
        border-collapse: separate;
        border-spacing: 2px;
        background: #fff;
    }
    table.whmcs-profile-form td.fieldlabel {
        background: #efefef;
        text-align: right;
        padding: 6px 10px;
        font-size: 12px;
        color: #333;
        font-weight: 400;
        vertical-align: middle;
    }
    table.whmcs-profile-form td.fieldarea {
        background: #f9f9f9;
        padding: 5px 8px;
        font-size: 12.5px;
        color: #333;
        vertical-align: middle;
    }
    table.whmcs-profile-form .form-control {
        height: 30px;
        padding: 4px 8px;
        font-size: 12.5px;
        border: 1px solid #ccc;
        border-radius: 3px;
        background: #fff;
        color: #333;
    }
    table.whmcs-profile-form textarea.form-control {
        height: auto;
        min-height: 64px;
    }
    .whmcs-optional-hint {
        color: #999;
        font-size: 11px;
        margin-left: 6px;
        white-space: nowrap;
    }
    .whmcs-inline-row {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 4px;
    }
    .whmcs-phone-group {
        display: inline-flex;
        align-items: stretch;
        border: 1px solid #ccc;
        border-radius: 3px;
        background: #fff;
        overflow: hidden;
        max-width: 100%;
    }
    .whmcs-phone-prefix-wrap {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 0 6px;
        background: #f8f8f8;
        border-right: 1px solid #ddd;
    }
    .whmcs-phone-prefix-wrap select {
        border: 0 !important;
        background: transparent !important;
        height: 28px !important;
        padding: 0 2px !important;
        font-size: 12px !important;
        width: auto !important;
        outline: none;
    }
    .whmcs-phone-group input[name="phone_number"] {
        border: 0 !important;
        height: 28px !important;
        padding: 4px 8px !important;
        width: 155px;
        outline: none;
    }
    .whmcs-email-prefs {
        display: flex;
        flex-direction: column;
        gap: 4px;
        padding: 2px 0;
    }
    .whmcs-email-prefs label {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-weight: 400;
        font-size: 12.5px;
        color: #333;
        margin: 0;
        cursor: pointer;
    }
    .whmcs-checkall-btn {
        background: none;
        border: 0;
        padding: 0;
        margin-top: 4px;
        color: #666;
        font-size: 11.5px;
        cursor: pointer;
        align-self: flex-start;
    }
    .whmcs-checkall-btn:hover {
        color: #1a4d80;
        text-decoration: underline;
    }
    .whmcs-acv-status {
        display: inline-block;
        padding: 3px 7px;
        font-size: 10.5px;
        font-weight: 700;
        color: #fff;
        border-radius: 3px;
        text-transform: uppercase;
        vertical-align: middle;
        margin-right: 4px;
    }
    .whmcs-acv-status.pending { background: #f0ad4e; }
    .whmcs-acv-status.verified { background: #5cb85c; }
    .whmcs-acv-status.declined { background: #d9534f; }
    .whmcs-acv-status.not_started { background: #999; }
    .whmcs-acv-view-btn {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 9px;
        font-size: 11.5px;
        font-weight: 600;
        color: #fff !important;
        background: #5bc0de;
        border: 1px solid #46b8da;
        border-radius: 3px;
        text-decoration: none !important;
    }
    .whmcs-acv-view-btn:hover {
        background: #31b0d5;
    }
    .whmcs-settings-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 10px 18px;
        padding: 4px 0;
    }
    @media (max-width: 900px) {
        .whmcs-settings-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 600px) {
        .whmcs-settings-grid { grid-template-columns: 1fr; }
    }
    .whmcs-setting-item {
        display: flex;
        align-items: center;
        gap: 9px;
        font-size: 12.5px;
        color: #333;
    }
    .whmcs-bs-switch {
        position: relative;
        display: inline-flex;
        align-items: center;
        width: 56px;
        height: 24px;
        border: 1px solid #ccc;
        border-radius: 3px;
        overflow: hidden;
        cursor: pointer;
        user-select: none;
        flex-shrink: 0;
        background: #fff;
        font-size: 10.5px;
        font-weight: 700;
    }
    .whmcs-bs-switch input.whmcs-real-cb {
        position: absolute;
        opacity: 0;
        width: 0;
        height: 0;
        pointer-events: none;
    }
    .whmcs-bs-switch .sw-on,
    .whmcs-bs-switch .sw-off {
        flex: 1;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: background-color 0.15s;
    }
    .whmcs-bs-switch.is-on .sw-on {
        background: #337ab7;
        color: #fff;
    }
    .whmcs-bs-switch.is-on .sw-off {
        background: #fff;
        color: transparent;
    }
    .whmcs-bs-switch:not(.is-on) .sw-on {
        background: #fff;
        color: transparent;
    }
    .whmcs-bs-switch:not(.is-on) .sw-off {
        background: #eee;
        color: #333;
        border-left: 1px solid #d5d5d5;
    }
    .whmcs-sr-only {
        position: absolute;
        width: 1px;
        height: 1px;
        padding: 0;
        margin: -1px;
        overflow: hidden;
        clip: rect(0,0,0,0);
        border: 0;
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
    .whmcs-modal-backdrop.open { display: flex; }
    .whmcs-modal-dialog {
        width: 560px;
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
    .whmcs-modal-body { padding: 14px; font-size: 13px; max-height: 400px; overflow-y: auto; }
    .whmcs-modal-ftr { padding: 10px 14px; background: #f5f5f5; border-top: 1px solid #ddd; display: flex; justify-content: flex-end; gap: 8px; }
</style>

@include('admin.clients.partials.client-tabs', ['client' => $client, 'activeTab' => 'profile', 'switcherClients' => $switcherClients ?? null, 'notesCount' => $notesCount ?? 0])

@php
    [$resolvedPrefix, $resolvedLocalPhone] = $client->splitPhoneParts();
    $selectedPrefix = old('phone_prefix', $resolvedPrefix ?: '+880');
    $selectedLocalPhone = old('phone_number', $resolvedLocalPhone);
    $countryCode = strtoupper((string) old('country', $client->country ?: 'BD'));
    $clientCurrencyId = (int) old('currency_id', $client->currency_id ?: $currencies->firstWhere('is_default', true)?->id);
    $rawLang = strtolower((string) old('language', $client->language));
@endphp

<div class="tab-content client-tabs">
    <div class="tab-pane active">
        <div class="whmcs-profile-top-actions">
            <button type="button" class="btn btn-default btn-sm" onclick="openWhmcsConsentModal()">
                {{ __('admin.clients.view_marketing_consent_history') }}
            </button>
        </div>

        @if($errors->any())
        <div style="padding:10px 15px;background:#f2dede;border:1px solid #ebccd1;border-radius:4px;color:#a94442;margin-bottom:14px;font-size:13px;">
            @foreach($errors->all() as $e)<div>&bull; {{ $e }}</div>@endforeach
        </div>
        @endif

        <form method="POST" action="{{ route('admin.clients.update', $client) }}">
            @csrf @method('PUT')
            <input type="hidden" name="has_profile_switches" value="1">

            <table class="form whmcs-profile-form" width="100%" border="0" cellspacing="2" cellpadding="3">
                <tr>
                    <td width="15%" class="fieldlabel">{{ __('common.form.first_name') }}</td>
                    <td width="35%" class="fieldarea">
                        <input type="text" name="first_name" value="{{ old('first_name', $client->first_name) }}" required class="form-control input-250">
                    </td>
                    <td width="15%" class="fieldlabel">{{ __('admin.clients.address_1_label') }}</td>
                    <td width="35%" class="fieldarea">
                        <input type="text" name="address1" value="{{ old('address1', $client->address1) }}" class="form-control input-300">
                    </td>
                </tr>
                <tr>
                    <td class="fieldlabel">{{ __('common.form.last_name') }}</td>
                    <td class="fieldarea">
                        <input type="text" name="last_name" value="{{ old('last_name', $client->last_name) }}" required class="form-control input-250">
                    </td>
                    <td class="fieldlabel">{{ __('admin.clients.address_2_label') }}</td>
                    <td class="fieldarea">
                        <div class="whmcs-inline-row">
                            <input type="text" name="address2" value="{{ old('address2', $client->address2) }}" class="form-control input-250">
                            <span class="whmcs-optional-hint">{{ __('admin.clients.optional_label') }}</span>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td class="fieldlabel">{{ __('admin.clients.company_name_label') }}</td>
                    <td class="fieldarea">
                        <div class="whmcs-inline-row">
                            <input type="text" name="company_name" value="{{ old('company_name', $client->company_name) }}" class="form-control input-250">
                            <span class="whmcs-optional-hint">{{ __('admin.clients.optional_label') }}</span>
                        </div>
                    </td>
                    <td class="fieldlabel">{{ __('common.form.city') }}</td>
                    <td class="fieldarea">
                        <input type="text" name="city" value="{{ old('city', $client->city) }}" class="form-control input-250">
                    </td>
                </tr>
                <tr>
                    <td class="fieldlabel">{{ __('admin.clients.email_address_label') }}</td>
                    <td class="fieldarea">
                        <input type="email" name="email" value="{{ old('email', $client->email) }}" required class="form-control input-300">
                    </td>
                    <td class="fieldlabel">{{ __('admin.clients.state_region_label') }}</td>
                    <td class="fieldarea">
                        <select id="state-select" class="form-control select-inline" style="display:none !important;">
                            <option value="">{{ __('common.none') }}</option>
                            @foreach(\App\Support\Countries::PL_STATES as $voivodeship)
                            <option value="{{ $voivodeship }}" {{ old('state', $client->state) === $voivodeship ? 'selected' : '' }}>{{ $voivodeship }}</option>
                            @endforeach
                        </select>
                        <input type="text" name="state" id="state-input" value="{{ old('state', $client->state) }}" class="form-control input-250">
                    </td>
                </tr>
                <tr>
                    <td class="fieldlabel">{{ __('common.form.new_password') }}</td>
                    <td class="fieldarea">
                        <div style="display:flex;gap:4px;align-items:center;flex-wrap:wrap;">
                            <input type="password" name="password" id="pw-input" class="form-control input-200" style="flex:1;min-width:130px;" autocomplete="new-password" oninput="checkStrength(this.value)">
                            <button type="button" onclick="generatePassword()" class="btn btn-default btn-xs" style="height:28px;" title="{{ __('admin.clients.generate_password') }}">&#x1F512;</button>
                            <button type="button" onclick="togglePw('pw-input')" class="btn btn-default btn-xs" style="height:28px;" title="{{ __('common.actions.toggle') }}">&#128065;</button>
                        </div>
                    </td>
                    <td class="fieldlabel">{{ __('common.form.postcode') }}</td>
                    <td class="fieldarea">
                        <input type="text" name="postcode" value="{{ old('postcode', $client->postcode) }}" class="form-control input-150">
                    </td>
                </tr>
                <tr>
                    <td class="fieldlabel">{{ __('common.form.password_confirm') }}</td>
                    <td class="fieldarea">
                        <input type="password" name="password_confirmation" id="pw-confirm" class="form-control input-250" autocomplete="new-password">
                        <div id="pwBarWrap" style="height:3px;border-radius:999px;background:#e5e5e5;overflow:hidden;margin-top:3px;display:none;"><div id="pwBar" style="height:100%;width:0;"></div></div>
                        <div id="pwHint" style="font-size:10.5px;color:#888;margin-top:1px;"></div>
                    </td>
                    <td class="fieldlabel">{{ __('common.form.country') }}</td>
                    <td class="fieldarea">
                        <select name="country" id="country" class="form-control select-inline">
                            @foreach(\App\Support\Countries::all() as $code => $name)
                            <option value="{{ $code }}" {{ $countryCode === $code ? 'selected' : '' }}>{{ $name }}</option>
                            @endforeach
                        </select>
                    </td>
                </tr>
                <tr>
                    <td class="fieldlabel">{{ __('common.form.language') }}</td>
                    <td class="fieldarea">
                        <select name="language" class="form-control select-inline">
                            <option value="">{{ __('admin.clients.default_option') }}</option>
                            @foreach($languages ?? [] as $lang)
                            @php
                                $isLangMatch = $rawLang !== ''
                                    && ($rawLang === strtolower((string) $lang->code) || $rawLang === strtolower((string) $lang->name));
                            @endphp
                            <option value="{{ $lang->code }}" @if($isLangMatch) selected @endif>{{ $lang->name }}</option>
                            @endforeach
                        </select>
                    </td>
                    <td class="fieldlabel">{{ __('admin.clients.phone_number_label') }}</td>
                    <td class="fieldarea">
                        <div class="whmcs-phone-group">
                            <div class="whmcs-phone-prefix-wrap">
                                <span id="whmcsPhoneFlag" style="font-size:13px;">{{ $countryCode === 'BD' ? '🇧🇩' : '🌐' }}</span>
                                <select name="phone_prefix" id="phone_prefix">
                                    @foreach(\App\Support\Countries::PHONE_PREFIXES as $code => $prefix)
                                    <option value="{{ $prefix }}" data-cc="{{ $code }}" @if($selectedPrefix == $prefix && ($code === $countryCode || ! collect(\App\Support\Countries::PHONE_PREFIXES)->has($countryCode))) selected @elseif($selectedPrefix == $prefix) data-match="1" @endif>{{ $prefix }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <input type="text" name="phone_number" value="{{ $selectedLocalPhone }}">
                        </div>
                    </td>
                </tr>
                <tr>
                    <td class="fieldlabel">{{ __('common.form.status') }}</td>
                    <td class="fieldarea">
                        <select name="status" class="form-control select-inline">
                            <option value="active" {{ old('status', $client->status->value) == 'active' ? 'selected' : '' }}>{{ __('common.status.active') }}</option>
                            <option value="inactive" {{ old('status', $client->status->value) == 'inactive' ? 'selected' : '' }}>{{ __('common.status.inactive') }}</option>
                            <option value="closed" {{ old('status', $client->status->value) == 'closed' ? 'selected' : '' }}>{{ __('common.status.closed') }}</option>
                        </select>
                    </td>
                    <td class="fieldlabel">{{ __('common.form.default_payment_method') }}</td>
                    <td class="fieldarea">
                        <select name="default_payment_method" class="form-control select-inline">
                            <option value="">{{ __('admin.clients.select_to_change_default') }}</option>
                            @foreach($paymentMethods as $pm)
                            <option value="{{ $pm }}" {{ old('default_payment_method', $client->default_payment_method) == $pm ? 'selected' : '' }}>{{ \payment_method_label($pm) }}</option>
                            @endforeach
                        </select>
                    </td>
                </tr>
                <tr>
                    <td class="fieldlabel">{{ __('admin.clients.client_group_label') }}</td>
                    <td class="fieldarea">
                        <select name="group_id" class="form-control select-inline">
                            <option value="">{{ __('common.none') }}</option>
                            @foreach($groups as $g)
                            <option value="{{ $g->id }}" @selected((string) old('group_id', $client->group_id) === (string) $g->id)>{{ $g->name }}</option>
                            @endforeach
                        </select>
                    </td>
                    <td class="fieldlabel">{{ __('admin.clients.billing_contact') }}</td>
                    <td class="fieldarea">
                        <select name="billing_contact_id" class="form-control select-inline">
                            <option value="">{{ __('admin.clients.default_option') }}</option>
                            @foreach($client->contacts as $contact)
                            <option value="{{ $contact->id }}" @selected((string) old('billing_contact_id', $client->billing_contact_id) === (string) $contact->id)>{{ $contact->full_name }}</option>
                            @endforeach
                        </select>
                    </td>
                </tr>
                <tr>
                    <td class="fieldlabel">{{ __('common.form.billing_email') }}</td>
                    <td class="fieldarea">
                        <input type="email" name="billing_email" value="{{ old('billing_email', $client->billing_email) }}" class="form-control input-300">
                    </td>
                    <td class="fieldlabel">{{ __('common.form.currency') }}</td>
                    <td class="fieldarea">
                        <select name="currency_id" class="form-control select-inline">
                            @foreach($currencies as $c)
                            <option value="{{ $c->id }}" @selected($clientCurrencyId === (int) $c->id)>{{ $c->code }}</option>
                            @endforeach
                        </select>
                    </td>
                </tr>
                <tr>
                    <td class="fieldlabel">{{ __('admin.clients.billing_type') }}</td>
                    <td class="fieldarea">
                        @php $clientType = old('client_type', $client->client_type) ?: 'individual'; @endphp
                        <div style="display:flex;gap:14px;align-items:center;">
                            <label style="display:inline-flex;align-items:center;gap:5px;font-weight:400;cursor:pointer;margin:0;">
                                <input type="radio" name="client_type" value="individual" {{ $clientType === 'individual' ? 'checked' : '' }}> {{ __('admin.clients.billing_type_individual') }}
                            </label>
                            <label style="display:inline-flex;align-items:center;gap:5px;font-weight:400;cursor:pointer;margin:0;">
                                <input type="radio" name="client_type" value="company" {{ $clientType === 'company' ? 'checked' : '' }}> {{ __('admin.clients.billing_type_company') }}
                            </label>
                        </div>
                    </td>
                    <td class="fieldlabel">{{ __('common.form.tax_id') }} / {{ __('admin.clients.billing_national_id') }}</td>
                    <td class="fieldarea">
                        <div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
                            <input type="text" name="tax_id" value="{{ old('tax_id', $client->tax_id) }}" maxlength="20" placeholder="{{ __('common.form.tax_id') }}" class="form-control input-150">
                            <input type="text" name="national_id" value="{{ old('national_id', $client->national_id) }}" maxlength="20" placeholder="{{ __('admin.clients.billing_national_id') }}" class="form-control input-150">
                            <x-company-lookup />
                        </div>
                    </td>
                </tr>
                <tr id="tax-office-row" style="{{ $countryCode === 'TR' ? '' : 'display:none;' }}">
                    <td class="fieldlabel">{{ __('admin.clients.billing_tax_office') }}</td>
                    <td class="fieldarea" colspan="3">
                        <input type="text" name="tax_office" value="{{ old('tax_office', $client->tax_office) }}" maxlength="100" class="form-control input-300">
                    </td>
                </tr>

                {{-- Email Notifications --}}
                <tr>
                    <td class="fieldlabel" style="vertical-align:top;padding-top:8px;">{{ __('admin.clients.email_notifications') }}</td>
                    <td class="fieldarea" colspan="3">
                        <div class="whmcs-email-prefs">
                            @php
                                $emailPrefRows = [
                                    'general' => __('admin.clients.email_pref_general'),
                                    'invoice' => __('admin.clients.email_pref_invoice'),
                                    'support' => __('admin.clients.email_pref_support'),
                                    'product' => __('admin.clients.email_pref_product'),
                                    'domain' => __('admin.clients.email_pref_domain'),
                                    'affiliate' => __('admin.clients.email_pref_affiliate'),
                                ];
                            @endphp
                            @foreach($emailPrefRows as $prefKey => $prefLabel)
                            <label>
                                <input type="checkbox" class="whmcs-email-pref-cb" name="email_preferences[{{ $prefKey }}]" value="1"
                                    @checked(old("email_preferences.{$prefKey}", $client->wantsEmailType($prefKey)))>
                                <span>{{ $prefLabel }}</span>
                            </label>
                            @endforeach
                            <button type="button" class="whmcs-checkall-btn" onclick="toggleWhmcsEmailCheckAll()">
                                {{ __('admin.clients.check_all') }}
                            </button>
                        </div>
                    </td>
                </tr>

                {{-- Custom Fields paired 2 per row --}}
                @foreach($customFields->chunk(2) as $pair)
                <tr>
                    @foreach($pair as $field)
                    @php
                        $value = old("custom_fields.{$field->id}", $field->values->first()?->value);
                    @endphp
                    <td width="15%" class="fieldlabel">{{ $field->field_name }}@if($field->required) <span style="color:#d9534f;">*</span>@endif</td>
                    <td width="35%" class="fieldarea" @if($pair->count() === 1) colspan="3" @endif>
                        @if($field->field_type === 'textarea')
                            <textarea name="custom_fields[{{ $field->id }}]" rows="3" class="form-control" @if($field->required) required @endif>{{ $value }}</textarea>
                        @elseif($field->field_type === 'select')
                            <select name="custom_fields[{{ $field->id }}]" class="form-control" style="width:100%;" @if($field->required) required @endif>
                                <option value="">{{ __('common.none') }}</option>
                                @foreach($field->options() as $opt)
                                <option value="{{ $opt }}" @if($value === $opt) selected @endif>{{ $opt }}</option>
                                @endforeach
                            </select>
                        @elseif($field->field_type === 'checkbox')
                            <label style="display:inline-flex;align-items:center;gap:6px;font-weight:400;margin:0;">
                                <input type="checkbox" name="custom_fields[{{ $field->id }}]" value="1" @if($value) checked @endif> {{ __('admin.custom_fields.checkbox_yes') }}
                            </label>
                        @elseif($field->field_type === 'number')
                            <input type="number" name="custom_fields[{{ $field->id }}]" value="{{ $value }}" class="form-control input-200" @if($field->required) required @endif>
                        @elseif($field->field_type === 'date')
                            <input type="date" name="custom_fields[{{ $field->id }}]" value="{{ $value }}" class="form-control input-200" @if($field->required) required @endif>
                        @else
                            <input type="text" name="custom_fields[{{ $field->id }}]" value="{{ $value }}" class="form-control" style="width:100%;" @if($field->regex) pattern="{{ $field->regex }}" @endif @if($field->required) required @endif>
                        @endif
                    </td>
                    @endforeach
                </tr>
                @endforeach

                {{-- Advanced Client Verification --}}
                @if(\Illuminate\Support\Facades\Route::has('admin.extensions.kyc.index'))
                @php
                    $acvSt = $acvVerification->status ?? 'not_started';
                    $acvText = match ($acvSt) {
                        'pending' => 'IN PROGRESS',
                        'verified' => 'VERIFIED',
                        'declined' => 'DECLINED',
                        default => 'NOT STARTED',
                    };
                    $acvUrl = ! empty($acvVerification?->id) && \Illuminate\Support\Facades\Route::has('admin.extensions.kyc.show')
                        ? route('admin.extensions.kyc.show', $acvVerification->id)
                        : route('admin.extensions.kyc.index', ['q' => $client->email]);
                @endphp
                <tr>
                    <td class="fieldlabel">{{ __('admin.clients.advanced_client_verification') }}</td>
                    <td class="fieldarea" colspan="3">
                        <span class="whmcs-acv-status {{ $acvSt }}">{{ $acvText }}</span>
                        <a href="{{ $acvUrl }}" class="whmcs-acv-view-btn">
                            <i class="fas fa-eye" aria-hidden="true"></i> {{ __('admin.clients.view_details') }}
                        </a>
                    </td>
                </tr>
                @endif

                {{-- Settings 3-Column ON/OFF Switch Grid --}}
                @php
                    $lateFeesOn = ! (bool) old('late_fee_overide', $client->late_fee_overide);
                    $overdueOn = ! (bool) old('overdue_notices_overide', $client->overdue_notices_overide ?? false);
                    $taxExemptOn = (bool) old('tax_exempt', $client->tax_exempt);
                    $separateInvOn = (bool) old('separate_invoices', $client->separate_invoices ?? false);
                    $disableCcOn = ! (bool) old('auto_charge', $client->auto_charge);
                    $marketingOn = (bool) old('marketing_opt_in', $marketingConsent?->email_opt_in ?? false);
                    $overrideSuspendOn = (bool) old('override_auto_suspend', $client->override_auto_suspend);
                    $statusUpdateOn = ! $overrideSuspendOn;
                    $allowSsoOn = (bool) old('allow_sso', $client->allow_sso ?? true);
                @endphp
                <tr>
                    <td class="fieldlabel">{{ __('admin.clients.settings_label') }}</td>
                    <td class="fieldarea" colspan="3">
                        <div class="whmcs-settings-grid">
                            {{-- Row 1 Col 1: Late Fees --}}
                            <div class="whmcs-setting-item">
                                <input type="hidden" name="late_fees_enabled" value="0">
                                <label class="whmcs-bs-switch {{ $lateFeesOn ? 'is-on' : '' }}" onclick="">
                                    <input type="checkbox" class="whmcs-real-cb" name="late_fees_enabled" value="1" @checked($lateFeesOn)>
                                    <span class="sw-on">{{ 'ON' }}</span>
                                    <span class="sw-off">{{ 'OFF' }}</span>
                                </label>
                                <span>{{ __('admin.clients.late_fees') }}</span>
                            </div>

                            {{-- Row 1 Col 2: Overdue Notices --}}
                            <div class="whmcs-setting-item">
                                <input type="hidden" name="overdue_notices_enabled" value="0">
                                <label class="whmcs-bs-switch {{ $overdueOn ? 'is-on' : '' }}" onclick="">
                                    <input type="checkbox" class="whmcs-real-cb" name="overdue_notices_enabled" value="1" @checked($overdueOn)>
                                    <span class="sw-on">{{ 'ON' }}</span>
                                    <span class="sw-off">{{ 'OFF' }}</span>
                                </label>
                                <span>{{ __('admin.clients.overdue_notices') }}</span>
                            </div>

                            {{-- Row 1 Col 3: Tax Exempt (exact name/value/checked preserved for ClientEditBillingFlagsTest) --}}
                            <div class="whmcs-setting-item">
                                <input type="hidden" name="tax_exempt" value="0">
                                <label class="whmcs-bs-switch {{ $taxExemptOn ? 'is-on' : '' }}" onclick="">
                                    <input type="checkbox" class="whmcs-real-cb" name="tax_exempt" value="1" @checked($taxExemptOn)>
                                    <span class="sw-on">{{ 'ON' }}</span>
                                    <span class="sw-off">{{ 'OFF' }}</span>
                                </label>
                                <span>{{ __('admin.clients.tax_exempt') }}</span>
                            </div>

                            {{-- Row 2 Col 1: Separate Invoices --}}
                            <div class="whmcs-setting-item">
                                <input type="hidden" name="separate_invoices" value="0">
                                <label class="whmcs-bs-switch {{ $separateInvOn ? 'is-on' : '' }}" onclick="">
                                    <input type="checkbox" class="whmcs-real-cb" name="separate_invoices" value="1" @checked($separateInvOn)>
                                    <span class="sw-on">{{ 'ON' }}</span>
                                    <span class="sw-off">{{ 'OFF' }}</span>
                                </label>
                                <span>{{ __('admin.clients.separate_invoices') }}</span>
                            </div>

                            {{-- Row 2 Col 2: Disable CC Processing --}}
                            <div class="whmcs-setting-item">
                                <input type="hidden" name="disable_cc_processing" value="0">
                                <label class="whmcs-bs-switch {{ $disableCcOn ? 'is-on' : '' }}" onclick="">
                                    <input type="checkbox" class="whmcs-real-cb" name="disable_cc_processing" value="1" @checked($disableCcOn)>
                                    <span class="sw-on">{{ 'ON' }}</span>
                                    <span class="sw-off">{{ 'OFF' }}</span>
                                </label>
                                <span>{{ __('admin.clients.disable_cc_processing') }}</span>
                            </div>

                            {{-- Row 2 Col 3: Marketing Emails Opt-in --}}
                            <div class="whmcs-setting-item">
                                <input type="hidden" name="marketing_opt_in" value="0">
                                <label class="whmcs-bs-switch {{ $marketingOn ? 'is-on' : '' }}" onclick="">
                                    <input type="checkbox" class="whmcs-real-cb" name="marketing_opt_in" value="1" @checked($marketingOn)>
                                    <span class="sw-on">{{ 'ON' }}</span>
                                    <span class="sw-off">{{ 'OFF' }}</span>
                                </label>
                                <span>{{ __('admin.clients.marketing_emails_opt_in') }}</span>
                            </div>

                            {{-- Row 3 Col 1: Status Update (visual ON = !override_auto_suspend; keeps exact name="override_auto_suspend" value="1" checked) --}}
                            <div class="whmcs-setting-item" title="{{ __('admin.clients.never_auto_suspend') }}">
                                <input type="hidden" name="override_auto_suspend" value="0">
                                <input type="checkbox" name="override_auto_suspend" value="1" id="overrideAutoSuspendCb" class="whmcs-sr-only" @checked($overrideSuspendOn)>
                                <span class="whmcs-bs-switch {{ $statusUpdateOn ? 'is-on' : '' }}" role="switch" aria-checked="{{ $statusUpdateOn ? 'true' : 'false' }}" onclick="toggleStatusUpdateSwitch(this)">
                                    <span class="sw-on">{{ 'ON' }}</span>
                                    <span class="sw-off">{{ 'OFF' }}</span>
                                </span>
                                <span>{{ __('admin.clients.status_update') }}</span>
                                <span class="whmcs-sr-only">{{ __('admin.clients.never_auto_suspend') }}</span>
                            </div>

                            {{-- Row 3 Col 2: Allow Single Sign-On --}}
                            <div class="whmcs-setting-item">
                                <input type="hidden" name="allow_sso" value="0">
                                <label class="whmcs-bs-switch {{ $allowSsoOn ? 'is-on' : '' }}" onclick="">
                                    <input type="checkbox" class="whmcs-real-cb" name="allow_sso" value="1" @checked($allowSsoOn)>
                                    <span class="sw-on">{{ 'ON' }}</span>
                                    <span class="sw-off">{{ 'OFF' }}</span>
                                </label>
                                <span>{{ __('admin.clients.allow_single_sign_on') }}</span>
                            </div>
                        </div>
                    </td>
                </tr>

                {{-- Admin Notes --}}
                <tr>
                    <td class="fieldlabel" style="vertical-align:top;padding-top:8px;">{{ __('admin.clients.admin_notes') }}</td>
                    <td class="fieldarea" colspan="3">
                        <textarea name="notes" rows="4" class="form-control">{{ old('notes', $client->notes) }}</textarea>
                    </td>
                </tr>
            </table>

            <div class="btn-container">
                <button type="submit" class="btn btn-primary">{{ __('common.actions.save_changes') }}</button>
                <a href="{{ route('admin.clients.show', $client) }}" class="btn btn-default">{{ __('admin.clients.cancel_changes') }}</a>
            </div>
        </form>
    </div>
</div>

{{-- Marketing Consent History Modal --}}
<div class="whmcs-modal-backdrop" id="modalMarketingConsent" onclick="if(event.target===this) closeWhmcsConsentModal()">
    <div class="whmcs-modal-dialog">
        <div class="whmcs-modal-hdr">
            <span>{{ __('admin.clients.marketing_consent_history') }}</span>
            <button type="button" onclick="closeWhmcsConsentModal()" style="background:none;border:0;color:#fff;font-size:18px;cursor:pointer;">&times;</button>
        </div>
        <div class="whmcs-modal-body">
            @if($marketingConsent)
                <p style="margin:0 0 10px;">
                    <strong>{{ __('admin.clients.marketing_emails_opt_in') }}:</strong>
                    {{ $marketingConsent->email_opt_in ? __('common.status.yes') : __('common.status.no') }}
                    ({{ $marketingConsent->source ?: '-' }})
                </p>
            @endif
            <table class="datatable" width="100%" cellspacing="1" cellpadding="4">
                <thead>
                    <tr>
                        <th>{{ __('common.table.date') }}</th>
                        <th>{{ __('common.table.description') }}</th>
                        <th>{{ __('admin.clients.ip_address_label') }}</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($marketingHistory ?? collect() as $mh)
                    <tr>
                        <td style="white-space:nowrap;">{{ $mh->date?->format('d/m/Y H:i') ?? $mh->created_at?->format('d/m/Y H:i') }}</td>
                        <td>{{ $mh->description }}</td>
                        <td>{{ $mh->ip_address ?: '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" style="text-align:center;color:#777;padding:14px;">{{ __('admin.clients.no_records_found') }}</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="whmcs-modal-ftr">
            <button type="button" class="btn btn-default btn-sm" onclick="closeWhmcsConsentModal()">{{ __('common.actions.close') }}</button>
        </div>
    </div>
</div>

<script>
document.querySelectorAll('.whmcs-bs-switch input[type="checkbox"]').forEach(function (cb) {
    cb.addEventListener('change', function () {
        var lbl = cb.closest('.whmcs-bs-switch');
        if (lbl) lbl.classList.toggle('is-on', cb.checked);
    });
});
function toggleStatusUpdateSwitch(spanEl) {
    var cb = document.getElementById('overrideAutoSuspendCb');
    if (!cb) return;
    // Turning Status Update ON means override_auto_suspend becomes false; OFF means true
    var currentlyOn = spanEl.classList.contains('is-on');
    var nextOn = !currentlyOn;
    cb.checked = !nextOn;
    spanEl.classList.toggle('is-on', nextOn);
    spanEl.setAttribute('aria-checked', nextOn ? 'true' : 'false');
}
function toggleWhmcsEmailCheckAll() {
    var cbs = document.querySelectorAll('.whmcs-email-pref-cb');
    var allChecked = true;
    cbs.forEach(function (c) { if (!c.checked) allChecked = false; });
    cbs.forEach(function (c) { c.checked = !allChecked; });
}
function openWhmcsConsentModal() {
    var m = document.getElementById('modalMarketingConsent');
    if (m) m.classList.add('open');
}
function closeWhmcsConsentModal() {
    var m = document.getElementById('modalMarketingConsent');
    if (m) m.classList.remove('open');
}
(function () {
    var map = {!! json_encode(\App\Support\Countries::PHONE_PREFIXES) !!};
    var country = document.getElementById('country');
    var prefix = document.getElementById('phone_prefix');
    var taxOffice = document.getElementById('tax-office-row');
    var stateSelect = document.getElementById('state-select');
    var stateInput = document.getElementById('state-input');
    var flagEl = document.getElementById('whmcsPhoneFlag');

    function countryFlagEmoji(cc) {
        if (!cc || cc.length !== 2) return '';
        var code = cc.toUpperCase();
        return String.fromCodePoint(127397 + code.charCodeAt(0), 127397 + code.charCodeAt(1));
    }

    function syncState() {
        if (!stateSelect || !stateInput) return;
        var code = (country.value || '').toUpperCase();
        if (code === 'PL') {
            var found = false;
            for (var i = 0; i < stateSelect.options.length; i++) {
                if (stateSelect.options[i].value === stateInput.value) { stateSelect.value = stateInput.value; found = true; break; }
            }
            if (!found) stateSelect.value = '';
            stateSelect.style.setProperty('display', 'block', 'important');
            stateInput.style.setProperty('display', 'none', 'important');
        } else {
            stateSelect.style.setProperty('display', 'none', 'important');
            stateInput.style.setProperty('display', 'block', 'important');
        }
    }

    function sync(updatePrefix) {
        var code = (country.value || '').toUpperCase();
        if (flagEl) flagEl.textContent = countryFlagEmoji(code);
        if (updatePrefix && map[code] && prefix) prefix.value = map[code];
        if (taxOffice) taxOffice.style.display = (code === 'TR') ? '' : 'none';
        syncState();
    }
    if (stateSelect) stateSelect.addEventListener('change', function () { stateInput.value = stateSelect.value; });
    if (country) country.addEventListener('change', function () { sync(true); });
    sync(false);
})();
function generatePassword() {
    var upper = "ABCDEFGHJKLMNPQRSTUVWXYZ", lower = "abcdefghijkmnopqrstuvwxyz", digits = "23456789", symbols = "!@#$%^&*_-+=?";
    var all = upper + lower + digits + symbols, out = [];
    out.push(upper[Math.floor(Math.random() * upper.length)]);
    out.push(lower[Math.floor(Math.random() * lower.length)]);
    out.push(digits[Math.floor(Math.random() * digits.length)]);
    out.push(symbols[Math.floor(Math.random() * symbols.length)]);
    for (var i = 0; i < 12; i++) out.push(all[Math.floor(Math.random() * all.length)]);
    out.sort(function () { return Math.random() - 0.5; });
    var pw = out.join("");
    var input = document.getElementById("pw-input"), confirmInput = document.getElementById("pw-confirm");
    if (input) { input.type = "text"; input.value = pw; input.focus(); }
    if (confirmInput) { confirmInput.type = "text"; confirmInput.value = pw; }
    checkStrength(pw);
}
function togglePw(id) {
    var el = document.getElementById(id);
    if (el) el.type = el.type === "password" ? "text" : "password";
}
function checkStrength(v) {
    var wrap = document.getElementById("pwBarWrap"), bar = document.getElementById("pwBar"), hint = document.getElementById("pwHint");
    if (!bar || !hint) return;
    if (wrap) wrap.style.display = v ? 'block' : 'none';
    if (!v) { hint.textContent = ''; return; }
    var score = 0;
    if (v.length >= 8) score++;
    if (v.length >= 12) score++;
    if (/[A-Z]/.test(v)) score++;
    if (/[0-9]/.test(v)) score++;
    if (/[^A-Za-z0-9]/.test(v)) score++;
    var levels = [
        {w:"0%",c:"#ef4444",t:"{{ __('client.password.too_short') }}"},
        {w:"20%",c:"#ef4444",t:"{{ __('client.password.very_weak') }}"},
        {w:"40%",c:"#f59e0b",t:"{{ __('client.password.weak') }}"},
        {w:"60%",c:"#f59e0b",t:"{{ __('client.password.fair') }}"},
        {w:"80%",c:"#06d6a0",t:"{{ __('client.password.strong') }}"},
        {w:"100%",c:"#10b981",t:"{{ __('client.password.very_strong') }}"}
    ];
    var l = levels[Math.min(score, 5)];
    bar.style.width = l.w; bar.style.background = l.c;
    hint.textContent = l.t; hint.style.color = l.c;
}
</script>
@endsection
