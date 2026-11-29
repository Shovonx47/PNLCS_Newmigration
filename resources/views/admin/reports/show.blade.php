@extends('admin.layouts.app')
@section('title', report_text($title))
@section('content')

<style>
    .whmcs-report-filters {
        background: #f4f4f4;
        border: 1px solid #e6e6e6;
        border-radius: 4px;
        padding: 16px 20px 18px;
        margin: 12px 0 22px;
    }
    .whmcs-report-filters h3 {
        margin: 0 0 12px;
        font-size: 16px;
        font-weight: 400;
        color: #666;
    }
    .whmcs-filter-row {
        display: flex;
        flex-wrap: wrap;
        gap: 16px;
        margin-bottom: 12px;
    }
    .whmcs-filter-field {
        min-width: 220px;
        max-width: 300px;
    }
    .whmcs-filter-field label {
        display: block;
        font-size: 12px;
        font-weight: 700;
        color: #333;
        margin-bottom: 5px;
    }
    .whmcs-date-input-group {
        display: flex;
        align-items: stretch;
        border: 1px solid #ccc;
        border-radius: 3px;
        background: #fff;
        overflow: hidden;
    }
    .whmcs-date-input-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0 10px;
        color: #666;
        background: #f8f8f8;
        border-right: 1px solid #ddd;
        font-size: 13px;
    }
    .whmcs-date-input-group input {
        border: none;
        outline: none;
        padding: 6px 10px;
        font-size: 13px;
        color: #333;
        width: 100%;
        min-width: 195px;
        background: #fff;
    }
    .whmcs-report-currency-bar {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        margin: 12px 0 8px;
        font-size: 13px;
        color: #333;
    }
    .whmcs-report-currency-bar select {
        padding: 4px 8px;
        border: 1px solid #ccc;
        border-radius: 3px;
        background: #fff;
        font-size: 13px;
        color: #333;
    }
    .whmcs-report-chart-block {
        margin: 10px 0 22px;
    }
    .whmcs-chart-top-title {
        font-size: 13px;
        font-weight: 700;
        color: #333;
        margin: 0 0 8px 65px;
    }
    .whmcs-chart-legend-top {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 18px;
        margin: 0 0 8px 65px;
        padding: 0;
        list-style: none;
        font-size: 12px;
        color: #333;
    }
    .whmcs-chart-legend-top li {
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .whmcs-chart-legend-top .whmcs-chart-swatch-box {
        width: 24px;
        height: 12px;
        display: inline-block;
        border-radius: 1px;
    }
    .whmcs-report-switcher {
        text-align: center;
        margin: 8px 0 18px;
        font-size: 13px;
        color: #666;
    }
    .whmcs-report-switcher a {
        color: #337ab7;
        text-decoration: none;
        margin: 0 4px;
    }
    .whmcs-report-switcher a.active-tab {
        font-weight: 700;
        color: #23527c;
        text-decoration: underline;
    }
    .whmcs-report-summary {
        text-align: center;
        font-weight: 700;
        font-size: 13px;
        color: #333;
        margin: 16px 0 8px;
    }
    .whmcs-pdfbatch-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 2px;
        background: #fff;
        margin: 14px 0 18px;
    }
    .whmcs-pdfbatch-table td.fieldlabel {
        width: 20%;
        background: #efefef;
        text-align: right;
        padding: 8px 10px;
        font-size: 12px;
        color: #333;
        vertical-align: top;
    }
    .whmcs-pdfbatch-table td.fieldarea {
        background: #f9f9f9;
        padding: 7px 10px;
        vertical-align: middle;
    }
    .whmcs-pdfbatch-table .form-control {
        font-size: 13px;
        border: 1px solid #ccc;
        border-radius: 3px;
        background: #fff;
        color: #333;
        padding: 5px 8px;
    }
    .whmcs-pdfbatch-select-inline {
        width: auto;
        min-width: 170px;
        display: inline-block;
    }
    .whmcs-pdfbatch-multi-gateway {
        width: 260px;
        max-width: 100%;
    }
    .whmcs-pdfbatch-multi-status {
        width: 160px;
        max-width: 100%;
    }
    .whmcs-pdfbatch-infobox {
        background: #fcf8e3;
        border: 1px solid #faebcc;
        color: #8a6d3b;
        border-radius: 4px;
        padding: 12px 16px;
        margin: 12px 0;
        font-size: 13px;
    }
