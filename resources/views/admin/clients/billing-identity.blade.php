@extends('admin.layouts.app')
@section('title', 'Manage Users')
@section('content')
@php
    $firstRecord = $clients->firstItem() ?? 0;
    $lastRecord = $clients->lastItem() ?? 0;
@endphp

<div class="whmcs-users-search">
    <form method="GET" action="{{ route('admin.clients.billing') }}" class="whmcs-users-search-form">
        <span class="whmcs-users-ok" aria-hidden="true"><i class="fas fa-check-circle"></i></span>
        <input type="text" name="search" value="{{ request('search') }}" autocomplete="off" aria-label="{{ __('common.actions.search') }}">
        <button type="submit" class="btn btn-primary">{{ __('common.actions.search') }}</button>
    </form>
</div>

<div class="whmcs-users-meta">
    <div class="whmcs-users-found">
        {{ $clients->total() }} {{ 'Records Found' }}, {{ 'Showing' }} {{ $firstRecord }} {{ 'to' }} {{ $lastRecord }}
    </div>
    @if($clients->lastPage() > 1)
    <form method="GET" action="{{ route('admin.clients.billing') }}" class="whmcs-users-jump">
        @if(request('search'))
            <input type="hidden" name="search" value="{{ request('search') }}">
        @endif
        @if(request()->boolean('only_missing'))
            <input type="hidden" name="only_missing" value="1">
        @endif
        <label for="whmcsUsersJump">{{ 'Jump to Page:' }}</label>
        <select name="page" id="whmcsUsersJump" onchange="this.form.submit()">
            @for($pageNumber = 1; $pageNumber <= $clients->lastPage(); $pageNumber++)
                <option value="{{ $pageNumber }}" @selected($clients->currentPage() === $pageNumber)>{{ $pageNumber }}</option>
            @endfor
        </select>
    </form>
    @endif
</div>

<div class="whmcs-table-scroll">
<table class="datatable whmcs-users-table" width="100%" border="0" cellspacing="1" cellpadding="3">
    <thead>
        <tr>
            <th style="width:70px;">{{ 'ID' }}</th>
            <th>{{ 'First Name' }}</th>
            <th>{{ 'Last Name' }}</th>
            <th>{{ 'Email Address' }}</th>
            <th style="width:130px;">{{ 'Two Factor' }}</th>
            <th style="width:165px;">{{ 'Last Login Time' }}</th>
            <th style="width:145px;">{{ 'Actions' }}</th>
        </tr>
    </thead>
    <tbody>
    @forelse($clients as $client)
        @php
            $owner = $client->users->first(fn ($user) => (int) $user->pivot->owner === 1) ?: $client->users->first();
            $twoFactor = ($owner && $owner->second_factor_type) ? 'Enabled' : 'Disabled';
        @endphp
        <tr>
            <td>{{ $client->id }}</td>
            <td>{{ $client->first_name }}</td>
            <td>{{ $client->last_name }}</td>
            <td>{{ $client->email }}</td>
            <td class="whmcs-users-2fa"><i class="fas fa-lock" aria-hidden="true"></i>{{ $twoFactor }}</td>
            <td>{{ $owner && $owner->last_login ? $owner->last_login->format('d/m/Y H:i') : 'Never' }}</td>
            <td class="whmcs-users-actions">
                <div class="whmcs-manage-user">
                    <a href="{{ route('admin.clients.show', $client) }}" class="whmcs-manage-user-btn">{{ 'Manage User' }}</a>
                    <button type="button" class="whmcs-manage-user-caret" aria-haspopup="true" aria-expanded="false" aria-label="{{ 'Manage User' }}">
                        <i class="fas fa-caret-down" aria-hidden="true"></i>
                    </button>
                    <ul class="whmcs-manage-user-menu">
                        <li><a href="{{ route('admin.clients.show', $client) }}">{{ 'Send Password Reset Email' }}</a></li>
                        <li><a href="{{ route('admin.clients.show', $client) }}">{{ 'Change Password' }}</a></li>
                    </ul>
                </div>
            </td>
        </tr>
    @empty
        <tr>
            <td colspan="7" class="whmcs-users-empty">{{ __('common.empty.no_records') }}</td>
        </tr>
    @endforelse
    </tbody>
</table>
</div>

<script>
    document.querySelectorAll('.whmcs-manage-user-caret').forEach(function (caret) {
        caret.addEventListener('click', function (event) {
            event.stopPropagation();
            var wrap = caret.closest('.whmcs-manage-user');
            var open = wrap.classList.contains('open');
            document.querySelectorAll('.whmcs-manage-user.open').forEach(function (other) {
                other.classList.remove('open');
                other.querySelector('.whmcs-manage-user-caret').setAttribute('aria-expanded', 'false');
            });
            if (!open) {
                wrap.classList.add('open');
                caret.setAttribute('aria-expanded', 'true');
            }
        });
    });
    document.addEventListener('click', function () {
        document.querySelectorAll('.whmcs-manage-user.open').forEach(function (wrap) {
            wrap.classList.remove('open');
            wrap.querySelector('.whmcs-manage-user-caret').setAttribute('aria-expanded', 'false');
        });
    });
</script>
@endsection
