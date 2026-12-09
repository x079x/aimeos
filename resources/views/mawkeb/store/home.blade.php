@extends('layouts.store')
@php
    $site = \App\Support\Storefront::site();
    $code = $site->getCode();
    $brand = \App\Support\StoreBrand::from($site);
    $storeName = \App\Support\StoreBrand::name($site);
    $q = trim((string) request('q', ''));
    $sort = in_array(request('sort'), ['new', 'price-asc', 'price-desc'], true) ? request('sort') : 'new';
    $page = max(1, (int) request('page', 1));
    $result = \App\Support\Storefront::products($q, $sort, $page, 24);
    $items = $result['items'];
    $pages = (int) ceil($result['total'] / 24);
    $landing = $q === '' && $page === 1;
    $zones = \App\Support\Storefront::zones();
    $base = route('aimeos_home', ['locale' => 'ar', 'site' => $code]);
    $slides = $brand['slides'];
    $cats = $landing && $brand['show_categories'] ? \App\Support\Storefront::categories() : [];
    $covers = count($cats) ? \App\Support\Storefront::categoryCovers($cats) : [];
    $sale = $landing ? array_slice(\App\Support\Storefront::products(null, 'new', 1, 40, null, true)['items'], 0, 10) : [];
    $catUrl = fn ($c) => route('mawkeb.store.category', ['locale' => 'ar', 'site' => $code, 'id' => $c['id'], 'slug' => $c['slug']]);
    $story = $brand['about'] && count($slides) > 1 ? $slides[1] : null;
@endphp
@section('title', $q !== '' ? 'نتائج البحث عن '.$q : '')

@section('content')
@if($landing && count($slides))
    <section class="hero-slider" aria-roledescription="carousel" aria-label="عروض المتجر" data-slider>
        @foreach($slides as $i => $slide)
            <div class="hs-slide {{ $i === 0 ? 'is-active' : '' }}" role="group" aria-roledescription="slide" aria-label="{{ $i + 1 }} من {{ count($slides) }}" @if($i > 0) aria-hidden="true" @endif>
                <img src="{{ \App\Support\StoreBrand::mediaUrl($slide['image']) }}" alt="" @if($i === 0) fetchpriority="high" @else loading="lazy" @endif decoding="async">
                <div class="hs-cap wrap">
                    @if($i === 0)<h1 class="sr">{{ $storeName }}</h1>@endif
                    @if($slide['title'])<p class="hs-title">{{ $slide['title'] }}</p>@endif
                    @if($slide['subtitle'])<p class="hs-sub">{{ $slide['subtitle'] }}</p>@endif
                    <a class="btn light" href="{{ $slide['link'] ?: '#products' }}" @if($i > 0) tabindex="-1" @endif>تسوّق الآن</a>
                </div>
            </div>
        @endforeach
        @if(count($slides) > 1)
            <div class="hs-nav wrap">
                @foreach($slides as $i => $slide)<button type="button" data-go="{{ $i }}" aria-label="الشريحة {{ $i + 1 }}" @if($i === 0) aria-current="true" @endif><i></i></button>@endforeach
            </div>
        @endif
    </section>
@elseif($landing)
    <section class="hero-plain {{ $brand['banner'] ? 'has-img' : '' }}">
        @if($brand['banner'])<img src="{{ \App\Support\StoreBrand::mediaUrl($brand['banner']) }}" alt="" fetchpriority="high">@endif
        <div class="wrap hs-cap">
            <h1 class="hs-title">{{ $storeName }}</h1>
            <p class="hs-sub">{{ $brand['tagline'] ?: 'اطلب أونلاين وادفع نقداً عند الاستلام، والتوصيل لباب بيتك.' }}</p>
            <a class="btn {{ $brand['banner'] ? 'light' : '' }}" href="#products">تسوّق الآن</a>
        </div>
    </section>
@endif

