{{-- WHMCS Blend Client Profile Header, Searchable Switcher & 14-Tab Strip --}}
@php
    $activeClientTab = $activeTab ?? 'summary';
    $resolvedNotesCount = (int) ($notesCount ?? \App\Models\ClientNote::where('client_id', $client->id)->count());
    $switcherList = $switcherClients ?? \App\Models\Client::query()
        ->orderByRaw("CASE WHEN LOWER(status) = 'active' THEN 0 WHEN LOWER(status) = 'inactive' THEN 1 ELSE 2 END")
        ->orderBy('id')
        ->get(['id', 'first_name', 'last_name', 'company_name', 'email', 'status']);

    $currentLabel = trim($client->full_name)
        . ($client->company_name ? ' (' . $client->company_name . ')' : '')
        . ' - #' . $client->id;

    $cTabs = [
        ['key' => 'summary',        'label' => __('admin.clients.tab_summary'),        'url' => route('admin.clients.show', ['client' => $client, 'tab' => 'summary'])],
        ['key' => 'profile',        'label' => __('admin.clients.tab_profile'),        'url' => route('admin.clients.edit', $client)],
        ['key' => 'users',          'label' => __('admin.clients.tab_users'),          'url' => route('admin.clients.show', ['client' => $client, 'tab' => 'users'])],
        ['key' => 'contacts',       'label' => __('admin.clients.tab_contacts'),       'url' => route('admin.clients.show', ['client' => $client, 'tab' => 'contacts'])],
        ['key' => 'services',       'label' => __('admin.clients.tab_services'),       'url' => route('admin.clients.show', ['client' => $client, 'tab' => 'services'])],
        ['key' => 'domains',        'label' => __('admin.clients.tab_domains'),        'url' => route('admin.clients.show', ['client' => $client, 'tab' => 'domains'])],
        ['key' => 'billable-items', 'label' => __('admin.clients.tab_billable_items'), 'url' => route('admin.clients.show', ['client' => $client, 'tab' => 'billable-items'])],
        ['key' => 'invoices',       'label' => __('admin.clients.tab_invoices'),       'url' => route('admin.clients.show', ['client' => $client, 'tab' => 'invoices'])],
        ['key' => 'quotes',         'label' => __('admin.clients.tab_quotes'),         'url' => route('admin.clients.show', ['client' => $client, 'tab' => 'quotes'])],
        ['key' => 'transactions',   'label' => __('admin.clients.tab_transactions'),   'url' => route('admin.clients.show', ['client' => $client, 'tab' => 'transactions'])],
        ['key' => 'tickets',        'label' => __('admin.clients.tab_tickets'),        'url' => route('admin.clients.show', ['client' => $client, 'tab' => 'tickets'])],
        ['key' => 'emails',         'label' => __('admin.clients.tab_emails'),         'url' => route('admin.clients.show', ['client' => $client, 'tab' => 'emails'])],
        ['key' => 'notes',          'label' => __('admin.clients.tab_notes') . ' (' . $resolvedNotesCount . ')', 'url' => route('admin.clients.show', ['client' => $client, 'tab' => 'notes'])],
        ['key' => 'log',            'label' => __('admin.clients.tab_log'),            'url' => route('admin.clients.show', ['client' => $client, 'tab' => 'log'])],
    ];
@endphp

