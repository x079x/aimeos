@extends('layouts.merchant')
@section('title', 'العملاء')
@section('content')
<div class="page-head">
    <div><h1>العملاء</h1><p>كل من طلب من متجرك، مجمّعين برقم الجوال. اعرف زبائنك المميزين ومن يرجّع الطلبات قبل أن تشحن.</p></div>
    <a class="btn ghost" href="{{ request()->fullUrlWithQuery(['format' => 'csv', 'page' => null]) }}">@include('mawkeb.partials.icon', ['name' => 'download'])تصدير Excel (CSV)</a>
</div>
<section class="panel">
    <nav class="tabs" aria-label="تصنيف العملاء">
        <a href="{{ route('mawkeb.customers', array_filter(['q' => $q ?: null, 'sort' => $sort])) }}" @if(!$tag) aria-current="true" @endif>كل العملاء<span class="n num">{{ $total }}</span></a>
        @foreach($tags as $key => $label)
            <a href="{{ route('mawkeb.customers', array_filter(['tag' => $key, 'q' => $q ?: null, 'sort' => $sort])) }}" @if($tag === $key) aria-current="true" @endif>{{ $label }}</a>
        @endforeach
    </nav>
    <form class="toolbar" method="get">
        @if($tag)<input type="hidden" name="tag" value="{{ $tag }}">@endif
        <div class="search">@include('mawkeb.partials.icon', ['name' => 'search'])<input type="search" name="q" maxlength="80" value="{{ $q }}" placeholder="اسم الزبون أو رقم جواله" aria-label="بحث في العملاء"></div>
        <label class="sr" for="sort">الترتيب</label>
        <select id="sort" name="sort" style="width:auto" onchange="this.form.submit()">
            <option value="last" @selected($sort === 'last')>آخر طلب</option>
            <option value="orders" @selected($sort === 'orders')>الأكثر طلباً</option>
            <option value="spent" @selected($sort === 'spent')>الأعلى مشتريات</option>
        </select>
        <button class="btn dark" type="submit">بحث</button>
        @if($q)<a class="link" href="{{ route('mawkeb.customers', array_filter(['tag' => $tag])) }}">مسح البحث</a>@endif
    </form>
    @if($customers->count())
        <table class="table cards">
            <thead><tr><th>الزبون</th><th data-hide-sm>المدينة</th><th>الطلبات</th><th class="end">المشتريات</th><th class="end" data-hide-sm>آخر طلب</th></tr></thead>
            <tbody>
            @foreach($customers as $c)
                @php($m = $meta[$c->phone] ?? null)
                <tr>
                    <td class="wide">
                        <a class="link" href="{{ route('mawkeb.customers.show', $c->phone) }}"><b>{{ $c->name ?: 'بدون اسم' }}</b></a> <span class="ltr muted">{{ $c->phone }}</span>
                        @if($m && $m->tag)<span class="badge {{ $m->tag === 'careful' ? 'pending' : 'ok' }}">{{ $tags[$m->tag] }}</span>@endif
                        @if(isset($blocked[$c->phone]))<span class="badge bad">محظور</span>@endif
                        @if($c->returned > 0)<span class="risk {{ $c->returned >= 2 ? 'high' : 'medium' }}" title="طلبات رُفضت أو رجعت">{{ $c->returned }} مرتجع</span>@endif
                    </td>
                    <td data-hide-sm>{{ $c->city }}</td>
                    <td class="num"><b>{{ $c->orders }}</b> <span class="muted small">· سُلّم {{ $c->delivered }}</span></td>
                    <td class="end num"><b>{{ number_format((float) $c->spent, 2) }} ₪</b></td>
                    <td class="end muted small" data-hide-sm>{{ \Illuminate\Support\Carbon::parse($c->last_at)->locale('ar')->diffForHumans() }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
        @if($customers->hasPages())<div class="pager"><span class="num">{{ $customers->firstItem() }}–{{ $customers->lastItem() }} من {{ $customers->total() }}</span><span style="display:flex;gap:8px">@if($customers->previousPageUrl())<a class="btn small ghost" href="{{ $customers->previousPageUrl() }}">السابق</a>@endif @if($customers->nextPageUrl())<a class="btn small ghost" href="{{ $customers->nextPageUrl() }}">التالي</a>@endif</span></div>@endif
    @else
        <div class="empty">@include('mawkeb.partials.icon', ['name' => 'users'])
            @if($q || $tag)<b>لا يوجد عملاء مطابقون</b>جرّب بحثاً آخر.@else<b>لا يوجد عملاء بعد</b>يظهر هنا كل زبون بعد أول طلب له.@endif
        </div>
    @endif
</section>
@endsection
