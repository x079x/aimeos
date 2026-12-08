@php
    $cdBrand = \App\Support\StoreBrand::from($site);
    $cdParams = ['locale' => 'ar', 'site' => $site->getCode()];
    try { $cdLines = \App\Support\Storefront::lines(\App\Support\Storefront::basket()); } catch (\Throwable $e) { $cdLines = []; }
    $cdCount = array_sum(array_column($cdLines, 'qty'));
    $cdTotal = array_sum(array_column($cdLines, 'total'));
    $cdMoney = fn ($v) => \App\Support\Storefront::money((float) $v);
@endphp
<aside class="drawer drawer-end" id="cart" role="dialog" aria-modal="true" aria-labelledby="cart-title" hidden @if($added) data-autoopen @endif>
    <div class="drawer-head">
        <h2 id="cart-title">السلة <span class="muted num">({{ $cdCount }})</span></h2>
        <button class="icon-btn" type="button" data-close aria-label="إغلاق السلة">@include('mawkeb.partials.icon', ['name' => 'close'])</button>
    </div>
    @if($added)<div class="added" role="status">@include('mawkeb.partials.icon', ['name' => 'check'])تمت إضافة «{{ $added }}»</div>@endif
    @if(count($cdLines))
        <ul class="drawer-body mini-lines">
            @foreach($cdLines as $line)
                <li>
                    @if($line['image'])<img src="{{ $line['image'] }}" alt="" loading="lazy">@else<span class="ph"></span>@endif
                    <div>
                        <b>{{ $line['name'] }}</b>
                        @if(count($line['options']))<small>{{ implode(' · ', $line['options']) }}</small>@endif
                        <form method="post" action="{{ route('mawkeb.store.cart.update', $cdParams) }}" class="stepper" data-ajax="cart">@csrf
                            <input type="hidden" name="pos" value="{{ $line['pos'] }}">
                            <button type="submit" name="qty" value="{{ $line['qty'] + 1 }}" aria-label="زيادة الكمية">@include('mawkeb.partials.icon', ['name' => 'plus'])</button>
                            <span class="num" aria-label="الكمية">{{ $line['qty'] }}</span>
                            <button type="submit" name="qty" value="{{ $line['qty'] - 1 }}" aria-label="{{ $line['qty'] > 1 ? 'إنقاص الكمية' : 'حذف من السلة' }}">@include('mawkeb.partials.icon', ['name' => $line['qty'] > 1 ? 'minus' : 'trash'])</button>
                        </form>
                    </div>
                    <span class="num line-total">{{ $cdMoney($line['total']) }} ₪</span>
                </li>
            @endforeach
        </ul>
        <div class="drawer-foot">
            <div class="mini-total"><span>المجموع</span><b class="num">{{ $cdMoney($cdTotal) }} ₪</b></div>
            <p class="muted small">رسوم التوصيل تُحسب حسب منطقتك. الدفع نقداً عند الاستلام.</p>
            <a class="btn block" href="{{ route('mawkeb.store.checkout', $cdParams) }}">إتمام الطلب</a>
            <button class="btn ghost block" type="button" data-close>متابعة التسوق</button>
        </div>
    @else
        <div class="drawer-body cart-empty">
            @include('mawkeb.partials.icon', ['name' => 'bag'])
            <b>سلتك فارغة</b>
            <p class="muted">أضف ما يعجبك وأكمل طلبك بالدفع عند الاستلام.</p>
            <button class="btn" type="button" data-close>ابدأ التسوق</button>
        </div>
    @endif
</aside>
