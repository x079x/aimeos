@extends('layouts.merchant')
@section('title', 'إدارة المنصة')
@section('content')
@include('mawkeb.platform.nav', ['title' => 'إدارة المنصة'])
@if($stats['stuck'] > 0)
    <div class="notice bad"><span><b>{{ $stats['stuck'] }} طلب لم يدخل مسار التوصيل منذ أكثر من 10 دقائق.</b>تحقق من عمل المعالج الخلفي في سجلات Railway.</span></div>
@endif
<div class="figures">
    <div class="figure"><div class="label">المتاجر</div><div class="value num">{{ $stats['stores'] }}</div><div class="hint">{{ $stats['active'] }} نشط، {{ $stats['suspended'] }} موقوف</div></div>
    <div class="figure"><div class="label">التجار</div><div class="value num">{{ $stats['merchants'] }}</div><div class="hint">{{ $stats['verified'] }} حساب مؤكد</div></div>
    <div class="figure"><div class="label">الطلبات</div><div class="value num">{{ $stats['orders'] }}</div><div class="hint">اليوم {{ $stats['today'] }}، آخر 7 أيام {{ $stats['week'] }}</div></div>
    <div class="figure"><div class="label">قيمة الطلبات</div><div class="value num">{{ number_format($stats['value'], 2) }} <small>₪</small></div><div class="hint">بدون الملغية والمتجر التجريبي</div></div>
</div>
<div class="grid-2">
    <section class="panel">
        <div class="panel-head"><h2>أحدث المتاجر</h2><a class="link" href="{{ route('mawkeb.platform.stores') }}">كل المتاجر</a></div>
        @include('mawkeb.platform.store-table', ['stores' => $recentStores])
    </section>
    <div class="stack">
        <section class="panel">
            <h2>حالة النظام</h2>
            <dl class="kv" style="margin-top:12px">
                <dt>قاعدة البيانات</dt><dd><span class="badge ok">تعمل</span></dd>
                <dt>المعالج الخلفي</dt><dd>@if($health['worker'] && \Illuminate\Support\Carbon::parse($health['worker'])->gt(now()->subMinutes(5)))<span class="badge ok">يعمل</span> <span class="muted num" style="font-size:13px">{{ \Illuminate\Support\Carbon::parse($health['worker'])->diffForHumans() }}</span>@else<span class="badge bad">لا توجد إشارة</span>@endif</dd>
                <dt>البريد الإلكتروني</dt><dd>@if($health['mail'])<span class="badge ok">مفعّل</span>@else<span class="badge pending">غير مفعّل</span>@endif</dd>
                <dt>ربط شركة التوصيل</dt><dd>@if($health['carrier'] === 'none')<span class="badge pending">غير مفعّل</span>@else<span class="badge info">{{ $health['carrier'] }}</span>@endif</dd>
                @if($health['staging_verify'])<dt>التأكيد التجريبي</dt><dd><span class="badge pending">مفعّل (staging)</span></dd>@endif
            </dl>
        </section>
        <section class="panel">
            <div class="panel-head"><h2>الشحنات</h2><a class="link" href="{{ route('mawkeb.platform.shipments') }}">التفاصيل</a></div>
            @forelse(\App\Logistics\ShipmentState::LABELS as $state => $label)
                @if(($shipments[$state] ?? 0) > 0)
                    <div style="display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid var(--line-2)"><span>{{ $label }}</span><b class="num">{{ $shipments[$state] }}</b></div>
                @endif
            @empty @endforelse
            @if(!$shipments->sum())<p class="muted" style="margin:0">لا توجد شحنات في القائمة.</p>@endif
        </section>
    </div>
</div>
@endsection
