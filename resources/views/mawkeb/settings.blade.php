@extends('layouts.merchant')
@section('title', 'التوصيل والدفع')
@php
    $rows = old('zones') !== null ? array_values(old('zones')) : $zones;
    $removed = (array) old('remove', []);
    $cod = old('_token') ? (bool) old('cod') : $codOn;
@endphp
@section('settings')
<div class="section-head"><h2>التوصيل والدفع</h2><p>اكتب المناطق أو المحافظات التي توصّل إليها، وسعر التوصيل لكل واحدة. الزبون يختار منطقته ويُضاف السعر إلى طلبه.</p></div>

@if($errors->any())<div class="notice bad" role="alert"><span><b>لم يتم الحفظ.</b>{{ $errors->first('zones') ?: 'راجع الحقول المظللة بالأحمر.' }}</span></div>@endif

<form method="post" action="{{ route('mawkeb.services.update') }}" class="stack" id="zones-form" novalidate>@csrf @method('PATCH')
    <section class="panel">
        <label class="switch"><input type="checkbox" name="cod" value="1" @checked($cod)><span>الدفع عند الاستلام<span class="meta" style="display:block;font-weight:400;color:var(--ink-3);font-size:12.5px">يدفع الزبون نقداً لمندوب موكب عند التسليم. إذا أوقفته يتوقف المتجر عن استقبال الطلبات.</span></span></label>
    </section>

    <section class="panel flush">
        <div class="panel-head pad">
            <div><h3>مناطق التوصيل <span class="muted num" data-zone-count>({{ count($rows) }})</span></h3><p class="sub" style="margin:0">رتّبها كما تريد أن تظهر للزبون. «المنطقة الرئيسية» تحدد شبكة موكب التي توصل الطلب.</p></div>
            <button class="btn ghost small" type="button" data-add-zone>@include('mawkeb.partials.icon', ['name' => 'plus'])إضافة منطقة</button>
        </div>
        <div class="zone-table" data-zones>
            <div class="zt-head" aria-hidden="true"><span>اسم المنطقة كما يراه الزبون</span><span>المنطقة الرئيسية</span><span>سعر التوصيل</span><span>مفعّلة</span><span></span></div>
            @foreach($rows as $i => $z)
                <div class="zt-row {{ in_array($z['code'] ?? '', $removed, true) ? 'is-removed' : '' }}" data-row>
                    <input type="hidden" name="zones[{{ $i }}][code]" value="{{ $z['code'] ?? '' }}">
                    <div class="field @error("zones.$i.name") has-err @enderror">
                        <label class="sr" for="zn-{{ $i }}">اسم المنطقة</label>
                        <input id="zn-{{ $i }}" name="zones[{{ $i }}][name]" maxlength="60" value="{{ $z['name'] }}" placeholder="مثال: نابلس" required>
                        @error("zones.$i.name")<p class="error">{{ $message }}</p>@enderror
                    </div>
                    <div class="field">
                        <label class="sr" for="za-{{ $i }}">المنطقة الرئيسية</label>
                        <select id="za-{{ $i }}" name="zones[{{ $i }}][area]">@foreach($areas as $key => [$label])<option value="{{ $key }}" @selected(($z['area'] ?? '') === $key)>{{ $label }}</option>@endforeach</select>
                    </div>
                    <div class="field @error("zones.$i.fee") has-err @enderror">
                        <label class="sr" for="zf-{{ $i }}">سعر التوصيل</label>
                        <div class="money"><input id="zf-{{ $i }}" name="zones[{{ $i }}][fee]" type="number" inputmode="decimal" min="0" max="9999" step="0.5" value="{{ $z['fee'] }}" required></div>
                        @error("zones.$i.fee")<p class="error">{{ $message }}</p>@enderror
                    </div>
                    <label class="switch compact"><input type="checkbox" name="zones[{{ $i }}][active]" value="1" @checked(!empty($z['active']))><span class="sr">مفعّلة</span></label>
                    <button class="icon-btn danger" type="button" data-remove-zone aria-label="حذف {{ $z['name'] }}">@include('mawkeb.partials.icon', ['name' => 'trash'])</button>
                </div>
            @endforeach
        </div>
        <div class="zt-empty pad" @if(count($rows)) hidden @endif>
            <p class="muted" style="margin:0 0 10px">لا توجد مناطق توصيل. أضف منطقة أو ابدأ بالمناطق الأساسية.</p>
            <button class="btn ghost small" type="button" data-defaults>إضافة الضفة والقدس والداخل</button>
        </div>
        @foreach($removed as $code)<input type="hidden" name="remove[]" value="{{ $code }}">@endforeach
    </section>

    <div class="savebar"><span class="muted">مثال: نابلس 20 ₪، رام الله 20 ₪، القدس 30 ₪، حيفا 70 ₪.</span><button class="btn" type="submit">حفظ التوصيل</button></div>