</style>

<h1>{{ __('admin.nav.reports') }}</h1>

<div class="whmcs-report-head">
    <div class="whmcs-report-intro">
        <h2 class="whmcs-report-title">
            {{ report_text($displayTitle ?: $title) }}@if($periodLabel && ($periodInTitle ?? true)) {{ report_text('for') }} {{ $periodLabel }}@endif
        </h2>
        <p class="whmcs-report-desc">{{ report_text($description ?? '') }}</p>
    </div>

    @if(! ($hideTools ?? false))
    <div class="whmcs-report-tools">
        <button type="button" class="btn btn-default btn-sm whmcs-tools-toggle" onclick="var m=document.getElementById('reportToolsMenu');m.style.display = m.style.display === 'none' ? 'block' : 'none';">
            <i class="fas fa-cog" aria-hidden="true"></i> {{ 'Tools' }} <span class="caret"></span>
        </button>
        <div class="whmcs-tools-menu" id="reportToolsMenu" style="display:none;">
            @if(in_array($periodFilter, ['year', 'month'], true))
            <form method="GET" action="{{ route('admin.reports.show', $report->getSlug()) }}" class="whmcs-tools-form">
                <label for="report-year">{{ 'Year' }}</label>
                <input type="number" id="report-year" name="year" value="{{ (int) $year }}" min="2000" max="{{ now()->year + 1 }}">
                @if($periodFilter === 'month')
                <label for="report-month">{{ 'Month' }}</label>
                <select id="report-month" name="month">
                    @foreach(range(1, 12) as $m)
                    <option value="{{ $m }}" @selected((int) $month === $m)>{{ \Carbon\Carbon::create(2000, $m, 1)->translatedFormat('F') }}</option>
                    @endforeach
                </select>
                @endif
                @if(request('show'))
                <input type="hidden" name="show" value="{{ request('show') }}">
                @endif
                @if($hasCurrencyFilter && $selectedCurrencyId)
                <input type="hidden" name="currency_id" value="{{ $selectedCurrencyId }}">
                @endif
                <button type="submit" class="btn btn-primary btn-sm">{{ 'Generate' }}</button>
            </form>
            @elseif($hasDateFilter)
            <form method="GET" action="{{ route('admin.reports.show', $report->getSlug()) }}" class="whmcs-tools-form">
                <label for="report-from">{{ 'From' }}</label>
                <input type="date" id="report-from" name="from" value="{{ $from }}">
                <label for="report-to">{{ 'To' }}</label>
                <input type="date" id="report-to" name="to" value="{{ $to }}">
                <button type="submit" class="btn btn-primary btn-sm">{{ 'Generate' }}</button>
            </form>
            @endif

            @if($canExport && count($rows) > 0)
            <a class="whmcs-tools-link" href="{{ route('admin.reports.export', $report->getSlug()) }}?{{ http_build_query(array_filter(['from' => $from, 'to' => $to, 'year' => $year, 'month' => $month, 'currency_id' => $selectedCurrencyId ?: null, 'show' => request('show'), 'range' => request('range')])) }}">
                <i class="fas fa-download" aria-hidden="true"></i> {{ 'CSV Export' }}
            </a>
            @endif
        </div>
    </div>
    @endif
</div>

@if($hasCurrencyFilter && $currencies->isNotEmpty())
<div class="whmcs-report-currency-bar">
    <form method="GET" action="{{ route('admin.reports.show', $report->getSlug()) }}" style="display:inline-flex;align-items:center;gap:8px;margin:0;">
        <label for="reportCurrencySelect" style="margin:0;font-weight:400;">{{ report_text('Choose Currency') }}:</label>
        <select id="reportCurrencySelect" name="currency_id" onchange="this.form.submit()">
            @foreach($currencies as $cur)
            <option value="{{ $cur->id }}" @selected((int) $selectedCurrencyId === (int) $cur->id)>{{ $cur->code }}</option>
            @endforeach
        </select>
    </form>
