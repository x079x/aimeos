@extends('layouts.merchant')
@section('title', 'كودات الخصم')
@section('content')
<div class="page-head"><div><h1>كودات الخصم</h1><p>أعطِ زبائنك كوداً يكتبونه عند إتمام الطلب. مفيد لإعلانات المؤثرين والمناسبات.</p></div><a class="btn" href="#new">@include('mawkeb.partials.icon', ['name' => 'plus'])كود جديد</a></div>
@if($errors->any())<div class="notice bad" role="alert"><span><b>لم يتم الحفظ.</b>راجع الحقول المظللة بالأحمر.</span></div>@endif
<div class="stack">
    <section class="panel">
        <h2>عروض تلقائية بدون كود</h2>
        <p class="sub">تُطبّق وحدها على كل زبون تنطبق عليه، وتظهر له في السلة وصفحة الطلب.</p>
        <form method="post" action="{{ route('mawkeb.coupons.auto') }}" class="auto-offers">@csrf
            <div class="field"><label for="free_shipping_min">توصيل مجاني للطلبات من</label><div class="money"><input id="free_shipping_min" class="num" type="number" step="1" min="0" name="free_shipping_min" value="{{ old('free_shipping_min', $offers['free_min'] ?: '') }}" placeholder="مثال: 200"></div><p class="help">اتركه فارغاً لإيقافه.</p></div>
            <div class="field"><label for="discount_percent">خصم تلقائي ٪</label><input id="discount_percent" class="num" type="number" step="0.5" min="0" max="90" name="discount_percent" value="{{ old('discount_percent', $offers['percent'] ?: '') }}" placeholder="مثال: 10"></div>
            <div class="field"><label for="discount_min">للطلبات من</label><div class="money"><input id="discount_min" class="num" type="number" step="1" min="0" name="discount_min" value="{{ old('discount_min', $offers['min'] ?: '') }}" placeholder="مثال: 300"></div></div>
            <button class="btn dark" type="submit">حفظ</button>
        </form>
        @if($offers['free_min'] > 0 || $offers['percent'] > 0)
            <p class="muted small" style="margin:8px 0 0">فعّال الآن:
                @if($offers['free_min'] > 0) توصيل مجاني من {{ rtrim(rtrim(number_format($offers['free_min'], 2), '0'), '.') }} ₪.@endif
                @if($offers['percent'] > 0) خصم {{ rtrim(rtrim(number_format($offers['percent'], 2), '0'), '.') }}٪@if($offers['min'] > 0) للطلبات من {{ rtrim(rtrim(number_format($offers['min'], 2), '0'), '.') }} ₪@endif.@endif
                كود يكتبه الزبون يحل محل الخصم التلقائي.</p>
        @endif
    </section>
    <section class="panel flush">
        @if(count($coupons))
            <table class="table cards">
                <thead><tr><th style="padding-right:22px">الكود</th><th>الخصم</th><th>الاستخدام</th><th>الحالة</th><th class="end"></th></tr></thead>
                <tbody>
                @foreach($coupons as $c)
                    <tr>
                        <td class="wide" style="padding-right:22px"><b class="ltr coupon-code">{{ $c['code'] }}</b>@if($c['min_total'] > 0)<span class="sku">لطلبات من {{ rtrim(rtrim(number_format($c['min_total'], 2, '.', ''), '0'), '.') }} ₪</span>@endif</td>
                        <td>{{ \App\Support\Coupons::describe($c) }}</td>
                        <td class="num">{{ $c['used'] }} مرة @if($c['left'] !== null)<span class="sku">متبقي {{ $c['left'] }}</span>@endif</td>
                        <td>
                            @if(!$c['active'])<span class="badge draft">موقوف</span>
                            @elseif($c['expired'])<span class="badge bad">منتهي</span>
                            @elseif($c['left'] === 0)<span class="badge bad">نفد</span>
                            @else<span class="badge ok">فعّال</span>@endif
                            @if($c['ends_at'])<span class="sku">حتى {{ \Illuminate\Support\Carbon::parse($c['ends_at'])->format('Y/m/d') }}</span>@endif
                        </td>
                        <td class="end">
                            <div style="display:flex;gap:6px;justify-content:flex-end">
                                <form method="post" action="{{ route('mawkeb.coupons.toggle', $c['id']) }}" style="margin:0">@csrf<button class="btn ghost small" type="submit">{{ $c['active'] ? 'إيقاف' : 'تفعيل' }}</button></form>
                                <form method="post" action="{{ route('mawkeb.coupons.destroy', $c['id']) }}" style="margin:0" onsubmit="return confirm('حذف الكود {{ $c['code'] }}؟')">@csrf @method('DELETE')<button class="icon-btn danger" type="submit" aria-label="حذف {{ $c['code'] }}">@include('mawkeb.partials.icon', ['name' => 'trash'])</button></form>
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @else
            <div class="empty">@include('mawkeb.partials.icon', ['name' => 'tag'])<b>لا توجد كودات خصم بعد</b><p>أنشئ أول كود من الأسفل.</p></div>
        @endif
    </section>

    <form class="panel" id="new" method="post" action="{{ route('mawkeb.coupons.store') }}" novalidate>@csrf
        <h3>كود جديد</h3>
        <div class="row-2">
            <div class="field @error('code') has-err @enderror"><label for="code">الكود</label><input id="code" name="code" dir="ltr" maxlength="30" value="{{ old('code') }}" placeholder="SALE10" style="text-transform:uppercase" required>@error('code')<p class="error">{{ $message }}</p>@else<p class="help">إنجليزي وأرقام. يكتبه الزبون كما هو.</p>@enderror</div>
            <div class="field"><label for="type">نوع الخصم</label><select id="type" name="type">@foreach($types as $k => $l)<option value="{{ $k }}" @selected(old('type', 'percent') === $k)>{{ $l }}</option>@endforeach</select></div>
        </div>
        <div class="row-3">
            <div class="field @error('value') has-err @enderror" data-value><label for="value">قيمة الخصم <span data-unit>٪</span></label><input id="value" name="value" type="number" min="0.01" step="0.01" value="{{ old('value') }}">@error('value')<p class="error">{{ $message }}</p>@enderror</div>
            <div class="field @error('min_total') has-err @enderror"><label for="min_total">أقل قيمة للطلب <span class="muted">(اختياري)</span></label><div class="money"><input id="min_total" name="min_total" type="number" min="0" step="1" value="{{ old('min_total') }}"></div></div>
            <div class="field @error('max_uses') has-err @enderror"><label for="max_uses">عدد مرات الاستخدام <span class="muted">(اختياري)</span></label><input id="max_uses" name="max_uses" type="number" min="1" step="1" value="{{ old('max_uses') }}" placeholder="بلا حد"></div>
        </div>
        <div class="field @error('ends_at') has-err @enderror" style="max-width:320px"><label for="ends_at">ينتهي في <span class="muted">(اختياري)</span></label><input id="ends_at" name="ends_at" type="datetime-local" value="{{ old('ends_at') }}">@error('ends_at')<p class="error">{{ $message }}</p>@enderror</div>
        <button class="btn" type="submit">إنشاء الكود</button>
    </form>
</div>
@endsection
@push('scripts')
<script>
(function () {
    var type = document.getElementById('type'), box = document.querySelector('[data-value]'), unit = box.querySelector('[data-unit]');
    function sync() { box.hidden = type.value === 'shipping'; unit.textContent = type.value === 'fixed' ? '₪' : '٪'; }
    type.addEventListener('change', sync); sync();
})();
</script>
@endpush
