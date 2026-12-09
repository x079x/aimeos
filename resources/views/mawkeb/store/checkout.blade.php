@extends('layouts.store')
@php
    $site = $siteItem; $code = $site->getCode();
    $params = ['locale' => 'ar', 'site' => $code];
@endphp
@section('title', 'إتمام الطلب')
@section('body_class', 'checkout-page')

@section('content')
<div class="wrap">
@if(!count($lines))
    <div class="empty" style="padding:80px 20px">
        <b>سلتك فارغة</b>
        <p>تصفّح المنتجات وأضف ما يعجبك، ثم عد لإتمام الطلب.</p>
        <a class="btn dark" href="{{ route('aimeos_home', $params) }}">تصفّح المنتجات</a>
    </div>
@else
    <div class="checkout">
        <div>
            <h1>إتمام الطلب</h1>
            <p class="muted" style="margin:0 0 18px">خطوة واحدة فقط. الدفع نقداً عند الاستلام.</p>
            @if($errors->has('checkout') || $errors->has('cart'))<div class="alert" role="alert">{{ $errors->first('checkout') ?: $errors->first('cart') }}</div>@endif
            @if(!$codEnabled || !count($zones))<div class="alert" role="alert">هذا المتجر لا يستقبل الطلبات حالياً. تواصل مع صاحب المتجر.</div>@endif

            <section class="panel" aria-labelledby="cart-title">
                <h2 id="cart-title"><span class="step">1</span>طلبك</h2>
                <ul class="lines">
                    @foreach($lines as $line)
                        <li class="line">
                            @if($line['image'])<img src="{{ $line['image'] }}" alt="">@else<span class="ph"></span>@endif
                            <div>
                                <b>{{ $line['name'] }}</b>@if(!empty($line['options']))<span class="opts-txt">{{ implode('، ', $line['options']) }}</span>@endif
                                <span class="muted num" style="font-size:14px">{{ \App\Support\Storefront::money($line['unit']) }} ₪ للقطعة</span>
                                <form method="post" action="{{ route('mawkeb.store.cart.update', $params) }}" class="qty" data-autosubmit>@csrf
                                    <input type="hidden" name="pos" value="{{ $line['pos'] }}">
                                    <button type="submit" name="qty" value="{{ $line['qty'] + 1 }}" aria-label="زيادة">+</button>
                                    <input type="text" readonly value="{{ $line['qty'] }}" aria-label="الكمية" tabindex="-1">
                                    <button type="submit" name="qty" value="{{ $line['qty'] - 1 }}" aria-label="{{ $line['qty'] > 1 ? 'إنقاص' : 'حذف' }}">{{ $line['qty'] > 1 ? '−' : '×' }}</button>
                                </form>
                            </div>
                            <b class="num">{{ \App\Support\Storefront::money($line['total']) }} ₪</b>
                        </li>
                    @endforeach
                </ul>
            </section>

            <form id="co" class="panel" method="post" action="{{ route('mawkeb.store.order', $params) }}" data-ajax="order" data-lead="{{ route('mawkeb.store.lead', $params) }}" novalidate>@csrf
                <div data-alert-slot></div>
                <input type="hidden" name="token" value="{{ $token }}">
                <div class="trap" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
                <h2><span class="step">2</span>معلومات التوصيل</h2>
                <div class="row2">
                    <div class="field @error('name') has-err @enderror">
                        <label for="name">الاسم الكامل</label>
                        <input id="name" name="name" autocomplete="name" required maxlength="80" value="{{ old('name') }}">
                        @error('name')<div class="err">{{ $message }}</div>@enderror
                    </div>
                    <div class="field @error('phone') has-err @enderror">
                        <label for="phone">رقم الهاتف</label>
                        <input id="phone" name="phone" type="tel" inputmode="numeric" autocomplete="tel-national" dir="ltr" style="text-align:right" placeholder="05XXXXXXXX" required maxlength="14" data-local-phone aria-describedby="phone-hint" value="{{ old('phone') }}"><div class="hint" id="phone-hint">رقم الجوال المحلي، 10 أرقام يبدأ بـ 05</div>
                        @error('phone')<div class="err">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div class="field @error('region') has-err @enderror">
                    <label for="region">منطقة التوصيل</label>
                    <select id="region" name="region" required>
                        <option value="">اختر منطقتك</option>
                        @foreach($zones as $zoneCode => $zone)
                            <option value="{{ $zoneCode }}" data-fee="{{ $zone['fee'] }}" @selected(old('region') === $zoneCode)>{{ $zone['label'] }} — {{ $zone['fee'] > 0 ? \App\Support\Storefront::money($zone['fee']).' ₪' : 'توصيل مجاني' }}</option>
                        @endforeach
                    </select>
                    <div class="zone-hint" id="zone-hint" aria-live="polite"></div>
                    @error('region')<div class="err">{{ $message }}</div>@enderror
                </div>
                <div class="row2">
                    <div class="field @error('city') has-err @enderror">
                        <label for="city">المدينة / البلدة / القرية</label>
                        <input id="city" name="city" autocomplete="address-level2" required maxlength="60" value="{{ old('city') }}">
                        @error('city')<div class="err">{{ $message }}</div>@enderror
                    </div>
                    <div class="field @error('address') has-err @enderror">
                        <label for="address">العنوان بالتفصيل</label>
                        <input id="address" name="address" autocomplete="street-address" required maxlength="160" placeholder="الحي، الشارع، أقرب معلم" value="{{ old('address') }}">
                        @error('address')<div class="err">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div class="field" style="margin-bottom:0">
                    <label for="notes">ملاحظات للطلب <span class="muted">(اختياري)</span></label>
                    <textarea id="notes" name="notes" maxlength="500" placeholder="مثلاً: الوقت المناسب للتوصيل">{{ old('notes') }}</textarea>
                </div>
            </form>
        </div>

        <aside class="summary">
            <section class="panel" aria-labelledby="sum-title">
                <h2 id="sum-title"><span class="step">3</span>ملخص الطلب</h2>
                @php($autoCoupon = $coupon && str_starts_with($coupon['code'], \App\Support\AutoOffers::PREFIX))
                @php($afterDiscount = $subtotal - ($coupon['discount'] ?? 0))
                @php($freeByOffer = ($offers['free_min'] ?? 0) > 0 && $afterDiscount >= $offers['free_min'])
                <div class="sum-row"><span>المنتجات</span><b class="num" data-subtotal="{{ $subtotal }}" data-discount="{{ $coupon['discount'] ?? 0 }}" data-freeship="{{ !empty($coupon['free_shipping']) || $freeByOffer ? 1 : 0 }}">{{ \App\Support\Storefront::money($subtotal) }} ₪</b></div>
                @if($coupon && $coupon['discount'] > 0)<div class="sum-row discount"><span>@if($autoCoupon)خصم {{ rtrim(rtrim(number_format($offers['percent'], 2), '0'), '.') }}٪ تلقائي@else خصم <span class="ltr">{{ $coupon['code'] }}</span>@endif</span><b class="num">−{{ \App\Support\Storefront::money($coupon['discount']) }} ₪</b></div>@endif
                <div class="sum-row"><span>التوصيل</span><b class="num" id="fee">اختر المنطقة</b></div>
                <div class="sum-row total"><span>المبلغ عند الاستلام</span><span class="num" id="total">{{ \App\Support\Storefront::money($subtotal - ($coupon['discount'] ?? 0)) }} ₪</span></div>
                @if(($offers['free_min'] ?? 0) > 0 && !$freeByOffer && empty($coupon['free_shipping']))
                    <p class="free-hint">@include('mawkeb.partials.icon', ['name' => 'truck'])أضف منتجات بقيمة {{ \App\Support\Storefront::money($offers['free_min'] - $afterDiscount) }} ₪ واحصل على توصيل مجاني.</p>
                @elseif($freeByOffer)
                    <p class="free-hint ok">@include('mawkeb.partials.icon', ['name' => 'check'])طلبك يستحق التوصيل المجاني.</p>
                @endif
                <div class="coupon-box">
                    @if($coupon && !$autoCoupon)
                        <form method="post" action="{{ route('mawkeb.store.coupon.remove', $params) }}" class="coupon-on">@csrf
                            <span>@include('mawkeb.partials.icon', ['name' => 'check'])الكود <b class="ltr">{{ $coupon['code'] }}</b> مفعّل{{ $coupon['free_shipping'] ? ': توصيل مجاني' : '' }}</span>
                            <button type="submit" class="link-btn">إزالة</button>
                        </form>
                    @else
                        <details @if($errors->has('coupon')) open @endif>
                            <summary>عندك كود خصم؟</summary>
                            <form method="post" action="{{ route('mawkeb.store.coupon', $params) }}" class="coupon-form" data-ajax="coupon" novalidate>@csrf
                                <div class="field @error('coupon') has-err @enderror" style="margin:0;flex:1"><label class="sr" for="coupon">كود الخصم</label><input id="coupon" name="coupon" dir="ltr" maxlength="40" autocomplete="off" placeholder="SALE10" value="{{ old('coupon') }}">@error('coupon')<p class="err">{{ $message }}</p>@enderror</div>
                                <button class="btn line" type="submit">تطبيق</button>
                            </form>
                        </details>
                    @endif
                </div>
                <div class="cod-note">@include('mawkeb.partials.icon', ['name' => 'cash'])<span>تدفع المبلغ نقداً لمندوب التوصيل عند استلام طلبك. لا حاجة لبطاقة أو حساب.</span></div>
                <button class="btn block" type="submit" form="co" id="submit" @disabled(!$codEnabled || !count($zones))>تأكيد الطلب</button>
                <p class="muted" style="font-size:13px;text-align:center;margin:10px 0 0">بالضغط على تأكيد الطلب سيتواصل معك المتجر لتأكيد التوصيل.</p>
            </section>
        </aside>
    </div>