</div>
@endif

@if(!empty($filterBox))
<form method="GET" action="{{ route('admin.reports.show', $report->getSlug()) }}">
    <div class="whmcs-report-filters">
        <h3>{{ report_text('Filters') }}</h3>
        <div class="whmcs-filter-row">
            @if(!empty($filterBox['staff_options']))
            <div class="whmcs-filter-field">
                <label for="inputFilterStaff">{{ report_text('Staff Name') }}</label>
                <select id="inputFilterStaff" name="staffid" class="form-control" style="padding:5px 8px;border:1px solid #ccc;border-radius:3px;background:#fff;width:100%;">
                    <option value="0">{{ report_text('All') }}</option>
                    @foreach($filterBox['staff_options'] as $adminId => $adminName)
                    <option value="{{ $adminId }}" @selected((int) ($filterBox['staffid'] ?? 0) === (int) $adminId)>{{ $adminName }}</option>
                    @endforeach
                </select>
            </div>
            @endif

            @if(!empty($filterBox['client_options']))
            <div class="whmcs-filter-field">
                <label for="inputFilterClient">{{ report_text('Client') }}</label>
                <select id="inputFilterClient" name="client_id" class="form-control" style="padding:5px 8px;border:1px solid #ccc;border-radius:3px;background:#fff;width:100%;">
                    <option value="">{{ report_text('All Clients') }}</option>
                    @foreach($filterBox['client_options'] as $cid => $cname)
                    <option value="{{ $cid }}" @selected((int) ($filterBox['client_id'] ?? 0) === (int) $cid)>{{ $cname }}</option>
                    @endforeach
                </select>
            </div>
            @endif

            <div class="whmcs-filter-field">
                <label for="inputFilterDate">{{ report_text('Date Range') }}</label>
                <div class="whmcs-date-input-group">
                    <span class="whmcs-date-input-icon"><i class="far fa-calendar-alt" aria-hidden="true"></i></span>
                    <input id="inputFilterDate" type="text" name="range" value="{{ $filterBox['range'] ?? '' }}" placeholder="{{ report_text('Date Range') }}">
                </div>
            </div>
        </div>
        <button type="submit" class="btn btn-primary">{{ report_text('Generate Report') }}</button>
    </div>
</form>
@endif

