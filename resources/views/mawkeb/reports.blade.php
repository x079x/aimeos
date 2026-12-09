@extends('layouts.merchant')
@section('title', 'التقارير')
@php
    $pct = fn ($a, $b) => $b > 0 ? round($a * 100 / $b) : 0;
    $maxDaily = max(1, max(array_column($daily, 'orders') ?: [0]));
    $maxTop = max(1, (float) ($top->max('qty') ?? 0));
    $maxZone = max(1, (int) ($zones->max('orders') ?? 0));
    $delta = function ($now, $before, bool $lowerIsBetter = false) {
        if ($before == 0) { return $now > 0 ? ['جديد', 'up'] : null; }
        $p = round(($now - $before) * 100 / $before);
        if ($p == 0) { return ['كما هي', 'flat']; }
        $good = $lowerIsBetter ? $p < 0 : $p > 0;
        return [($p > 0 ? '▲ ' : '▼ ').abs($p).'٪', $good ? 'up' : 'down'];
    };
    $prevRate = fn ($a, $b) => $b > 0 ? $a * 100 / $b : 0;
@endphp
@section('content')
<div class="page-head">
    <div><h1>التقارير</h1><p>أرقام حقيقية من طلبات متجرك. الطلبات الملغاة والمرتجعة لا تُحسب في المبيعات.</p></div>
    <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
    <a class="btn ghost small" href="{{ route('mawkeb.reports', ['days' => $days, 'format' => 'csv']) }}">@include('mawkeb.partials.icon', ['name' => 'download'])تصدير</a>
    <nav class="seg" aria-label="الفترة">
        @foreach([7 => '7 أيام', 30 => '30 يوماً', 90 => '3 أشهر', 365 => 'سنة'] as $d => $label)
            <a href="{{ route('mawkeb.reports', ['days' => $d]) }}" @if($days === $d) aria-current="page" @endif><span>{{ $label }}</span></a>
        @endforeach
    </nav>
    </div>
</div>

@php
    $dSales = $delta($sales, $prev['sales']);
    $dAov = $delta($validCount ? $sales / $validCount : 0, $prev['aov']);
    $dDel = $delta($prevRate($delivered, $all), $prevRate($prev['delivered'], $prev['all']));
    $dFail = $delta($prevRate($canceled + $returned, $all), $prevRate($prev['canceled'] + $prev['returned'], $prev['all']), true);
    $chip = fn ($d) => $d ? '<span class="delta '.$d[1].'" title="مقارنة بالفترة السابقة">'.e($d[0]).'</span>' : '';
@endphp
<div class="figures">
    <div class="figure"><div class="label">المبيعات {!! $chip($dSales) !!}</div><div class="value num">{{ number_format($sales, 2) }} <small>₪</small></div><div class="hint">من {{ $validCount }} طلب · قبلها {{ number_format($prev['sales'], 0) }} ₪</div></div>
    <div class="figure"><div class="label">متوسط قيمة الطلب {!! $chip($dAov) !!}</div><div class="value num">{{ $validCount ? number_format($sales / $validCount, 2) : '0' }} <small>₪</small></div><div class="hint">بدون التوصيل</div></div>
    <div class="figure"><div class="label">نسبة التسليم {!! $chip($dDel) !!}</div><div class="value num">{{ $pct($delivered, $all) }}<small>٪</small></div><div class="hint">{{ $delivered }} من {{ $all }} طلب سُلّم</div></div>
    <div class="figure"><div class="label">ملغي ومرتجع {!! $chip($dFail) !!}</div><div class="value num">{{ $pct($canceled + $returned, $all) }}<small>٪</small></div><div class="hint">{{ $canceled }} ملغي · {{ $returned }} مرتجع</div></div>
</div>

<div class="grid-2">
    <div class="stack">
        <section class="panel">
            <div class="panel-head"><h2>الطلبات يومياً</h2><span class="muted small">آخر {{ count($daily) }} يوماً</span></div>
            <div class="chart" style="grid-template-columns:repeat({{ count($daily) }},1fr)">
                @foreach($daily as $d)
                    <div class="bar" title="{{ $d['label'] }}: {{ $d['orders'] }} طلب"><span class="n">{{ $d['orders'] ?: '' }}</span><i class="{{ $d['orders'] ? '' : 'zero' }}" style="height:{{ $d['orders'] ? max(4, round($d['orders'] * 100 / $maxDaily)) : 3 }}%"></i>@if(count($daily) <= 14 || $loop->index % 3 === 0)<small>{{ $d['label'] }}</small>@else<small>&nbsp;</small>@endif</div>
                @endforeach
            </div>
        </section>
        <section class="panel">
            <h2>الأكثر مبيعاً</h2>
            @forelse($top as $t)
                <div class="hbar"><span class="hb-name">{{ $t->name }}</span><span class="hb-track"><i style="width:{{ round($t->qty * 100 / $maxTop) }}%"></i></span><span class="hb-val num">{{ rtrim(rtrim(number_format((float) $t->qty, 2, '.', ''), '0'), '.') }} قطعة · {{ number_format((float) $t->revenue, 0) }} ₪</span></div>
            @empty
                <p class="muted" style="margin:10px 0 0">لا توجد مبيعات في هذه الفترة.</p>
            @endforelse
        </section>
    </div>
    <div class="stack">
        <section class="panel">
            <h2>الطلبات حسب منطقة التوصيل</h2>
            @forelse($zones as $z)
                <div class="hbar"><span class="hb-name">{{ $z->name }}</span><span class="hb-track"><i style="width:{{ round($z->orders * 100 / $maxZone) }}%"></i></span><span class="hb-val num">{{ $z->orders }}@if($z->failed) <span class="risk high" title="ملغي أو مرتجع">{{ $z->failed }} فشل</span>@endif</span></div>
            @empty
                <p class="muted" style="margin:10px 0 0">لا توجد طلبات.</p>
            @endforelse
        </section>
        <section class="panel">
            <h2>أكثر المدن طلباً</h2>
            <dl class="kv" style="margin-top:10px">@forelse($cities as $c)<dt>{{ $c->city ?: '—' }}</dt><dd class="num">{{ $c->orders }}</dd>@empty<dt class="muted">لا توجد بيانات</dt><dd></dd>@endforelse</dl>
        </section>
        <section class="panel">
            <h2>التسويق</h2>
            <dl class="kv" style="margin-top:10px">
                <dt>سلات متروكة</dt><dd class="num">{{ $leadTotal - $leadWon }}</dd>
                <dt>سلات اكتملت لاحقاً</dt><dd class="num">{{ $leadWon }}</dd>
                @foreach($coupons as $c)<dt>كود <span class="ltr">{{ $c->code }}</span></dt><dd class="num">{{ $c->orders }} طلب</dd>@endforeach
            </dl>
        </section>
    </div>
</div>
@endsection