@if($landing && $brand['show_trust'])
    <section class="usp" aria-label="مزايا الطلب">
        <div class="wrap">
            <div>@include('mawkeb.partials.icon', ['name' => 'cash'])<span><b>الدفع عند الاستلام</b><small>ادفع نقداً عند وصول طلبك</small></span></div>
            <div>@include('mawkeb.partials.icon', ['name' => 'truck'])<span><b>توصيل مع موكب</b><small>{{ $zones ? (count($zones) > 3 ? 'إلى '.count($zones).' مناطق' : implode('، ', array_column($zones, 'label'))) : 'إلى باب بيتك' }}</small></span></div>
            <div>@include('mawkeb.partials.icon', ['name' => $brand['return_policy'] ? 'return' : 'chat'])<span><b>{{ $brand['return_policy'] ? 'استبدال سهل' : 'خدمة قريبة منك' }}</b><small>{{ $brand['return_policy'] ? 'حسب سياسة المتجر' : 'نرد على استفساراتك' }}</small></span></div>
        </div>
    </section>
@endif

@if(count($cats) > 1)
    <section class="sec" aria-labelledby="cats-title">
        <div class="wrap">
            <div class="block-head"><h2 id="cats-title">تسوّق حسب القسم</h2></div>
            <div class="cat-rail">
                @foreach($cats as $c)
                    <a class="cat" href="{{ $catUrl($c) }}">
                        <span class="cat-img">@if($covers[$c['id']] ?? null)<img src="{{ $covers[$c['id']] }}" alt="" loading="lazy" decoding="async">@endif</span>
                        <span class="cat-name">{{ $c['label'] }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
@endif

@if(count($sale))
    <section class="sec" aria-labelledby="sale-title">
        <div class="wrap">
            <div class="block-head">
                <h2 id="sale-title">العروض</h2>
                <div class="rail-arrows" aria-hidden="true"><button type="button" data-rail="sale" data-dir="-1" tabindex="-1">@include('mawkeb.partials.icon', ['name' => 'arrow'])</button><button type="button" data-rail="sale" data-dir="1" tabindex="-1">@include('mawkeb.partials.icon', ['name' => 'back'])</button></div>
            </div>
            <div class="rail" id="rail-sale">@foreach($sale as $p)@include('mawkeb.store.partials.card')@endforeach</div>
        </div>
    </section>
@endif

@if($landing && $story)
    <section class="story">
        <div class="story-img"><img src="{{ \App\Support\StoreBrand::mediaUrl($story['image']) }}" alt="" loading="lazy" decoding="async"></div>
        <div class="story-txt">
            <h2>عن {{ $storeName }}</h2>
            <p>{{ $brand['about'] }}</p>
            <a class="btn line" href="{{ $story['link'] ?: '#products' }}">{{ $story['title'] ?: 'اكتشف المجموعة' }}</a>
        </div>
    </section>
@endif

<section class="sec" id="products" aria-labelledby="all-title">
    <div class="wrap">
        <div class="block-head">
            <h2 id="all-title">@if($q !== '')نتائج «{{ $q }}» <span class="muted num">({{ $result['total'] }})</span>@else وصل حديثاً @endif</h2>
            @if($result['total'] > 1)
                <nav class="sort" aria-label="الترتيب">
                    @foreach(['new' => 'الأحدث', 'price-asc' => 'الأقل سعراً', 'price-desc' => 'الأعلى سعراً'] as $key => $label)
                        <a href="{{ $base.'?'.http_build_query(array_filter(['q' => $q ?: null, 'sort' => $key === 'new' ? null : $key])) }}#products" @if($sort === $key) aria-current="true" @endif>{{ $label }}</a>
                    @endforeach
                </nav>
            @endif
        </div>
        @if(count($items))
            <div class="grid">@foreach($items as $p)@include('mawkeb.store.partials.card')@endforeach</div>
            @include('mawkeb.store.partials.pager', ['url' => fn ($n) => $base.'?'.http_build_query(array_filter(['q' => $q ?: null, 'sort' => $sort === 'new' ? null : $sort, 'page' => $n > 1 ? $n : null])).'#products'])
        @else
            <div class="empty">
                @include('mawkeb.partials.icon', ['name' => 'search'])
                @if($q !== '')<b>لم نجد منتجات بهذا الاسم</b><p>جرّب كلمة أخرى أو تصفّح كل المنتجات.</p><a class="btn line" href="{{ $base }}">كل المنتجات</a>
                @else<b>المنتجات في الطريق</b><p>هذا المتجر يجهّز تشكيلته، عد قريباً.</p>@endif
            </div>
        @endif
    </div>
</section>

@if($q === '' && ($brand['shipping_policy'] || $brand['return_policy'] || $brand['privacy_policy'] || $brand['whatsapp']))
    <section class="sec help" id="policies">
        <div class="wrap help-grid">
            <div>
                <h2>قبل أن تطلب</h2>
                @if($brand['shipping_policy'])<details class="acc"><summary>التوصيل والدفع</summary><p>{{ $brand['shipping_policy'] }}</p></details>@endif
                @if($brand['return_policy'])<details class="acc"><summary>الاستبدال والاسترجاع</summary><p>{{ $brand['return_policy'] }}</p></details>@endif
                @if($brand['privacy_policy'])<details class="acc" id="privacy"><summary>سياسة الخصوصية</summary><p>{{ $brand['privacy_policy'] }}</p></details>@endif
            </div>
            @if($brand['whatsapp'])
                <div class="help-card">
                    @include('mawkeb.partials.icon', ['name' => 'chat'])
                    <b>محتار بالمقاس أو اللون؟</b>
                    <p>راسلنا ونساعدك تختار قبل ما تطلب.</p>
                    <a class="btn wa" href="{{ \App\Support\StoreBrand::whatsappLink($brand['whatsapp']) }}" target="_blank" rel="noopener">@include('mawkeb.partials.icon', ['name' => 'whatsapp'])راسلنا على واتساب</a>
                </div>
            @endif
        </div>
    </section>
@endif
@endsection

@push('scripts')
<script>
(function () {
    var s = document.querySelector('[data-slider]');
    if (s) {
        var slides = s.querySelectorAll('.hs-slide'), dots = s.querySelectorAll('[data-go]'), i = 0, timer, n = slides.length;
        var still = matchMedia('(prefers-reduced-motion: reduce)').matches;
        var go = function (k) {
            i = (k + n) % n;
            slides.forEach(function (el, j) { var on = j === i; el.classList.toggle('is-active', on); el.setAttribute('aria-hidden', on ? 'false' : 'true'); var a = el.querySelector('a'); if (a) a.tabIndex = on ? 0 : -1; });
            dots.forEach(function (d, j) { d.setAttribute('aria-current', j === i ? 'true' : 'false'); });
        };
        var restart = function () { clearInterval(timer); if (n > 1 && !still) timer = setInterval(function () { go(i + 1); }, 6000); };
        dots.forEach(function (d) { d.addEventListener('click', function () { go(+d.dataset.go); restart(); }); });
        var x0 = null;
        s.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, {passive: true});
        s.addEventListener('touchend', function (e) { if (x0 === null) return; var dx = e.changedTouches[0].clientX - x0; if (Math.abs(dx) > 40) { go(i + (dx > 0 ? 1 : -1)); restart(); } x0 = null; });
        restart();
    }
    document.querySelectorAll('[data-rail]').forEach(function (b) {
        b.addEventListener('click', function () {
            var r = document.getElementById('rail-' + b.dataset.rail);
            r.scrollBy({left: -r.clientWidth * 0.8 * (+b.dataset.dir), behavior: 'smooth'});
        });
    });
})();
</script>
@endpush