@if(!empty($batchExportForm))
    @if(session('no_results'))
    <div class="whmcs-pdfbatch-infobox">
        <strong>{{ report_text('No Invoices Match Criteria') }}</strong><br>
        {{ report_text('No invoices were found matching the criteria you specified') }}
    </div>
    @endif

    <form method="POST" action="{{ route('admin.reports.pdf-batch.download') }}">
        @csrf
        <table class="whmcs-pdfbatch-table">
            <tr>
                <td class="fieldlabel">{{ report_text('Client Name') }}</td>
                <td class="fieldarea">
                    <select name="client_id" id="pdfBatchClientSelect" class="form-control" style="width:100%;max-width:420px;">
                        <option value="">{{ report_text('All Clients') }}</option>
                        @foreach($batchExportForm['clients'] as $c)
                        <option value="{{ $c['id'] }}" @selected((int) old('client_id', $batchExportForm['client_id'] ?? 0) === (int) $c['id'])>{{ $c['label'] }}</option>
                        @endforeach
                    </select>
                </td>
            </tr>
            <tr>
                <td class="fieldlabel">{{ report_text('Filter By') }}</td>
                <td class="fieldarea">
                    @php $fb = old('filterby', 'Date Created'); @endphp
                    <select name="filterby" class="form-control whmcs-pdfbatch-select-inline">
                        <option value="Date Created" @selected($fb === 'Date Created')>{{ report_text('Date Created') }}</option>
                        <option value="Due Date" @selected($fb === 'Due Date')>{{ report_text('Due Date') }}</option>
                        <option value="Date Paid" @selected($fb === 'Date Paid')>{{ report_text('Date Paid') }}</option>
                    </select>
                </td>
            </tr>
            <tr>
                <td class="fieldlabel">{{ report_text('Date Range') }}</td>
                <td class="fieldarea">
                    <div class="whmcs-date-input-group" style="display:inline-flex;max-width:250px;">
                        <span class="whmcs-date-input-icon"><i class="far fa-calendar-alt" aria-hidden="true"></i></span>
                        <input id="inputBatchDateRange" type="text" name="range" value="{{ old('range', $batchExportForm['range']) }}">
                    </div>
                </td>
            </tr>
            <tr>
                <td class="fieldlabel">{{ report_text('Payment Methods') }}</td>
                <td class="fieldarea">
                    @php $selectedGateways = (array) old('paymentmethods', array_keys($batchExportForm['gateways'])); @endphp
                    <select name="paymentmethods[]" class="form-control whmcs-pdfbatch-multi-gateway" size="8" multiple>
                        @foreach($batchExportForm['gateways'] as $gwKey => $gwLabel)
                        <option value="{{ $gwKey }}" @selected(in_array($gwKey, $selectedGateways, true))>{{ $gwLabel }}</option>
                        @endforeach
                    </select>
                </td>
            </tr>
            <tr>
                <td class="fieldlabel">{{ report_text('Statuses') }}</td>
                <td class="fieldarea">
                    @php $selectedStatuses = (array) old('statuses', ['Unpaid']); @endphp
                    <select name="statuses[]" class="form-control whmcs-pdfbatch-multi-status" size="6" multiple>
                        @foreach(['Draft', 'Unpaid', 'Paid', 'Cancelled', 'Refunded', 'Collections'] as $stOpt)
                        <option value="{{ $stOpt }}" @selected(in_array($stOpt, $selectedStatuses, true))>{{ status_label(strtolower($stOpt)) }}</option>
                        @endforeach
                    </select>
                </td>
            </tr>
            <tr>
                <td class="fieldlabel">{{ report_text('Sort Order') }}</td>
                <td class="fieldarea">
                    @php $so = old('sortorder', 'Invoice ID'); @endphp
                    <select name="sortorder" class="form-control whmcs-pdfbatch-select-inline">
                        @foreach(['Invoice ID', 'Invoice Number', 'Date Paid', 'Due Date', 'Client ID', 'Client Name'] as $soOpt)
                        <option value="{{ $soOpt }}" @selected($so === $soOpt)>{{ report_text($soOpt) }}</option>
                        @endforeach
                    </select>
                </td>
            </tr>
        </table>
        <p style="text-align:center;margin:14px 0 8px;">
            <button type="submit" class="btn btn-default">{{ report_text('Download File') }}</button>
        </p>
    </form>
@endif

@php
    $plotDataSource = $chartRows !== null ? $chartRows : $rows;
    $hasChartData = count($series) > 0 && (count($plotDataSource) > 0 || ($chartShowAlways ?? false));
@endphp

