@extends('layouts.store')
@php
    $site = \App\Support\Storefront::site();
    $code = $site->getCode();
    $brand = \App\Support\StoreBrand::from($site);
    $q = trim((string) request('q', ''));
    $sort = in_array(request('sort'), ['new', 'price-asc', 'price-desc'], true) ? request('sort') : 'new';
    $page = max(1, (int) request('page', 1));
    $result = \App\Support\Storefront::products($q, $sort, $page, 24);
    $items = $result['items'];
    $pages = (int) ceil($result['total'] / 24);
    $first = collect($items)->firstWhere('image');
    $zones = \App\Support\Storefront::zones();
    $base = route('aimeos_home', ['locale' => 'ar', 'site' => $code]);
@endphp
@section('title', $q !== '' ? 'نتائج البحث عن '.$q : '')

@section('content')
@php($slides = $brand['slides'])
@php($cats = \App\Support\Storefront::categories())
@php($sale = ($q === '' && $page === 1) ? array_slice(\App\Support\Storefront::products(null, 'new', 1, 40, null, true)['items'], 0, 8) : [])
@if($q === '' && $page === 1 && count($slides))
    <section class="slider" aria-roledescription="carousel" aria-label="عروض المتجر">
        <div class="slides" id="slides">
            @foreach($slides as $i => $slide)
                <div class="slide" role="group" aria-roledescription="slide" aria-label="{{ $i + 1 }} من {{ count($slides) }}">
                    <img src="{{ \App\Support\StoreBrand::mediaUrl($slide['image']) }}" alt="{{ $slide['title'] }}" @if($i === 0) fetchpriority="high" @else loading="lazy" @endif>
                    @if($slide['title'] || $slide['subtitle'] || $slide['link'])
                        <div class="cap">
                            @if($slide['title'])<b>{{ $slide['title'] }}</b>@endif
                            @if($slide['subtitle'])<span>{{ $slide['subtitle'] }}</span>@endif
                            @if($slide['link'])<a class="btn" href="{{ $slide['link'] }}">تسوّق الآن</a>@endif
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
        @if(count($slides) > 1)<div class="dots">@foreach($slides as $i => $slide)<button type="button" data-slide="{{ $i }}" aria-label="الشريحة {{ $i + 1 }}" @if($i === 0) aria-current="true" @endif></button>@endforeach</div>@endif
    </section>
@elseif($q === '' && $page === 1)
    <section class="hero {{ $brand['banner'] ? 'has-banner' : '' }}">
        @if($brand['banner'])<div class="bg"><img src="{{ \App\Support\StoreBrand::mediaUrl($brand['banner']) }}" alt="" fetchpriority="high"></div>@endif
        <div class="wrap">
            <div>
                <h1>{{ \App\Support\StoreBrand::name($site) }}</h1>
                <p>{{ $brand['tagline'] ?: 'اطلب أونلاين وادفع نقداً عند الاستلام، والتوصيل لباب بيتك.' }}</p>
                <div class="cta">
                    <a class="btn {{ $brand['banner'] ? '' : 'dark' }}" href="#products">تسوّق الآن</a>
                    @if($brand['whatsapp'])<a class="btn {{ $brand['banner'] ? 'line' : 'line' }}" href="{{ \App\Support\StoreBrand::whatsappLink($brand['whatsapp']) }}" target="_blank" rel="noopener">@include('mawkeb.partials.icon', ['name' => 'whatsapp'])راسلنا</a>@endif
                </div>
            </div>
            @if(!$brand['banner'] && $first)
                <div class="hero-media"><img src="{{ $first['image'] }}" alt="{{ $first['name'] }}" fetchpriority="high"></div>
            @endif
        </div>
    </section>
@endif
@if($q === '' && $page === 1 && $brand['show_trust'])
    <section class="trust" aria-label="مزايا الطلب">
        <div class="wrap">
            <div>@include('mawkeb.partials.icon', ['name' => 'cash'])<span><b>الدفع عند الاستلام</b><span>ادفع نقداً عندما يصلك طلبك</span></span></div>
            <div>@include('mawkeb.partials.icon', ['name' => 'truck'])<span><b>توصيل مع موكب</b><span>{{ $zones ? implode('، ', array_column($zones, 'label')) : 'إلى باب بيتك' }}</span></span></div>
            <div>@include('mawkeb.partials.icon', ['name' => 'chat'])<span><b>نرد على استفساراتك</b><span>{{ $brand['whatsapp'] ? 'عبر واتساب' : 'قبل وبعد الطلب' }}</span></span></div>
        </div>
    </section>
@endif

