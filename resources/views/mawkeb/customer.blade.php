@extends('layouts.merchant')
@section('title', $summary->name ?: $phone)
@section('content')
@php($badge = fn ($d, $p) => \App\Support\OrderStatus::badge($d, $p))
<div class="page-head">
    <div>
        <a class="back" href="{{ route('mawkeb.customers') }}">@include('mawkeb.partials.icon', ['name' => 'back'])العملاء</a>
        <h1>{{ $summary->name ?: 'بدون اسم' }}</h1>
        <p class="ltr" style="text-align:right">{{ $phone }}@if($summary->city) · {{ $summary->city }}@endif</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        @if($wa)<a class="btn wa" target="_blank" rel="noopener" href="https://wa.me/{{ $wa }}">@include('mawkeb.partials.icon', ['name' => 'whatsapp'])واتساب</a>@endif
        <a class="btn ghost" href="tel:{{ $phone }}">@include('mawkeb.partials.icon', ['name' => 'phone'])اتصال</a>
        <a class="btn" data-needs="orders.manage" href="{{ route('mawkeb.orders.create', ['phone' => $phone]) }}">@include('mawkeb.partials.icon', ['name' => 'plus'])طلب جديد له</a>
    </div>
</div>
<div class="figures">
    <div class="figure"><div class="label">الطلبات</div><div class="value num">{{ $summary->orders }}</div><div class="hint">آخرها {{ \Illuminate\Support\Carbon::parse($summary->last_at)->locale('ar')->diffForHumans() }}</div></div>
    <div class="figure"><div class="label">المشتريات</div><div class="value num">{{ number_format((float) $summary->spent, 2) }} <small>₪</small></div><div class="hint">بدون الملغي والمرتجع</div></div>
    <div class="figure"><div class="label">تم التسليم</div><div class="value num">{{ $summary->delivered }}</div><div class="hint">من {{ $summary->orders }} طلب</div></div>
    <div class="figure"><div class="label">مرتجع أو مرفوض</div><div class="value num" @if($summary->returned) style="color:var(--bad)" @endif>{{ $summary->returned }}</div><div class="hint">{{ $summary->canceled }} ملغي</div></div>
</div>
<div class="grid-2">
    <section class="panel flush">
        <div class="panel-head pad"><h2>طلباته</h2></div>
        <table class="table cards">
            <thead><tr><th style="padding-right:22px">الطلب</th><th data-hide-sm>العنوان</th><th>الحالة</th><th class="end">المبلغ</th></tr></thead>
            <tbody>
            @foreach($orders as $o)
                <tr>
                    <td style="padding-right:22px"><a class="link" href="{{ route('mawkeb.orders.show', $o->id) }}">#{{ $o->id }}</a><div class="muted num small">{{ \Illuminate\Support\Carbon::parse($o->ctime)->format('Y/m/d') }}</div></td>
                    <td data-hide-sm>{{ $o->city }} · {{ \Illuminate\Support\Str::limit($o->address1, 40) }}</td>
                    <td><span class="badge {{ $badge((int) $o->statusdelivery, (int) $o->statuspayment) }}">{{ \App\Support\OrderStatus::deliveryLabel((int) $o->statusdelivery, (int) $o->statuspayment) }}</span></td>
                    <td class="end num"><b>{{ number_format((float) $o->price + (float) $o->costs, 2) }} ₪</b></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </section>
    <div class="stack">
        <section class="panel" data-ro="orders.manage">
            <h2>تصنيف وملاحظة</h2>
            <p class="sub">لا تظهر للزبون. تظهر لفريقك فقط.</p>
            <form method="post" action="{{ route('mawkeb.customers.update', $phone) }}">@csrf
                <div class="field"><label for="tag">التصنيف</label>
                    <select id="tag" name="tag"><option value="">بدون</option>@foreach($tags as $k => $l)<option value="{{ $k }}" @selected(($meta->tag ?? null) === $k)>{{ $l }}</option>@endforeach</select></div>
                <div class="field"><label for="note">ملاحظة</label><textarea id="note" name="note" rows="4" maxlength="1000" placeholder="مثال: يفضّل الاتصال بعد الساعة 5">{{ old('note', $meta->note ?? '') }}</textarea></div>
                <button class="btn" type="submit">حفظ</button>
            </form>
        </section>
        <section class="panel">
            <h2>الحماية</h2>
            @if($blocked)
                <p class="sub">هذا الرقم <b>محظور</b>، ولا يستطيع الطلب من متجرك.</p>
            @else
                <p class="sub">إذا كان هذا الزبون يطلب ولا يستلم، احظر رقمه من صفحة الحماية.</p>
            @endif
            <a class="btn ghost small" data-needs="settings" href="{{ route('mawkeb.protection') }}">صفحة الحماية</a>
        </section>
    </div>
</div>
@endsection