<style>
    .whmcs-client-profile-title {
        margin: 0 0 12px 0;
        font-size: 24px;
        font-weight: 400;
        color: #333;
        line-height: 1.25;
    }
    .whmcs-client-switcher {
        position: relative;
        width: 340px;
        max-width: 100%;
        margin: 0 0 14px 0;
    }
    .whmcs-client-switcher-btn {
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 6px 10px;
        font-size: 13px;
        color: #333;
        background: #fff;
        border: 1px solid #ccc;
        border-radius: 3px;
        cursor: pointer;
        text-align: left;
    }
    .whmcs-client-switcher-btn.open {
        border-color: #66afe9;
        box-shadow: 0 0 6px rgba(102, 175, 233, 0.35);
    }
    .whmcs-client-switcher-btn .switcher-label {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .whmcs-client-switcher-menu {
        display: none;
        position: absolute;
        top: 100%;
        left: 0;
        width: 100%;
        margin-top: 2px;
        background: #fff;
        border: 1px solid #ccc;
        border-radius: 3px;
        box-shadow: 0 6px 14px rgba(0, 0, 0, 0.16);
        z-index: 1055;
    }
    .whmcs-client-switcher-menu.open {
        display: block;
    }
    .whmcs-client-switcher-search {
        padding: 6px;
        border-bottom: 1px solid #e5e5e5;
        background: #fafafa;
    }
    .whmcs-client-switcher-search input {
        width: 100%;
        padding: 5px 8px;
        font-size: 12.5px;
        border: 1px solid #66afe9;
        border-radius: 3px;
        outline: none;
        background: #fff;
        color: #333;
    }
    .whmcs-client-switcher-list {
        max-height: 290px;
        overflow-y: auto;
        padding: 4px 0;
    }
    .whmcs-switcher-group-hdr {
        padding: 5px 10px 3px;
        font-size: 11px;
        font-weight: 700;
        color: #888;
        background: #fff;
    }
    .whmcs-switcher-item {
        display: block;
        padding: 5px 10px;
        text-decoration: none !important;
        color: #333;
        font-size: 12.5px;
        line-height: 1.3;
    }
    .whmcs-switcher-item:hover,
    .whmcs-switcher-item.current {
        background: #f2f5f9;
        color: #1a4d80;
    }
    .whmcs-switcher-item .sw-sub {
        display: block;
        font-size: 11px;
        color: #888;
    }
</style>

<h1 class="whmcs-client-profile-title">{{ __('admin.clients.client_profile') }}</h1>

<div class="whmcs-client-switcher" id="whmcsClientSwitcher">
    <button type="button" class="whmcs-client-switcher-btn" id="whmcsClientSwitcherBtn" aria-expanded="false" onclick="toggleWhmcsClientSwitcher(event)">
        <span class="switcher-label">{{ $currentLabel }}</span>
        <i class="fas fa-caret-down" id="whmcsSwitcherCaret" style="font-size:12px;color:#555;" aria-hidden="true"></i>
    </button>
    <div class="whmcs-client-switcher-menu" id="whmcsClientSwitcherMenu">
        <div class="whmcs-client-switcher-search">
            <input type="text" id="whmcsClientSwitcherInput" placeholder="{{ __('admin.clients.start_typing_clients') }}" autocomplete="off" oninput="filterWhmcsClientSwitcher(this.value)">
        </div>
        <div class="whmcs-client-switcher-list" id="whmcsClientSwitcherList">
            @php
                $isProfilePage = $activeClientTab === 'profile';
                $currentRouteUrl = fn ($cid) => $isProfilePage
                    ? route('admin.clients.edit', $cid)
                    : route('admin.clients.show', ['client' => $cid, 'tab' => $activeClientTab]);
                $groupedSwitcher = $switcherList->groupBy(fn ($sw) => strtolower((string) ($sw->status->value ?? $sw->status)) === 'active' ? 'active' : 'inactive');
            @endphp
            <a href="{{ $currentRouteUrl($client->id) }}" class="whmcs-switcher-item current" data-search="{{ strtolower($currentLabel . ' ' . $client->email) }}" style="border-bottom:1px solid #f0f0f0;">
                <span>{{ $currentLabel }}</span>
            </a>
            @foreach(['active' => __('common.status.active'), 'inactive' => __('common.status.inactive')] as $grpKey => $grpTitle)
                @php
                    $grpItems = $groupedSwitcher->get($grpKey, collect());
                @endphp
                @if($grpItems->isNotEmpty())
                <div class="whmcs-switcher-group-hdr" data-group="{{ $grpKey }}">{{ $grpTitle }}</div>
                @foreach($grpItems as $sw)
                    @php
                        $swName = trim($sw->first_name . ' ' . $sw->last_name)
                            . ($sw->company_name ? ' (' . $sw->company_name . ')' : '')
                            . ' - #' . $sw->id;
                    @endphp
                    <a href="{{ $currentRouteUrl($sw->id) }}"
                       class="whmcs-switcher-item {{ (int) $sw->id === (int) $client->id ? 'current' : '' }}"
                       data-group-item="{{ $grpKey }}"
                       data-search="{{ strtolower($swName . ' ' . $sw->email) }}">
                        <span>{{ $swName }}</span>
                        <span class="sw-sub">{{ $sw->email }}</span>
                    </a>
                @endforeach
                @endif
            @endforeach
        </div>
    </div>
</div>

<ul class="client-tabs" style="margin-bottom:0;">
    @foreach($cTabs as $ct)
        <li class="{{ $activeClientTab === $ct['key'] ? 'active' : '' }}">
            <a href="{{ $ct['url'] }}">{{ $ct['label'] }}</a>
        </li>
    @endforeach
</ul>

<script>
function toggleWhmcsClientSwitcher(e) {
    if (e) { e.stopPropagation(); }
    var btn = document.getElementById('whmcsClientSwitcherBtn');
    var menu = document.getElementById('whmcsClientSwitcherMenu');
    var caret = document.getElementById('whmcsSwitcherCaret');
    var inp = document.getElementById('whmcsClientSwitcherInput');
    if (!btn || !menu) return;
    var open = !menu.classList.contains('open');
    menu.classList.toggle('open', open);
    btn.classList.toggle('open', open);
    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (caret) caret.className = open ? 'fas fa-caret-up' : 'fas fa-caret-down';
    if (open && inp) {
        setTimeout(function () { inp.focus(); }, 20);
    }
}
function filterWhmcsClientSwitcher(query) {
    var q = (query || '').toLowerCase().trim();
    var list = document.getElementById('whmcsClientSwitcherList');
    if (!list) return;
    var items = list.querySelectorAll('.whmcs-switcher-item');
    items.forEach(function (el) {
        var hay = el.getAttribute('data-search') || '';
        el.style.display = (q === '' || hay.indexOf(q) !== -1) ? 'block' : 'none';
    });
    list.querySelectorAll('.whmcs-switcher-group-hdr').forEach(function (hdr) {
        var grp = hdr.getAttribute('data-group');
        var visible = list.querySelector('.whmcs-switcher-item[data-group-item="' + grp + '"]:not([style*="display: none"])');
        hdr.style.display = visible ? 'block' : 'none';
    });
}
document.addEventListener('click', function (e) {
    var wrap = document.getElementById('whmcsClientSwitcher');
    var btn = document.getElementById('whmcsClientSwitcherBtn');
    var menu = document.getElementById('whmcsClientSwitcherMenu');
    var caret = document.getElementById('whmcsSwitcherCaret');
    if (wrap && menu && menu.classList.contains('open') && !wrap.contains(e.target)) {
        menu.classList.remove('open');
        if (btn) { btn.classList.remove('open'); btn.setAttribute('aria-expanded', 'false'); }
        if (caret) caret.className = 'fas fa-caret-down';
    }
});
</script>
