@extends('layouts.merchant')
@section('title', $order ? 'تعديل الطلب #'.$order->getId() : 'طلب يدوي')
@section('content')
@php
    $c = fn ($k) => old($k, $customer[$k] ?? '');
    $catalogJs = array_values($catalog);
    $oldLines = old('lines', $order ? [] : [['product' => '', 'qty' => 1]]);
@endphp
<div class="page-head">
    <div>
        <a class="back" href="{{ $order ? route('mawkeb.orders.show', $order->getId()) : route('mawkeb.orders') }}">@include('mawkeb.partials.icon', ['name' => 'back']){{ $order ? 'الطلب #'.$order->getId() : 'الطلبات' }}</a>
        <h1>{{ $order ? 'تعديل الطلب #'.$order->getId() : 'طلب يدوي' }}</h1>
        <p>{{ $order ? 'غيّر الكميات أو أضف منتجات أو صحّح بيانات الزبون. يُحدَّث المخزون والمبلغ تلقائياً.' : 'سجّل طلباً وصلك على الواتساب أو بالهاتف. يُخصم من المخزون ويظهر مع باقي الطلبات.' }}</p>
    </div>
</div>
@if($errors->any())<div class="notice bad" role="alert"><span>{{ $errors->first('lines') ?: $errors->first('edit') ?: 'راجع الحقول المعلّمة بالأحمر.' }}</span></div>@endif

<form method="post" action="{{ $order ? route('mawkeb.orders.update', $order->getId()) : route('mawkeb.orders.store') }}" id="order-form" novalidate>
    @csrf
    @if($order) @method('PATCH') @endif
    <div class="grid-2">
        <div class="stack">
            <section class="panel">
                <h2>المنتجات</h2>
                @if($order)
                    <table class="table" style="margin-top:8px">
                        <thead><tr><th>المنتج</th><th>السعر</th><th style="width:110px">الكمية</th></tr></thead>
                        <tbody>
                        @foreach($lines as $l)
                            <tr data-existing data-price="{{ $l['price'] }}">
                                <td><b>{{ $l['name'] }}</b>@if($l['options'])<div class="muted small">{{ implode(' · ', $l['options']) }}</div>@endif</td>
                                <td class="num">{{ number_format($l['price'], 2) }} ₪</td>
                                <td><input class="num" type="number" name="keep[{{ $l['pos'] }}]" min="0" max="500" value="{{ old('keep.'.$l['pos'], $l['qty']) }}" aria-label="كمية {{ $l['name'] }}" data-qty></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                    <p class="muted small">اكتب 0 لحذف منتج من الطلب. لتغيير المقاس أو اللون احذف السطر وأضف المنتج من جديد.</p>
                    @if(!empty($hasCoupon))<div class="notice warn"><span>في هذا الطلب كود خصم: يبقى مبلغ الخصم كما هو بعد التعديل.</span></div>@endif
                    <h3 style="margin:18px 0 8px;font-size:15px">إضافة منتجات</h3>
                @endif
                <div data-lines>
                    @foreach($oldLines as $i => $line)
                        @include('mawkeb.partials.order-line', ['i' => $i, 'line' => $line])
                    @endforeach
                </div>
                <template id="line-tpl">@include('mawkeb.partials.order-line', ['i' => '__i__', 'line' => ['product' => '', 'qty' => 1]])</template>
                <button class="btn ghost small" type="button" data-add-line>@include('mawkeb.partials.icon', ['name' => 'plus'])إضافة منتج</button>
                @if(!count($catalog))<div class="notice warn" style="margin-top:12px"><span>لا توجد منتجات منشورة في متجرك بعد.</span></div>@endif
            </section>
        </div>
        <div class="stack">
            <section class="panel">
                <h2>الزبون والتوصيل</h2>
                @unless($order)
                    <div class="field @error('channel') has-err @enderror"><label for="channel">مصدر الطلب</label>
                        <select id="channel" name="channel">@foreach($channels as $k => $l)<option value="{{ $k }}" @selected(old('channel', 'whatsapp') === $k)>{{ $l }}</option>@endforeach</select>
                        @error('channel')<div class="err">{{ $message }}</div>@enderror</div>
                @endunless
                <div class="field @error('name') has-err @enderror"><label for="name">اسم الزبون</label><input id="name" name="name" maxlength="80" value="{{ $c('name') }}" autocomplete="off">@error('name')<div class="err">{{ $message }}</div>@enderror</div>
                <div class="field @error('phone') has-err @enderror"><label for="phone">رقم الجوال</label><input id="phone" name="phone" type="tel" inputmode="numeric" dir="ltr" style="text-align:right" maxlength="14" placeholder="05XXXXXXXX" value="{{ $c('phone') }}">@error('phone')<div class="err">{{ $message }}</div>@enderror</div>
                <div class="field @error('zone') has-err @enderror"><label for="zone">منطقة التوصيل</label>
                    <select id="zone" name="zone" data-zone><option value="">اختر المنطقة</option>
                        @foreach($zones as $code => $z)<option value="{{ $code }}" data-fee="{{ $z['fee'] }}" @selected($c('zone') === $code)>{{ $z['label'] }} — {{ rtrim(rtrim(number_format($z['fee'], 2), '0'), '.') }} ₪</option>@endforeach
                    </select>@error('zone')<div class="err">{{ $message }}</div>@enderror</div>
                <div class="field @error('city') has-err @enderror"><label for="city">المدينة أو البلدة</label><input id="city" name="city" maxlength="60" value="{{ $c('city') }}">@error('city')<div class="err">{{ $message }}</div>@enderror</div>
                <div class="field @error('address') has-err @enderror"><label for="address">العنوان</label><input id="address" name="address" maxlength="160" value="{{ $c('address') }}">@error('address')<div class="err">{{ $message }}</div>@enderror</div>
                <div class="field"><label for="notes">ملاحظة على الطلب</label><textarea id="notes" name="notes" rows="2" maxlength="500">{{ $c('notes') }}</textarea></div>
            </section>
            <section class="panel">
                <h2>المجموع التقريبي</h2>
                <dl class="kv" style="margin-top:10px"><dt>المنتجات</dt><dd class="num" data-sum-items>0</dd><dt>التوصيل</dt><dd class="num" data-sum-fee>0</dd><dt><b>المجموع</b></dt><dd class="num"><b data-sum-total>0</b></dd></dl>
                <p class="muted small">السعر النهائي يُحسب من أسعار المتجر وعروض الكمية عند الحفظ.</p>
                @if($order)
                    <label class="checkline"><input type="checkbox" name="restock" value="1" checked> أرجع الكميات المحذوفة إلى المخزون</label>
                @endif
                <button class="btn block" type="submit">{{ $order ? 'حفظ التعديلات' : 'تسجيل الطلب' }}</button>
            </section>
        </div>
    </div>