@endif
</div>
@endsection

@push('scripts')
<script>window.mkTrack('InitiateCheckout', {value: {{ json_encode(round((float) $subtotal, 2)) }}, num: {{ (int) array_sum(array_column($lines, 'qty')) }}});</script>
<script>
(function () {
    var select = document.getElementById('region'); if (!select) return;
    var subEl = document.querySelector('[data-subtotal]'), sub = (parseFloat(subEl.dataset.subtotal) || 0) - (parseFloat(subEl.dataset.discount) || 0), freeShip = subEl.dataset.freeship === '1';
    var fee = document.getElementById('fee'), total = document.getElementById('total'), hint = document.getElementById('zone-hint');
    var fmt = function (n) { return (Math.round(n * 100) / 100).toLocaleString('en-US', {maximumFractionDigits: 2}) + ' ₪'; };
    function update() {
        var opt = select.options[select.selectedIndex];
        if (!opt || !opt.value) { fee.textContent = 'اختر المنطقة'; total.textContent = fmt(sub); hint.textContent = ''; return; }
        var f = freeShip ? 0 : (parseFloat(opt.dataset.fee) || 0);
        fee.textContent = f > 0 ? fmt(f) : 'مجاناً';
        total.textContent = fmt(sub + f);
        hint.className = 'zone-hint'; hint.textContent = '';
    }
    select.addEventListener('change', update); update();
})();
</script>
@endpush