</form>

<template id="zone-row">
    <div class="zt-row is-new" data-row>
        <input type="hidden" name="zones[__][code]" value="">
        <div class="field"><label class="sr" for="zn-__">اسم المنطقة</label><input id="zn-__" name="zones[__][name]" maxlength="60" placeholder="مثال: نابلس" required></div>
        <div class="field"><label class="sr" for="za-__">المنطقة الرئيسية</label><select id="za-__" name="zones[__][area]">@foreach($areas as $key => [$label])<option value="{{ $key }}">{{ $label }}</option>@endforeach</select></div>
        <div class="field"><label class="sr" for="zf-__">سعر التوصيل</label><div class="money"><input id="zf-__" name="zones[__][fee]" type="number" inputmode="decimal" min="0" max="9999" step="0.5" required></div></div>
        <label class="switch compact"><input type="checkbox" name="zones[__][active]" value="1" checked><span class="sr">مفعّلة</span></label>
        <button class="icon-btn danger" type="button" data-remove-zone aria-label="حذف المنطقة">@include('mawkeb.partials.icon', ['name' => 'trash'])</button>
    </div>
</template>
@endsection

@push('scripts')
<script>
(function () {
    var form = document.getElementById('zones-form'), list = form.querySelector('[data-zones]'), tpl = document.getElementById('zone-row');
    var empty = form.querySelector('.zt-empty'), count = form.querySelector('[data-zone-count]'), next = list.querySelectorAll('[data-row]').length + 100;
    var defaults = @json($defaults);
    function refresh() { var n = list.querySelectorAll('[data-row]:not(.is-removed)').length; count.textContent = '(' + n + ')'; empty.hidden = n > 0; }
    function add(name, area, fee) {
        var html = tpl.innerHTML.replace(/__/g, String(next++)); var wrap = document.createElement('div'); wrap.innerHTML = html.trim();
        var row = wrap.firstElementChild; list.appendChild(row);
        if (name) row.querySelector('[name$="[name]"]').value = name;
        if (area) row.querySelector('select').value = area;
        if (fee !== undefined) row.querySelector('[name$="[fee]"]').value = fee;
        refresh(); if (!name) row.querySelector('input:not([type=hidden])').focus();
    }
    form.querySelector('[data-add-zone]').addEventListener('click', function () { add(); });
    form.querySelector('[data-defaults]').addEventListener('click', function () { defaults.forEach(function (d) { add(d[0], d[1], d[2]); }); });
    list.addEventListener('click', function (e) {
        var b = e.target.closest('[data-remove-zone]'); if (!b) return;
        var row = b.closest('[data-row]'), code = row.querySelector('[name$="[code]"]').value;
        if (code) { var h = document.createElement('input'); h.type = 'hidden'; h.name = 'remove[]'; h.value = code; form.appendChild(h); }
        row.remove(); refresh();
    });
    refresh();
})();
</script>
@endpush
