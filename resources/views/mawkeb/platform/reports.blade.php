@extends('layouts.merchant')
@section('title', 'تقارير المنصة')
@section('content')
@php
    $pct = fn ($a, $b) => $b > 0 ? round($a * 100 / $b) : 0;
    $maxDaily = max(1, max(array_column($daily, 'orders') ?: [0]));
    $maxArea = max(1, (int) ($areas->max() ?? 0));
@endphp
@include('mawkeb.platform.nav', ['title' => 'تقارير المنصة', 'subtitle' => 'أداء كل المتاجر في الفترة المختارة (بدون متجر الإعداد الافتراضي).',
    'actions' => '<a class="btn ghost small" href="'.e(route('mawkeb.platform.reports', ['days' => $days, 'format' => 'csv'])).'">تصدير</a>'])
<nav class="seg" aria-label="الفترة" style="margin-bottom:16px">
    @foreach([7 => '7 أيام', 30 => '30 يوماً', 90 => '3 أشهر', 365 => 'سنة'] as $d => $label)
        <a href="{{ route('mawkeb.platform.reports', ['days' => $d]) }}" @if($days === $d) aria-current="page" @endif><span>{{ $label }}</span></a>
    @endforeach
</nav>
<div class="figures">
    <div class="figure"><div class="label">الطلبات</div><div class="value num">{{ number_format($totals['orders']) }}</div><div class="hint">من {{ $totals['active'] }} متجر نشط</div></div>
    <div class="figure"><div class="label">المبيعات</div><div class="value num">{{ number_format($totals['sales'], 0) }} <small>₪</small></div><div class="hint">بدون الملغي والمرتجع والتوصيل</div></div>
    <div class="figure"><div class="label">نسبة التسليم</div><div class="value num">{{ $pct($totals['delivered'], $totals['orders']) }}<small>٪</small></div><div class="hint">{{ $totals['delivered'] }} طلب سُلّم</div></div>
    <div class="figure"><div class="label">مرتجع ومرفوض</div><div class="value num">{{ $pct($totals['returned'], $totals['orders']) }}<small>٪</small></div><div class="hint">{{ $totals['canceled'] }} ملغي</div></div>
</div>
<div class="grid-2">
    <section class="panel">
        <div class="panel-head"><h2>الطلبات يومياً</h2></div>
        <div class="chart" style="grid-template-columns:repeat({{ count($daily) }},1fr)">
            @foreach($daily as $d)
                <div class="bar" title="{{ $d['label'] }}: {{ $d['orders'] }}"><span class="n">{{ $d['orders'] ?: '' }}</span><i class="{{ $d['orders'] ? '' : 'zero' }}" style="height:{{ $d['orders'] ? max(4, round($d['orders'] * 100 / $maxDaily)) : 3 }}%"></i>@if(count($daily) <= 14 || $loop->index % 3 === 0)<small>{{ $d['label'] }}</small>@else<small>&nbsp;</small>@endif</div>
            @endforeach
        </div>
    </section>
    <section class="panel">
        <h2>الطلبات حسب المنطقة</h2>
        @forelse($areas as $area => $n)
            <div class="hbar"><span class="hb-name">{{ $area }}</span><span class="hb-track"><i style="width:{{ round($n * 100 / $maxArea) }}%"></i></span><span class="hb-val num">{{ $n }}</span></div>
        @empty<p class="muted" style="margin:10px 0 0">لا توجد طلبات.</p>@endforelse
    </section>
</div>
<section class="panel flush" style="margin-top:16px">
    <table class="table cards">
        <thead><tr><th style="padding-right:22px">المتجر</th><th>المنتجات</th><th>الطلبات</th><th>المبيعات</th><th data-hide-sm>التسليم</th><th data-hide-sm>مرتجع</th><th class="end" data-hide-sm>آخر طلب</th></tr></thead>
        <tbody>
        @foreach($rows as $r)
            <tr>
                <td style="padding-right:22px"><a class="link" href="{{ route('mawkeb.platform.store', $r->id) }}"><b>{{ $r->label }}</b></a> @if(!$r->status)<span class="badge bad">موقوف</span>@endif<div class="muted small ltr" style="text-align:right">{{ $r->code }}</div></td>
                <td class="num">{{ (int) $r->products }}</td>
                <td class="num"><b>{{ (int) $r->orders }}</b></td>
                <td class="num"><b>{{ number_format((float) $r->sales, 0) }} ₪</b></td>
                <td class="num" data-hide-sm>{{ $pct((int) $r->delivered, (int) $r->orders) }}٪</td>
                <td data-hide-sm>@if((int) $r->orders && $pct((int) $r->returned, (int) $r->orders) >= 25)<span class="risk high">{{ $pct((int) $r->returned, (int) $r->orders) }}٪</span>@else<span class="num">{{ $pct((int) $r->returned, (int) $r->orders) }}٪</span>@endif</td>
                <td class="end muted small" data-hide-sm>{{ $r->last_at ? \Illuminate\Support\Carbon::parse($r->last_at)->locale('ar')->diffForHumans() : '—' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</section>
@endsection