</form>
@endsection
@push('scripts')
<script>
(function () {
    var catalog = @json($catalogJs), byId = {};
    catalog.forEach(function (p) { byId[p.id] = p; });
    var form = document.getElementById('order-form'), wrap = form.querySelector('[data-lines]'), tpl = document.getElementById('line-tpl').innerHTML, n = wrap.children.length + 100;
    function fillOptions(row) {
        var p = byId[row.querySelector('[data-product]').value];
        ['size', 'color'].forEach(function (t) {
            var box = row.querySelector('[data-opt="' + t + '"]'), sel = box.querySelector('select'), keep = sel.dataset.value || sel.value;
            var list = p ? (t === 'size' ? p.sizes : p.colors) : [];
            box.hidden = !list.length; sel.innerHTML = '<option value="">' + (t === 'size' ? 'المقاس' : 'اللون') + '</option>';
            list.forEach(function (o) { var op = document.createElement('option'); op.value = o.id; op.textContent = o.label; if (String(o.id) === String(keep)) op.selected = true; sel.appendChild(op); });
            sel.dataset.value = '';
        });
        info(row);
        sum();
    }
    function info(row) {
        var p = byId[row.querySelector('[data-product]').value], el = row.querySelector('[data-info]');
        if (!p) { el.textContent = ''; return; }
        var text = p.price.toFixed(2) + ' ₪' + (p.in_stock ? '' : ' · نفد من المخزون');
        if (p.variants && Object.keys(p.variants).length) {
            var label = function (t) { var s = row.querySelector('[data-opt="' + t + '"] select'); return s && s.value ? s.selectedOptions[0].textContent.trim().toLowerCase() : ''; };
            var needS = p.sizes.length, needC = p.colors.length, sz = label('size'), cl = label('color');
            if ((!needS || sz) && (!needC || cl)) { var left = p.variants[sz + '|' + cl] || 0; text += left > 0 ? ' · متوفر ' + left : ' · هذا المقاس/اللون نفد'; }
        }
        el.textContent = text;
        el.classList.toggle('is-bad', /نفد/.test(text));
    }
    function sum() {
        var items = 0;
        form.querySelectorAll('[data-existing]').forEach(function (r) { items += parseFloat(r.dataset.price) * (parseInt(r.querySelector('[data-qty]').value, 10) || 0); });
        wrap.querySelectorAll('.order-line').forEach(function (r) {
            var p = byId[r.querySelector('[data-product]').value]; if (p) items += p.price * (parseInt(r.querySelector('[data-line-qty]').value, 10) || 0);
        });
        var z = form.querySelector('[data-zone]'), fee = z.selectedOptions[0] && z.selectedOptions[0].dataset.fee ? parseFloat(z.selectedOptions[0].dataset.fee) : 0;
        form.querySelector('[data-sum-items]').textContent = items.toFixed(2) + ' ₪';
        form.querySelector('[data-sum-fee]').textContent = fee.toFixed(2) + ' ₪';
        form.querySelector('[data-sum-total]').textContent = (items + fee).toFixed(2) + ' ₪';
    }
    wrap.querySelectorAll('.order-line').forEach(fillOptions);
    form.addEventListener('change', function (e) { var row = e.target.closest('.order-line'); if (row && e.target.matches('[data-product]')) fillOptions(row); else { if (row) info(row); sum(); } });
    form.addEventListener('input', sum);
    form.querySelector('[data-add-line]').addEventListener('click', function () {
        var div = document.createElement('div'); div.innerHTML = tpl.replace(/__i__/g, String(n++)); var row = div.firstElementChild; wrap.appendChild(row); fillOptions(row); row.querySelector('select').focus();
    });
    wrap.addEventListener('click', function (e) { var b = e.target.closest('[data-remove-line]'); if (b) { b.closest('.order-line').remove(); sum(); } });
    sum();
})();
</script>
@endpush