@if($hasChartData)
@php
    $chartRowList = [];
    foreach ($plotDataSource as $cr) {
        $chartRowList[] = is_object($cr) ? (array) $cr : (array) $cr;
    }

    $chartWidth = 1000;
    $chartHeight = $chartType === 'column' && count($chartRowList) === 0 ? 330 : 380;
    $padLeft = ($chartYTitle ? 75 : 65);
    $padRight = 25;
    $padTop = 18;
    $padBottom = ($chartType === 'area' && count($xLabels) > 15) ? 78 : ($chartXTitle ? 58 : 50);
    $plotWidth = $chartWidth - $padLeft - $padRight;
    $plotHeight = $chartHeight - $padTop - $padBottom;

    $peak = 0.0;
    foreach ($series as $serie) {
        foreach ($chartRowList as $chartRow) {
            $peak = max($peak, (float) ($chartRow[$serie['key']] ?? 0));
        }
    }

    if ($chartYMax !== null && $chartYTicks !== null) {
        $ticks = (int) $chartYTicks;
        $chartMin = (float) ($chartYMin ?? 0);
        $chartTop = (float) $chartYMax;
        $step = ($chartTop - $chartMin) / max(1, $ticks);
    } else {
        $chartMin = 0.0;
        $candidates = [1, 2, 5, 10, 20, 25, 50, 100, 250, 500, 1000, 2500, 5000, 10000, 25000, 50000, 100000, 200000, 250000, 500000, 1000000];
        $ticks = $chartType === 'column' ? 6 : 5;
        $step = 1;
        foreach ($candidates as $candidate) {
            $step = $candidate;
            if ($candidate * $ticks >= max(1.0, $peak)) {
                break;
            }
        }
        $chartTop = $step * $ticks;
    }

    $points = max(1, count($chartRowList));
    $xAt = fn (int $i) => $padLeft + ($points > 1 ? $i * ($plotWidth / ($points - 1)) : $plotWidth / 2);
    $yAt = fn (float $v) => $padTop + $plotHeight - ((($chartTop - $chartMin) > 0 ? ($v - $chartMin) / ($chartTop - $chartMin) : 0) * $plotHeight);
@endphp

