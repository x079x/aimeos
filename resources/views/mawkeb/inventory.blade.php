@extends('layouts.merchant')
@section('title', 'المخزون')
@section('content')
<div class="page-head">
    <div><h1>المخزون</h1><p>المنتجات التي نفدت أو قاربت على النفاد، مع تعديل سريع للكميات.</p></div>
</div>
<section class="panel">
    <nav class="tabs" aria-label="حالة المخزون">
        <a href="{{ route('mawkeb.inventory', ['show' => 'low']) }}" @if($filter === 'low') aria-current="true" @endif>قارب على النفاد<span class="n num">{{ $counts['low'] }}</span></a>
        <a href="{{ route('mawkeb.inventory', ['show' => 'out']) }}" @if($filter === 'out') aria-current="true" @endif>نفد<span class="n num">{{ $counts['out'] }}</span></a>
        <a href="{{ route('mawkeb.inventory', ['show' => 'all']) }}" @if($filter === 'all') aria-current="true" @endif>كل المنتجات<span class="n num">{{ $counts['all'] }}</span></a>
    </nav>
    <form method="post" action="{{ route('mawkeb.inventory.update') }}" data-ro="products.manage">@csrf
        <div class="toolbar">
            <label for="threshold" style="font-size:14px">نبّهني عندما تصبح الكمية</label>
            <input id="threshold" class="num" type="number" name="threshold" min="0" max="1000" value="{{ $threshold }}" style="width:90px">
            <span class="muted small">قطع أو أقل</span>
        </div>
        @if($products->count())
            <table class="table">
                <thead><tr><th>المنتج</th><th>المقاسات والألوان</th><th style="width:130px">الكمية</th></tr></thead>
                <tbody>
                @foreach($products as $p)
                    @php($rows = $variants[$p->id] ?? collect())
                    <tr>
                        <td><a class="link" href="{{ route('mawkeb.products.edit', $p->id) }}"><b>{{ $p->label }}</b></a>
                            <div class="muted small ltr" style="text-align:right">{{ $p->code }}</div>
                            @if((int) $p->stocklevel <= 0)<span class="badge bad">نفد</span>@elseif((int) $p->stocklevel <= $threshold)<span class="badge pending">قارب على النفاد</span>@endif
                            @if(!(int) $p->status)<span class="badge draft">مسودة</span>@endif
                        </td>
                        <td>
                            @if($rows->count())
                                <div class="variant-cells">
                                @foreach($rows as $v)
                                    <label class="vcell {{ $v->qty <= 0 ? 'is-out' : ($v->qty <= $threshold ? 'is-low' : '') }}"><span>{{ trim($v->size.' '.$v->color) ?: '—' }}</span>
                                        <input class="num" type="number" min="0" max="1000000" name="variant[{{ $v->id }}]" value="{{ $v->qty }}" aria-label="كمية {{ $p->label }} {{ $v->size }} {{ $v->color }}"></label>
                                @endforeach
                                </div>
                            @else<span class="muted small">بدون تقسيم</span>@endif
                        </td>
                        <td>
                            @if($rows->count())<b class="num">{{ (int) $p->stocklevel }}</b><div class="muted small">مجموع المقاسات</div>
                            @else<input class="num" type="number" min="0" max="1000000" name="stock[{{ $p->id }}]" value="{{ (int) $p->stocklevel }}" aria-label="كمية {{ $p->label }}">@endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            @if($products->hasPages())<div class="pager"><span class="num">{{ $products->firstItem() }}–{{ $products->lastItem() }} من {{ $products->total() }}</span><span style="display:flex;gap:8px">@if($products->previousPageUrl())<a class="btn small ghost" href="{{ $products->previousPageUrl() }}">السابق</a>@endif @if($products->nextPageUrl())<a class="btn small ghost" href="{{ $products->nextPageUrl() }}">التالي</a>@endif</span></div>@endif
        @else
            <div class="empty">@include('mawkeb.partials.icon', ['name' => 'layers'])<b>{{ $filter === 'all' ? 'لا توجد منتجات' : 'كل منتجاتك متوفرة' }}</b>{{ $filter === 'all' ? '' : 'لا يوجد منتج تحت الحد الذي حددته.' }}</div>
        @endif
        <div class="savebar"><button class="btn" type="submit">حفظ الكميات</button></div>
    </form>
</section>
@endsection
