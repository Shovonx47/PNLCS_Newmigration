@extends('admin.layouts.app')
@section('title', 'Domain Registrations')
@section('content')
@php
    $firstRecord = $domains->firstItem() ?? 0;
    $lastRecord = $domains->lastItem() ?? 0;
    $sortField = request('sort', 'domain');
    $sortDir = strtolower((string) request('dir', 'asc')) === 'desc' ? 'desc' : 'asc';
    $nextDir = $sortDir === 'asc' ? 'desc' : 'asc';
@endphp

<h1>{{ 'Domain Registrations' }}</h1>

<button type="button" class="whmcs-filter-toggle" onclick="var p=document.getElementById('domainFilterPanel');p.style.display = p.style.display === 'none' ? 'block' : 'none';">
    {{ 'Search/Filter' }}
</button>

<div class="whmcs-filter-panel" id="domainFilterPanel" style="display:none;">
    <form method="GET" action="{{ route('admin.domains.index') }}">
        <table class="form" width="100%" border="0" cellspacing="2" cellpadding="3">
            <tr>
                <td width="15%" class="fieldlabel">{{ __('common.actions.search') }}</td>
                <td width="35%" class="fieldarea">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('admin.domains.search_placeholder') }}" class="form-control input-300">
                </td>
                <td width="15%" class="fieldlabel">{{ __('admin.domains.status_label') }}</td>
                <td width="35%" class="fieldarea">
                    <select name="status" class="form-control select-inline">
                        <option value="">{{ __('common.misc.all_statuses') }}</option>
                        @foreach($statuses as $s)
                        <option value="{{ $s }}" @selected(request('status') == $s)>{{ ucwords(str_replace('_', ' ', $s)) }}</option>
                        @endforeach
                    </select>
                </td>
            </tr>
            <tr>
                <td class="fieldlabel">{{ __('admin.domains.registrar_label') }}</td>
                <td class="fieldarea">
                    @if($registrars->count() > 0)
                    <select name="registrar" class="form-control select-inline">
                        <option value="">{{ __('admin.domains.all_registrars') }}</option>
                        @foreach($registrars as $r)
                        <option value="{{ $r }}" @selected(request('registrar') == $r)>{{ ucfirst($r) }}</option>
                        @endforeach
                    </select>
                    @else
                    {{ '-' }}
                    @endif
                </td>
                <td class="fieldlabel">{{ __('admin.domains.sort') }}</td>
                <td class="fieldarea">
                    <select name="sort" class="form-control select-inline">
                        <option value="created_at" @selected(request('sort', 'domain') == 'created_at')>{{ __('admin.domains.sort_created') }}</option>
                        <option value="expiry_date" @selected(request('sort') == 'expiry_date')>{{ __('admin.domains.sort_expiry') }}</option>
                        <option value="registration_date" @selected(request('sort') == 'registration_date')>{{ __('admin.domains.sort_registration') }}</option>
                        <option value="domain" @selected(request('sort', 'domain') == 'domain')>{{ __('admin.domains.sort_domain') }}</option>
                    </select>
                </td>
            </tr>
        </table>
        <div class="btn-container">
            <button type="submit" class="btn btn-default"><i class="fas fa-search"></i> {{ __('common.actions.filter') }}</button>
            @if(request()->hasAny(['search', 'status', 'registrar', 'sort']))
            <a href="{{ route('admin.domains.index') }}" class="btn btn-default">{{ __('common.actions.reset') }}</a>
            @endif
        </div>
    </form>
</div>

<div class="whmcs-domains-meta">
    <div class="whmcs-domains-found">
        {{ $domains->total() }} {{ 'Records Found' }}, {{ 'Showing' }} {{ $firstRecord }} {{ 'to' }} {{ $lastRecord }}
    </div>
    <div class="whmcs-domains-controls">
        <span>{{ 'Jump to Page:' }}</span>
        <label class="whmcs-switch">
            <input type="checkbox" checked onchange="document.getElementById('whmcsDomainsJump').disabled = !this.checked;">
            <span class="whmcs-switch-label">ON</span>
        </label>
        <a href="{{ route('admin.domains.index', array_merge(request()->except(['hide_inactive', 'page']), request()->boolean('hide_inactive') ? [] : ['hide_inactive' => 1])) }}"
           class="whmcs-domains-inactive @if(request()->boolean('hide_inactive')) active @endif">
            {{ 'Hide Inactive Clients' }} ({{ $inactiveCount }})
        </a>
        @if($domains->lastPage() > 1)
        <form method="GET" action="{{ route('admin.domains.index') }}" id="whmcsDomainsJumpForm" class="whmcs-domains-jump">
            @foreach(request()->except(['page']) as $key => $value)
                @if(is_scalar($value))
                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endif
            @endforeach
            <select name="page" id="whmcsDomainsJump" onchange="this.form.submit()">
                @for($pageNumber = 1; $pageNumber <= $domains->lastPage(); $pageNumber++)
                    <option value="{{ $pageNumber }}" @selected($domains->currentPage() === $pageNumber)>{{ $pageNumber }}</option>
                @endfor
            </select>
        </form>
        @else
        <select id="whmcsDomainsJump" disabled><option>1</option></select>
        @endif
    </div>
</div>

