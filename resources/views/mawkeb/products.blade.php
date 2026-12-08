@extends('layouts.merchant')
@section('title', 'المنتجات')
@section('content')
<div class="page-head">
    <div><h1>المنتجات</h1><p>{{ (int) $totals->published }} منشور في المتجر من أصل {{ (int) $totals->total }}</p></div>
    <div style="display:flex;gap:8px;flex-wrap:wrap"><a class="btn ghost" href="{{ route('mawkeb.categories') }}">الأقسام</a><a class="btn ghost" href="{{ route('mawkeb.reviews') }}">التقييمات</a><a data-needs="products.manage" class="btn" href="{{ route('mawkeb.products.create') }}">@include('mawkeb.partials.icon', ['name' => 'plus'])إضافة منتج</a></div>
</div>

<section class="panel">
    <nav class="tabs" aria-label="حالة المنتج">
        <a href="{{ route('mawkeb.products', array_filter(['q' => $q ?: null])) }}" @if(!$status) aria-current="true" @endif>الكل<span class="n num">{{ (int) $totals->total }}</span></a>
        <a href="{{ route('mawkeb.products', array_filter(['status' => 'published', 'q' => $q ?: null])) }}" @if($status === 'published') aria-current="true" @endif>منشور<span class="n num">{{ (int) $totals->published }}</span></a>
        <a href="{{ route('mawkeb.products', array_filter(['status' => 'draft', 'q' => $q ?: null])) }}" @if($status === 'draft') aria-current="true" @endif>مسودة<span class="n num">{{ (int) $totals->total - (int) $totals->published }}</span></a>
    </nav>
    <form class="toolbar" method="get">
        @if($status)<input type="hidden" name="status" value="{{ $status }}">@endif
        <div class="search">@include('mawkeb.partials.icon', ['name' => 'search'])<input type="search" name="q" maxlength="100" value="{{ $q }}" placeholder="اسم المنتج أو رمزه" aria-label="بحث في المنتجات"></div>
        <button class="btn dark" type="submit">بحث</button>
        @if($q)<a class="link" href="{{ route('mawkeb.products', array_filter(['status' => $status])) }}">مسح البحث</a>@endif
    </form>

    @if($rows->count())
        <form data-needs="products.manage" id="bulk" method="post" action="{{ route('mawkeb.products.bulk') }}">@csrf
        <div class="bulkbar" id="bulkbar" hidden>
            <b><span id="bulk-count">0</span> محدد</b>
            <select name="action" aria-label="الإجراء" style="width:auto;min-height:38px"><option value="publish">نشر</option><option value="hide">إخفاء (مسودة)</option><option value="delete">حذف نهائي</option></select>
            <button class="btn small dark" type="submit">تطبيق</button>
        </div>
        </form>
        <table class="table cards">
            <thead><tr><th style="width:36px"><input type="checkbox" id="check-all" aria-label="تحديد الكل"></th><th>المنتج</th><th>السعر</th><th>المخزون</th><th>الحالة</th><th class="end"><span class="sr">إجراء</span></th></tr></thead>
            <tbody>
            @foreach($rows as $row)
                @php($x = $extras[$row->id] ?? [])
                <tr>
                    <td><input type="checkbox" name="ids[]" value="{{ $row->id }}" form="bulk" class="row-check" aria-label="تحديد {{ $row->label }}"></td>
                    <td class="wide">
                        <a class="prod" href="{{ route('mawkeb.products.edit', ['id' => $row->id]) }}">
                            @if(!empty($x['image']))<img class="thumb" src="{{ $x['image'] }}" alt="" loading="lazy">@else<span class="thumb">@include('mawkeb.partials.icon', ['name' => 'image'])</span>@endif
                            <span style="min-width:0"><b>{{ $row->label }}</b><small>{{ $row->code }}</small></span>
                        </a>
                    </td>
                    <td class="num">
                        @if(isset($x['price']))<b>{{ number_format((float) $x['price'], 2) }} ₪</b>@if($x['original'])<span class="strike">{{ number_format((float) $x['original'], 2) }}</span>@endif @else<span class="muted">—</span>@endif
                    </td>
                    <td class="num">
                        @if(($x['stock'] ?? null) === null)<span class="muted">غير محدود</span>
                        @elseif((float) $x['stock'] <= 0)<span class="badge bad">نفد</span>
                        @else{{ (int) $x['stock'] }}@endif
                    </td>
                    <td>@if((int) $row->status === 1)<span class="badge ok">منشور</span>@else<span class="badge draft">مسودة</span>@endif</td>
                    <td class="end" data-hide-sm><a class="btn small ghost" href="{{ route('mawkeb.products.edit', ['id' => $row->id]) }}">تعديل</a></td>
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
            @include('mawkeb.partials.icon', ['name' => 'box'])
            @if($q || $status)
                <b>لا توجد منتجات مطابقة</b>جرّب كلمة بحث أخرى.
            @else
                <b>متجرك جاهز لأول منتج</b>أضف اسم المنتج وسعره وصورته، وانشره ليظهر لزبائنك.
                <div><a data-needs="products.manage" class="btn" href="{{ route('mawkeb.products.create') }}">إضافة منتج</a></div>
            @endif
        </div>
    @endif
</section>
@endsection

@push('scripts')
<script>
(function () {
    var bar = document.getElementById('bulkbar'); if (!bar) return;
    var checks = document.querySelectorAll('.row-check'), all = document.getElementById('check-all'), count = document.getElementById('bulk-count');
    function sync() { var n = document.querySelectorAll('.row-check:checked').length; count.textContent = n; bar.hidden = n === 0; }
    checks.forEach(function (c) { c.addEventListener('change', sync); });
    all.addEventListener('change', function () { checks.forEach(function (c) { c.checked = all.checked; }); sync(); });
    document.getElementById('bulk').addEventListener('submit', function (e) {
        if (this.action.value === 'delete' && !confirm('حذف المنتجات المحددة نهائياً؟')) e.preventDefault();
    });
})();
</script>
@endpush
