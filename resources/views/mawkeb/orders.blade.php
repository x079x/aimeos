@extends('layouts.merchant')
@section('title', 'الطلبات')
@section('content')
@php
    $tabList = ['' => ['كل الطلبات', $tabs->sum()], 'new' => ['جديدة', $tabs['-1'] ?? 0]];
    foreach (\App\Support\OrderStatus::DELIVERY_LABELS as $value => $label) { $tabList[(string) $value] = [$label, $tabs[(string) $value] ?? 0]; }
    $tabList['canceled'] = ['ملغية', $tabs['canceled'] ?? 0];
    $badge = fn ($d, $p) => \App\Support\OrderStatus::badge($d, $p);
@endphp
<div class="page-head">
    <div><h1>الطلبات</h1><p>كل طلب يصل من متجرك يظهر هنا فوراً، ويمكنك متابعته حتى التسليم.</p></div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a class="btn ghost" href="{{ request()->fullUrlWithQuery(['format' => 'csv']) }}">@include('mawkeb.partials.icon', ['name' => 'download'])تصدير Excel (CSV)</a>
        <a class="btn" data-needs="orders.manage" href="{{ route('mawkeb.orders.create') }}">@include('mawkeb.partials.icon', ['name' => 'plus'])طلب يدوي</a>
    </div>
</div>

@if($errors->any())<div class="notice bad" role="alert"><span>{{ $errors->first() }}</span></div>@endif

<section class="panel">
    <nav class="tabs" aria-label="حالة الطلب">
        @foreach($tabList as $value => [$label, $count])
            @if($value === '' || $count || (string) $status === (string) $value)
                <a href="{{ route('mawkeb.orders', array_filter(['delivery' => $value, 'q' => $q ?: null])) }}" @if((string) $status === (string) $value) aria-current="true" @endif>{{ $label }}<span class="n num">{{ $count }}</span></a>
            @endif
        @endforeach
    </nav>

    <form class="toolbar" method="get">
        @if($status !== null)<input type="hidden" name="delivery" value="{{ $status }}">@endif
        <div class="search">@include('mawkeb.partials.icon', ['name' => 'search'])<input type="search" name="q" maxlength="100" value="{{ $q }}" placeholder="اسم الزبون أو رقم الهاتف أو رقم الطلب" aria-label="بحث في الطلبات"></div>
        <label class="sr" for="from">من تاريخ</label><input id="from" type="date" name="from" value="{{ request('from') }}" style="width:auto">
        <label class="sr" for="to">إلى تاريخ</label><input id="to" type="date" name="to" value="{{ request('to') }}" style="width:auto">
        <button class="btn dark" type="submit">بحث</button>
        @if($q || request('from') || request('to'))<a class="link" href="{{ route('mawkeb.orders', array_filter(['delivery' => $status])) }}">مسح البحث</a>@endif
    </form>

    @if($rows->count())
        <table class="table cards">
            <thead><tr><th>الطلب</th><th>الزبون</th><th>المنطقة</th><th>الحالة</th><th class="end">مبلغ التحصيل</th></tr></thead>
            <tbody>
            @foreach($rows as $row)
                @php($cust = $customers[$row->id] ?? null)
                <tr>
                    <td>
                        <a class="link" href="{{ route('mawkeb.orders.show', ['id' => $row->id]) }}">#{{ $row->id }}</a>
                        <div class="muted num" style="font-size:13px">{{ \Illuminate\Support\Carbon::parse($row->ctime)->format('Y/m/d H:i') }}</div>
                    </td>
                    <td class="wide">
                        @if($cust)<b>{{ trim($cust->firstname.' '.$cust->lastname) }}</b> <span class="ltr muted">{{ $cust->mobile ?: $cust->telephone }}</span>@else<span class="muted">بدون عنوان</span>@endif
                        @php($rk = $risks[$row->id] ?? null)
                        @if($rk && $rk['confirmed'])<span class="risk ok" title="تم التأكيد مع الزبون">✓ مؤكَّد</span>
                        @elseif($rk && $rk['level'] !== 'none')<span class="risk {{ $rk['level'] }}" title="{{ implode('، ', $rk['reasons']) }}">{{ $rk['level'] === 'high' ? 'خطر' : 'انتبه' }}: {{ $rk['reasons'][0] }}</span>@endif
                    </td>
                    <td data-hide-sm>{{ $cust ? trim(($cust->city ?? '')) : '' }}</td>
                    <td><span class="badge {{ $badge((int) $row->statusdelivery, (int) $row->statuspayment) }}">{{ \App\Support\OrderStatus::deliveryLabel((int) $row->statusdelivery, (int) $row->statuspayment) }}</span></td>
                    <td class="end num"><b>{{ number_format((float) $row->price + (float) $row->costs, 2) }} ₪</b></td>
                </tr>
            @endforeach
            </tbody>
        </table>
        <div class="pager">
            <span class="num">{{ $rows->firstItem() }}–{{ $rows->lastItem() }} من {{ $rows->total() }}</span>
            <span style="display:flex;gap:8px">
                @if($rows->previousPageUrl())<a class="btn small ghost" href="{{ $rows->previousPageUrl() }}">السابق</a>@endif
                @if($rows->nextPageUrl())<a class="btn small ghost" href="{{ $rows->nextPageUrl() }}">التالي</a>@endif
            </span>
        </div>
    @else
        <div class="empty">
            @include('mawkeb.partials.icon', ['name' => 'cart'])
            @if($q || $status !== null || request('from'))
                <b>لا توجد طلبات مطابقة</b>جرّب كلمة بحث أخرى أو اعرض كل الطلبات.
                <div><a class="btn ghost" href="{{ route('mawkeb.orders') }}">كل الطلبات</a></div>
            @else
                <b>لم يصلك أي طلب بعد</b>شارك رابط متجرك مع زبائنك، وكل طلب جديد سيظهر هنا.
                <div><a class="btn" href="{{ route('mawkeb.dashboard') }}">نسخ رابط المتجر</a></div>
            @endif
        </div>
    @endif
</section>
@endsection