<form method="GET" action="{{ route('admin.bulk.mass-email') }}" id="whmcsDomainsBulkForm">
<div class="whmcs-table-scroll">
<table class="datatable whmcs-domains-table" width="100%" border="0" cellspacing="1" cellpadding="3">
    <thead>
        <tr>
            <th class="whmcs-check"><input type="checkbox" onclick="whmcsToggleAllDomains(this)" aria-label="{{ 'With Selected' }}"></th>
            <th style="width:70px;">{{ 'ID' }}</th>
            <th>
                <a href="{{ route('admin.domains.index', array_merge(request()->except(['sort', 'dir', 'page']), ['sort' => 'domain', 'dir' => $sortField === 'domain' ? $nextDir : 'asc'])) }}">
                    {{ 'Domain' }}
                    @if($sortField === 'domain')
                        <i class="fas fa-caret-{{ $sortDir === 'asc' ? 'up' : 'down' }}" aria-hidden="true"></i>
                    @endif
                </a>
            </th>
            <th>{{ 'Client Name' }}</th>
            <th style="width:105px;">{{ 'Reg Period' }}</th>
            <th style="width:125px;">{{ 'Registrar' }}</th>
            <th style="width:95px;">{{ 'Price' }}</th>
            <th style="width:120px;">{{ 'Next Due Date' }}</th>
            <th style="width:115px;">{{ 'Expiry Date' }}</th>
            <th style="width:105px;">{{ 'Status' }}</th>
            <th style="width:75px;">{{ 'Actions' }}</th>
        </tr>
    </thead>
    <tbody>
        @forelse($domains as $domain)
        @php
            $statusKey = strtolower((string) $domain->status);
            $statusClass = match($statusKey) {
                'active' => 'active',
                'expired' => 'expired',
                'cancelled' => 'cancelled',
                'pending' => 'pending',
                'grace', 'redemption' => 'warning',
                default => 'cancelled',
            };
            $years = (int) ($domain->registration_period ?: 1);
        @endphp
        <tr>
            <td class="whmcs-check">
                <input type="checkbox" class="domain-select" name="clients[]" value="{{ $domain->client_id }}" aria-label="{{ $domain->domain }}">
            </td>
            <td>{{ $domain->id }}</td>
            <td><a href="{{ route('admin.domains.show', $domain) }}">{{ $domain->domain }}</a></td>
            <td>
                @if($domain->client)
                <a href="{{ route('admin.clients.show', $domain->client_id) }}">{{ $domain->client->full_name }}</a>
                @else
                {{ '-' }}
                @endif
            </td>
            <td>{{ $years }} {{ \Illuminate\Support\Str::plural('Year', $years) }}</td>
            <td>{{ $domain->registrar ? ucfirst($domain->registrar) : '-' }}</td>
            <td>{{ money_fmt($domain->recurring_amount) }}</td>
            <td>{{ $domain->next_due_date?->format('d/m/Y') ?? '-' }}</td>
            <td>{{ $domain->expiry_date?->format('d/m/Y') ?? '-' }}</td>
            <td><span class="whmcs-domain-status {{ $statusClass }}">{{ strtoupper(status_label($domain->status ?? '')) }}</span></td>
            <td class="whmcs-dom-actions">
                <button type="button" class="whmcs-dom-expand" aria-expanded="false" aria-label="{{ $domain->domain }}" onclick="whmcsToggleDomainDetails(this, 'domain-details-{{ $domain->id }}')">
                    <i class="fas fa-plus" aria-hidden="true"></i>
                </button>
            </td>
        </tr>
        <tr class="whmcs-domain-details" id="domain-details-{{ $domain->id }}" style="display:none;">
            <td colspan="11">
                <div class="whmcs-domain-details-grid">
                    <div class="whmcs-dd-col">
                        {{ 'Order #:' }} {{ $domain->order_id ?? '-' }}<br>
                        {{ 'Registration Date:' }} {{ $domain->registration_date?->format('d/m/Y') ?? '-' }}<br>
                        {{ 'Order Type:' }} {{ ucfirst($domain->type ?: 'register') }}
                    </div>
                    <div class="whmcs-dd-col">
                        {{ 'DNS Management:' }} {{ $domain->dns_management ? 'Yes' : 'No' }}<br>
                        {{ 'Email Forwarding:' }} {{ $domain->email_forwarding ? 'Yes' : 'No' }}<br>
                        {{ 'ID Protection:' }} {{ $domain->id_protection ? 'Yes' : 'No' }}<br>
                        {{ 'Premium Domain:' }} {{ $domain->is_premium ? 'Yes' : 'No' }}
                    </div>
                    <div class="whmcs-dd-col">
                        {{ 'Payment Method:' }} {{ $domain->payment_method ? ucwords(str_replace(['_', '-'], ' ', $domain->payment_method)) : '-' }}
                    </div>
                </div>
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="11" class="whmcs-domains-empty">{{ __('admin.domains.no_domains') }}</td>
        </tr>
        @endforelse
    </tbody>
</table>
</div>
</form>

<div class="whmcs-domains-bulk">
    <span>{{ 'With Selected:' }}</span>
    <button type="submit" form="whmcsDomainsBulkForm" class="btn btn-default btn-sm">{{ 'Send Message' }}</button>
</div>

@if($domains->lastPage() > 1)
<div class="whmcs-domains-pagination">
    {{ $domains->withQueryString()->links() }}
</div>
@endif

<script>
    function whmcsToggleAllDomains(box) {
        document.querySelectorAll('.domain-select').forEach(function (item) {
            item.checked = box.checked;
        });
    }

    function whmcsToggleDomainDetails(button, rowId) {
        var row = document.getElementById(rowId);
        var open = row.style.display !== 'none';
        row.style.display = open ? 'none' : 'table-row';
        button.setAttribute('aria-expanded', open ? 'false' : 'true');
        button.classList.toggle('open', !open);
        button.innerHTML = open
            ? '<i class="fas fa-plus" aria-hidden="true"></i>'
            : '<i class="fas fa-minus" aria-hidden="true"></i>';
    }
</script>
@endsection
