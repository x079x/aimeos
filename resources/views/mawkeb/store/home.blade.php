@extends('layouts.store')
@php
    $site = \App\Support\Storefront::site();
    $code = $site->getCode();
    $brand = \App\Support\StoreBrand::from($site);
    $storeName = \App\Support\StoreBrand::name($site);
    $q = trim((string) request('q', ''));
    $sort = in_array(request('sort'), ['new', 'price-asc', 'price-desc'], true) ? request('sort') : 'new';
    $page = max(1, (int) request('page', 1));
    $filters = \App\Support\Storefront::filters(request()->query());
    $result = \App\Support\Storefront::products($q, $sort, $page, 24, null, false, $q !== '' ? $filters : []);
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
@php($sections = \App\Support\StoreBrand::homeSections($brand))
@foreach($sections as $sectionKey)
    @include('mawkeb.store.home.'.$sectionKey)
@endforeach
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
