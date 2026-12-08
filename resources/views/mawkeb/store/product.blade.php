@extends('layouts.store')
@php
    $site = $siteItem; $code = $site->getCode();
    $brand = \App\Support\StoreBrand::from($site);
    $zones = \App\Support\Storefront::zones();
    $images = $product['images'] ?: array_filter([$product['image']]);
    $params = ['locale' => 'ar', 'site' => $code];
    $stockClass = !$product['in_stock'] ? 'out' : ($product['stock'] !== null && $product['stock'] <= 5 ? 'low' : '');
@endphp
@section('title', $product['name'])
@section('description', \Illuminate\Support\Str::limit($product['description'], 155))
@if($images)@section('og_image', $images[0])@endif
@section('body_class', 'has-buybar')

@section('content')
<div class="wrap">
    <nav class="crumbs" aria-label="مسار التنقل"><a href="{{ route('aimeos_home', $params) }}">{{ \App\Support\StoreBrand::name($site) }}</a> / <span>{{ $product['name'] }}</span></nav>
    @error('cart')<div class="alert" role="alert" style="margin-top:14px">{{ $message }}</div>@enderror
    <div class="pdp">
        <div class="gallery">
            <div class="main">
                @if($images)<img id="pdp-main" src="{{ $images[0] }}" alt="{{ $product['name'] }}" fetchpriority="high">@else<span class="card"><span class="img"><span class="ph">@include('mawkeb.partials.icon', ['name' => 'image'])</span></span></span>@endif
            </div>
            @if(count($images) > 1)
                <div class="thumbs" role="list">
                    @foreach($images as $i => $img)
                        <button type="button" role="listitem" data-src="{{ $img }}" @if($i === 0) aria-current="true" @endif aria-label="صورة {{ $i + 1 }}"><img src="{{ $img }}" alt="" loading="lazy"></button>
                    @endforeach
                </div>
            @endif
        </div>

        <div>
            <h1>{{ $product['name'] }}</h1>
            <div class="price num">
                @if($product['price'] !== null)<b>{{ \App\Support\Storefront::money($product['price']) }} ₪</b>@endif
                @if($product['original'])<s>{{ \App\Support\Storefront::money($product['original']) }} ₪</s><span class="save">وفّر {{ \App\Support\Storefront::money($product['original'] - $product['price']) }} ₪</span>@endif
            </div>
            <p class="stock {{ $stockClass }}">
                @if(!$product['in_stock'])نفدت الكمية حالياً
                @elseif($stockClass === 'low')بقي {{ $product['stock'] }} قطع فقط
                @else متوفر وجاهز للتوصيل @endif
            </p>

            <form id="buy-form" method="post" action="{{ route('mawkeb.store.cart.add', $params) }}">@csrf
                <input type="hidden" name="product" value="{{ $product['id'] }}">
                <div class="buy">
                    <div class="qty" data-qty>
                        <button type="button" data-step="1" aria-label="زيادة الكمية">+</button>
                        <input type="number" name="qty" value="1" min="1" max="{{ min(50, $product['stock'] ?? 50) ?: 1 }}" inputmode="numeric" aria-label="الكمية">
                        <button type="button" data-step="-1" aria-label="إنقاص الكمية">−</button>
                    </div>
                    <button class="btn" type="submit" name="buy" value="1" @disabled(!$product['in_stock'])>اطلب الآن</button>
                    <button class="btn line" type="submit" @disabled(!$product['in_stock'])>@include('mawkeb.partials.icon', ['name' => 'bag'])أضف إلى السلة</button>
                </div>
            </form>

            <ul class="perks">
                <li>@include('mawkeb.partials.icon', ['name' => 'cash'])<span><b>الدفع عند الاستلام</b><span>لا تدفع شيئاً قبل أن يصلك الطلب.</span></span></li>
                <li>@include('mawkeb.partials.icon', ['name' => 'truck'])<span><b>التوصيل مع موكب</b>
                    <span>@forelse($zones as $z){{ $z['label'] }}: {{ $z['fee'] > 0 ? \App\Support\Storefront::money($z['fee']).' ₪' : 'مجاناً' }}@if(!$loop->last)، @endif @empty التوصيل غير مفعّل حالياً @endforelse</span></span></li>
                @if($brand['whatsapp'])<li>@include('mawkeb.partials.icon', ['name' => 'chat'])<span><b>عندك سؤال عن المنتج؟</b><a href="{{ \App\Support\StoreBrand::whatsappLink($brand['whatsapp'], 'مرحباً، أريد الاستفسار عن: '.$product['name']) }}" target="_blank" rel="noopener" style="color:var(--brand-dark);font-weight:700">اسألنا على واتساب</a></span></li>@endif
            </ul>

            @if($product['description'])
                <div class="desc"><h2>تفاصيل المنتج</h2>{{ $product['description'] }}</div>
            @endif
            @if($brand['shipping_policy'])<details class="info"><summary>التوصيل</summary><p>{{ $brand['shipping_policy'] }}</p></details>@endif
            @if($brand['return_policy'])<details class="info"><summary>الاستبدال والاسترجاع</summary><p>{{ $brand['return_policy'] }}</p></details>@endif
        </div>
    </div>
</div>

@if(count($related))
    <section class="section" style="border-top:1px solid var(--line)">
        <div class="wrap">
            <div class="section-head"><h2>قد يعجبك أيضاً</h2></div>
            <div class="grid">@foreach(array_slice($related, 0, 4) as $p)@include('mawkeb.store.partials.card')@endforeach</div>
        </div>
    </section>
@endif

<div class="buybar">
    <button class="btn" type="submit" form="buy-form" name="buy" value="1" @disabled(!$product['in_stock'])>{{ $product['in_stock'] ? 'اطلب الآن' : 'غير متوفر' }}@if($product['in_stock'] && $product['price'] !== null) ({{ \App\Support\Storefront::money($product['price']) }} ₪)@endif</button>
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.thumbs button').forEach(function (b) {
    b.addEventListener('click', function () {
        document.getElementById('pdp-main').src = b.dataset.src;
        document.querySelectorAll('.thumbs button').forEach(function (x) { x.removeAttribute('aria-current'); });
        b.setAttribute('aria-current', 'true');
    });
});
document.querySelectorAll('[data-qty]').forEach(function (box) {
    var input = box.querySelector('input');
    box.querySelectorAll('[data-step]').forEach(function (b) {
        b.addEventListener('click', function () {
            var v = (parseInt(input.value, 10) || 1) + parseInt(b.dataset.step, 10);
            input.value = Math.max(1, Math.min(parseInt(input.max, 10) || 50, v));
        });
    });
});
</script>
@endpush