<div class="whmcs-report-chart-block">
    @if(!empty($chartTitle))
    <div class="whmcs-chart-top-title">{{ report_text($chartTitle) }}</div>
    @endif

    @if($chartLegendPos === 'top')
    <ul class="whmcs-chart-legend-top">
        @foreach($series as $serie)
        <li>
            <span class="whmcs-chart-swatch-box" style="background: {{ $serie['color'] }};@if($chartType === 'area') height:3px;width:26px; @endif"></span>
            <span>{{ report_text($serie['label']) }}</span>
        </li>
        @endforeach
    </ul>
    @endif

    <div class="whmcs-report-chart" style="@if($chartLegendPos !== 'right') display:block; @endif">
        <svg viewBox="0 0 {{ $chartWidth }} {{ $chartHeight }}" class="whmcs-chart-svg" role="img" aria-label="{{ report_text($displayTitle ?: $title) }}">
            @for($tick = 0; $tick <= $ticks; $tick++)
                @php
                    $tickValue = $chartMin + ($step * $tick);
                    $tickY = $yAt($tickValue);
                    $tickStr = $tickValue >= 1000 ? number_format((float) $tickValue, 0) : (string) round($tickValue, 2);
                @endphp
                <line x1="{{ $padLeft }}" y1="{{ round($tickY, 1) }}" x2="{{ $chartWidth - $padRight }}" y2="{{ round($tickY, 1) }}"
                      class="whmcs-chart-grid" @if($tick === 0) style="stroke:#333;stroke-width:1.2;" @endif />
                <text x="{{ $padLeft - 10 }}" y="{{ round($tickY + 4, 1) }}" class="whmcs-chart-axis" text-anchor="end">{{ $tickStr }}</text>
            @endfor

            @if(!empty($chartYTitle))
            <text x="18" y="{{ round($padTop + ($plotHeight / 2), 1) }}"
                  class="whmcs-chart-axis" text-anchor="middle" style="font-style:italic;font-size:12px;"
                  transform="rotate(-90 18 {{ round($padTop + ($plotHeight / 2), 1) }})">{{ report_text($chartYTitle) }}</text>
            @endif

            @if(!empty($chartXTitle))
            <text x="{{ round($padLeft + ($plotWidth / 2), 1) }}" y="{{ $chartHeight - 10 }}"
                  class="whmcs-chart-axis" text-anchor="middle" style="font-style:italic;font-size:12px;">{{ report_text($chartXTitle) }}</text>
            @endif

            @if($chartType === 'column' && count($chartRowList) > 0)
                @php
                    $groupCount = max(1, count($chartRowList));
                    $seriesCount = max(1, count($series));
                    $slotWidth = $plotWidth / $groupCount;
                    $barGroupW = min($slotWidth * 0.62, max(16, $seriesCount * 16));
                    $barW = max(6, ($barGroupW - max(0, $seriesCount - 1) * 3) / $seriesCount);
                    $baselineY = round($padTop + $plotHeight, 1);
                @endphp
                @foreach($chartRowList as $gIdx => $chartRow)
                    @php
                        $slotCenter = $padLeft + ($gIdx + 0.5) * $slotWidth;
                        $startX = $slotCenter - ($barGroupW / 2);
                    @endphp
                    <text x="{{ round($slotCenter, 1) }}" y="{{ $baselineY + 18 }}" class="whmcs-chart-axis" text-anchor="middle">{{ $xLabels[$gIdx] ?? '' }}</text>
                    @foreach($series as $sIdx => $serie)
                        @php
                            $val = max(0.0, (float) ($chartRow[$serie['key']] ?? 0));
                            $topY = $yAt($val);
                            $barH = max(0, $baselineY - $topY);
                            $barX = $startX + $sIdx * ($barW + 3);
                        @endphp
                        @if($barH > 0)
                        <rect x="{{ round($barX, 1) }}" y="{{ round($topY, 1) }}" width="{{ round($barW, 1) }}" height="{{ round($barH, 1) }}" fill="{{ $serie['color'] }}">
                            <title>{{ ($xLabels[$gIdx] ?? '') . ' (' . report_text($serie['label']) . '): ' . number_format($val, 0) }}</title>
                        </rect>
                        @endif
                    @endforeach
                @endforeach
            @elseif($chartType === 'area' && count($chartRowList) > 0)
                @php
                    $stepLabelMod = count($xLabels) > 15 ? 2 : 1;
                @endphp
                @foreach($xLabels as $index => $label)
                    @if($index % $stepLabelMod === 0)
                        @if(count($xLabels) > 15)
                        <text x="{{ round($xAt($index), 1) }}" y="{{ $padTop + $plotHeight + 16 }}" class="whmcs-chart-axis" text-anchor="end"
                              transform="rotate(-30 {{ round($xAt($index), 1) }} {{ $padTop + $plotHeight + 16 }})">{{ $label }}</text>
                        @else
                        <text x="{{ round($xAt($index), 1) }}" y="{{ $padTop + $plotHeight + 20 }}" class="whmcs-chart-axis" text-anchor="middle">{{ $label }}</text>
                        @endif
                    @endif
                @endforeach
                @foreach($series as $serie)
                    @php
                        $linePoints = [];
                        foreach ($chartRowList as $index => $chartRow) {
                            $linePoints[] = round($xAt($index), 1).','.round($yAt((float) ($chartRow[$serie['key']] ?? 0)), 1);
                        }
                        $baseline = round($padTop + $plotHeight, 1);
                        $areaPoints = round($padLeft, 1).','.$baseline.' '.implode(' ', $linePoints).' '.round($xAt($points - 1), 1).','.$baseline;
                    @endphp
                    <polygon points="{{ $areaPoints }}" fill="{{ $serie['color'] }}" fill-opacity="0.22" stroke="none" />
                    <polyline points="{{ implode(' ', $linePoints) }}" fill="none" stroke="{{ $serie['color'] }}" stroke-width="2" />
                @endforeach
            @elseif(count($chartRowList) > 0)
                @foreach($xLabels as $index => $label)
                    @if($index % 2 === 0)
                    <text x="{{ round($xAt($index), 1) }}" y="{{ $chartHeight - 22 }}" class="whmcs-chart-axis" text-anchor="end"
                          transform="rotate(-45 {{ round($xAt($index), 1) }} {{ $chartHeight - 22 }})">{{ $label }}</text>
                    @endif
                @endforeach
                @foreach($series as $serie)
                    @php
                        $linePoints = [];
                        foreach ($chartRowList as $index => $chartRow) {
                            $linePoints[] = round($xAt($index), 1).','.round($yAt((float) ($chartRow[$serie['key']] ?? 0)), 1);
                        }
                        $baseline = round($padTop + $plotHeight, 1);
                        $areaPoints = round($padLeft, 1).','.$baseline.' '.implode(' ', $linePoints).' '.round($xAt($points - 1), 1).','.$baseline;
                    @endphp
                    <polygon points="{{ $areaPoints }}" fill="{{ $serie['color'] }}" fill-opacity="0.16" stroke="none" />
                    <polyline points="{{ implode(' ', $linePoints) }}" fill="none" stroke="{{ $serie['color'] }}" stroke-width="2" />
                @endforeach
            @endif
        </svg>

        @if($chartLegendPos === 'right')
        <ul class="whmcs-chart-legend">
            @foreach($series as $serie)
            <li><span class="whmcs-chart-swatch" style="background: {{ $serie['color'] }}"></span>{{ report_text($serie['label']) }}</li>
            @endforeach
        </ul>
        @endif
    </div>