@if($q === '' && $page === 1 && count($cats) > 1)
    <section class="section" style="padding-bottom:0">
        <div class="wrap">
            <div class="row-head"><h2>تسوّق حسب القسم</h2></div>
            <div class="cat-tiles">@foreach($cats as $c)<a class="cat-tile" href="{{ route('mawkeb.store.category', ['locale' => 'ar', 'site' => $code, 'id' => $c['id'], 'slug' => $c['slug']]) }}">{{ $c['label'] }}</a>@endforeach</div>
        </div>
    </section>
@endif
@if(count($sale))
    <section class="section" style="padding-bottom:0">
        <div class="wrap">
            <div class="row-head"><h2>العروض</h2></div>
            <div class="grid">@foreach(array_slice($sale, 0, 4) as $p)@include('mawkeb.store.partials.card')@endforeach</div>
        </div>
    </section>
@endif
<section class="section" id="products">
    <div class="wrap">
        <div class="section-head">
            <h2>@if($q !== '')نتائج «{{ $q }}» <span class="muted num" style="font-size:16px">({{ $result['total'] }})</span>@else وصل حديثاً @endif</h2>
            @if($result['total'] > 1)
                <nav class="sort" aria-label="الترتيب">
                    @foreach(['new' => 'الأحدث', 'price-asc' => 'الأقل سعراً', 'price-desc' => 'الأعلى سعراً'] as $key => $label)
                        <a href="{{ $base.'?'.http_build_query(array_filter(['q' => $q ?: null, 'sort' => $key === 'new' ? null : $key])) }}#products" @if($sort === $key) aria-current="true" @endif>{{ $label }}</a>
                    @endforeach
                </nav>
            @endif
        </div>
        @if(count($items))
            <div class="grid">
                @foreach($items as $p)@include('mawkeb.store.partials.card')@endforeach
            </div>
            @if($pages > 1)
                <nav class="pager" aria-label="الصفحات">
                    @if($page > 1)<a class="btn line" href="{{ $base.'?'.http_build_query(array_filter(['q' => $q ?: null, 'sort' => $sort === 'new' ? null : $sort, 'page' => $page - 1])) }}">السابق</a>@endif
                    @if($page < $pages)<a class="btn line" href="{{ $base.'?'.http_build_query(array_filter(['q' => $q ?: null, 'sort' => $sort === 'new' ? null : $sort, 'page' => $page + 1])) }}">التالي</a>@endif
                </nav>
            @endif
        @else
            <div class="empty">
                @if($q !== '')<b>لم نجد منتجات بهذا الاسم</b>جرّب كلمة أخرى أو <a href="{{ $base }}" style="text-decoration:underline">اعرض كل المنتجات</a>.
                @else<b>المنتجات في الطريق</b>هذا المتجر يجهّز تشكيلته، عد قريباً.@endif
            </div>
        @endif
    </div>
</section>

@if($q === '' && ($brand['shipping_policy'] || $brand['return_policy']))
    <section class="section" id="policies" style="padding-top:0">
        <div class="wrap" style="max-width:820px">
            <h2 style="font-size:22px;margin:0 0 8px">قبل أن تطلب</h2>
            @if($brand['shipping_policy'])<details class="info"><summary>سياسة التوصيل</summary><p>{{ $brand['shipping_policy'] }}</p></details>@endif
            @if($brand['return_policy'])<details class="info"><summary>سياسة الاستبدال والاسترجاع</summary><p>{{ $brand['return_policy'] }}</p></details>@endif
        </div>
    </section>
@endif
@endsection

@push('scripts')
<script>
(function () {
    var track = document.getElementById('slides'); if (!track) return;
    var dots = document.querySelectorAll('.dots button'), n = track.children.length, i = 0, timer;
    function go(k) { i = (k + n) % n; track.style.transform = 'translateX(' + (i * 100) + '%)'; dots.forEach(function (d, j) { d.setAttribute('aria-current', j === i ? 'true' : 'false'); }); }
    dots.forEach(function (d) { d.addEventListener('click', function () { go(+d.dataset.slide); restart(); }); });
    function restart() { clearInterval(timer); if (n > 1 && !matchMedia('(prefers-reduced-motion: reduce)').matches) timer = setInterval(function () { go(i + 1); }, 5000); }
    var x0 = null; track.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, {passive: true});
    track.addEventListener('touchend', function (e) { if (x0 === null) return; var dx = e.changedTouches[0].clientX - x0; if (Math.abs(dx) > 40) { go(i + (dx > 0 ? -1 : 1)); restart(); } x0 = null; });
    restart();
})();
</script>
@endpush
