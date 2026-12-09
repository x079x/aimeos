@extends('layouts.merchant')
@section('title', 'المنتجات')
@section('content')
<div class="page-head">
    <div><h1>المنتجات</h1><p>{{ (int) $totals->published }} منشور في المتجر من أصل {{ (int) $totals->total }}</p></div>
    <div style="display:flex;gap:8px;flex-wrap:wrap"><a class="btn ghost" href="{{ route('mawkeb.categories') }}">الأقسام</a><a class="btn ghost" href="{{ route('mawkeb.reviews') }}">التقييمات</a><a class="btn ghost" href="{{ route('mawkeb.products.export') }}">@include('mawkeb.partials.icon', ['name' => 'download'])تصدير</a><a data-needs="products.manage" class="btn ghost" href="{{ route('mawkeb.products.import') }}">@include('mawkeb.partials.icon', ['name' => 'upload'])استيراد</a><a data-needs="products.manage" class="btn" href="{{ route('mawkeb.products.create') }}">@include('mawkeb.partials.icon', ['name' => 'plus'])إضافة منتج</a></div>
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

    <details class="price-tools" data-needs="products.manage" @if($errors->has('percent') || $errors->has('amount') || $errors->has('ids')) open @endif>
        <summary>@include('mawkeb.partials.icon', ['name' => 'tag'])تعديل الأسعار بالجملة</summary>
        <form method="post" action="{{ route('mawkeb.products.prices') }}" id="prices-form" class="price-form">@csrf
            <div class="field"><label for="pt-scope">على</label>
                <select id="pt-scope" name="scope" data-scope>
                    <option value="selected">المنتجات المحددة في القائمة</option>
                    @foreach($categoryList as $cat)<option value="cat-{{ $cat->id }}">كل منتجات قسم «{{ $cat->label }}»</option>@endforeach
                </select></div>
            <div class="field"><label for="pt-mode">العملية</label>
                <select id="pt-mode" name="mode" data-mode>
                    <option value="sale">خصم بنسبة (يظهر السعر القديم مشطوباً)</option>
                    <option value="end_sale">إنهاء الخصم وإرجاع السعر الأصلي</option>
                    <option value="raise">رفع الأسعار بنسبة</option>
                    <option value="lower">تخفيض الأسعار بنسبة (بدون شطب)</option>
                    <option value="set">سعر موحد</option>
                </select></div>
            <div class="field" data-for="percent"><label for="pt-percent">النسبة ٪</label><input id="pt-percent" class="num" type="number" name="percent" min="1" max="90" step="0.5" value="{{ old('percent', 10) }}"></div>
            <div class="field" data-for="amount" hidden><label for="pt-amount">السعر ₪</label><input id="pt-amount" class="num" type="number" name="amount" min="0" step="0.01" value="{{ old('amount') }}"></div>
            <input type="hidden" name="category" data-category>
            <button class="btn dark" type="submit">تطبيق</button>
        </form>
        @error('ids')<p class="error">{{ $message }}</p>@enderror @error('percent')<p class="error">{{ $message }}</p>@enderror @error('amount')<p class="error">{{ $message }}</p>@enderror
    </details>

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
                <div><a class="btn ghost" href="{{ route('mawkeb.products.export') }}">@include('mawkeb.partials.icon', ['name' => 'download'])تصدير</a><a data-needs="products.manage" class="btn ghost" href="{{ route('mawkeb.products.import') }}">@include('mawkeb.partials.icon', ['name' => 'upload'])استيراد</a><a data-needs="products.manage" class="btn" href="{{ route('mawkeb.products.create') }}">إضافة منتج</a></div>
            @endif
        </div>
    @endif
</section>
@push('scripts')
<script>
(function () {
    var form = document.getElementById('prices-form'); if (!form) return;
    var mode = form.querySelector('[data-mode]'), scope = form.querySelector('[data-scope]');
    function sync() {
        form.querySelector('[data-for=percent]').hidden = mode.value === 'set' || mode.value === 'end_sale';
        form.querySelector('[data-for=amount]').hidden = mode.value !== 'set';
    }
    mode.addEventListener('change', sync); sync();
    form.addEventListener('submit', function (e) {
        form.querySelectorAll('input[name="ids[]"]').forEach(function (i) { i.remove(); });
        form.querySelector('[data-category]').value = '';
        if (scope.value === 'selected') {
            var checked = document.querySelectorAll('.row-check:checked');
            if (!checked.length) { e.preventDefault(); alertBox('حدد منتجات من القائمة أولاً، أو اختر قسماً.'); return; }
            checked.forEach(function (c) { var i = document.createElement('input'); i.type = 'hidden'; i.name = 'ids[]'; i.value = c.value; form.appendChild(i); });
        } else { form.querySelector('[data-category]').value = scope.value.slice(4); }
    });
    function alertBox(msg) { var p = form.parentNode.querySelector('.error.js') || document.createElement('p'); p.className = 'error js'; p.textContent = msg; form.after(p); }
})();
</script>
@endpush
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