</div>
@endif

@if(!empty($subtitleLinks))
<div class="whmcs-report-switcher">
    @foreach($subtitleLinks as $link)
        @if(!$loop->first) | @endif
        <a href="{{ $link['url'] }}" class="@if(!empty($link['active'])) active-tab @endif">{{ report_text($link['label']) }}</a>
    @endforeach
</div>
@endif

@if(count($rows) > 0)
<div class="whmcs-table-scroll">
<table class="whmcs-report-table" width="100%" border="0" cellspacing="0" cellpadding="3">
    <thead>
        <tr>
            @foreach($columns as $col)
            <th>{{ report_text($col) }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @foreach($rows as $row)
        @php $values = is_object($row) ? array_values((array) $row) : array_values($row); @endphp
        <tr>
            @foreach($values as $i => $val)
            <td>
                @if(in_array($i, $moneyColumns ?? [], true) && is_numeric($val))
                    {{ \App\Http\Controllers\Admin\InvoiceController::formatWhmcsMoney((float) $val, $currencyCode, true) }}
                @elseif(is_numeric($val) && $val > 100 && !str_contains((string) $val, '-') && !str_contains((string) ($columns[$i] ?? ''), 'ID'))
                    {{ number_format((float) $val, 2) }}
                @else
                    {{-- Only a label the report wrote itself (a metric's name, a status word), never a name or a tag. --}}
                    {{ is_string($val) && in_array($columns[$i] ?? '', ['Metric', 'Status'], true) ? report_text($val) : $val }}
                @endif
            </td>
            @endforeach
        </tr>
        @endforeach
    </tbody>
</table>
</div>
@elseif(! ($hideTableWhenEmpty ?? false))
    @if(!empty($emptyMessage) && count($columns) > 0)
    <div class="whmcs-table-scroll">
    <table class="whmcs-report-table" width="100%" border="0" cellspacing="0" cellpadding="3">
        <thead>
            <tr>
                @foreach($columns as $col)
                <th>{{ report_text($col) }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            <tr>
                <td colspan="{{ count($columns) }}" style="padding:16px;text-align:center;color:#555;border-bottom:none;">
                    {{ report_text($emptyMessage) }}
                </td>
            </tr>
        </tbody>
    </table>
    </div>
    @else
    <div class="whmcs-report-empty">{{ __('admin.no_results') }}</div>
    @endif
@endif

@if(!empty($footerSummary))
<div class="whmcs-report-summary">
    {{ report_text($footerSummary['label']) }}: {{ \App\Http\Controllers\Admin\InvoiceController::formatWhmcsMoney((float) $footerSummary['amount'], $currencyCode, true) }}
</div>
@endif

<div class="whmcs-report-footer">
    <div>
        @if($previous)
        <a href="{{ route('admin.reports.show', $report->getSlug()) }}?{{ http_build_query($previous['query']) }}">&laquo; {{ $previous['label'] }}</a>
        @endif
    </div>
    <div class="whmcs-report-generated">
        {{ report_text('Report Generated on') }} {{ now()->format('d/m/Y H:i') }}
    </div>
</div>

@endsection
