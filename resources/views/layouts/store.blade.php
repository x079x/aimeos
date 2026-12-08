@php
    $site = $siteItem ?? \App\Support\Storefront::site();
    $brand = \App\Support\StoreBrand::from($site);
    $code = $site->getCode();
    $params = ['locale' => 'ar', 'site' => $code];
    $home = route('aimeos_home', $params);
    $logo = $site->getLogo() ? \App\Support\StoreBrand::mediaUrl($site->getLogo()) : '';
    $cartCount = \App\Support\Storefront::basketCount();
    $wa = \App\Support\StoreBrand::whatsappLink($brand['whatsapp'], 'مرحباً، عندي استفسار عن منتجاتكم');
    $title = trim(View::yieldContent('title'));
    $pageTitle = $title !== '' ? $title.' | '.\App\Support\StoreBrand::name($site) : ($brand['seo_title'] ?: \App\Support\StoreBrand::name($site));
    $description = trim(View::yieldContent('description')) ?: ($brand['seo_description'] ?: $brand['tagline']);
@endphp
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title>{{ $pageTitle }}</title>
@if($description)<meta name="description" content="{{ $description }}">@endif
<meta property="og:title" content="{{ $pageTitle }}">
@if($description)<meta property="og:description" content="{{ $description }}">@endif
@hasSection('og_image')<meta property="og:image" content="@yield('og_image')">@elseif($brand['banner'])<meta property="og:image" content="{{ \App\Support\StoreBrand::mediaUrl($brand['banner']) }}">@endif
<meta name="theme-color" content="{{ $brand['primary'] }}">
@if($site->getIcon())<link rel="icon" href="{{ \App\Support\StoreBrand::mediaUrl($site->getIcon()) }}">@elseif($logo)<link rel="icon" href="{{ $logo }}">@endif
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family={{ str_replace(' ', '+', $brand['font']) }}:wght@400;500;700;800&display=swap">
<link rel="stylesheet" href="{{ asset('mawkeb/store.css') }}?v=4">
<style>:root{--brand:{{ $brand['primary'] }};--brand-dark:{{ $brand['primary_dark'] }};--brand-soft:{{ $brand['primary_soft'] }};--on-brand:{{ $brand['on_primary'] }};--font:'{{ $brand['font'] }}'}</style>
@stack('head')
</head>
<body class="@yield('body_class') btn-{{ $brand['buttons'] }} card-{{ $brand['cards'] }} mcols-{{ $brand['mobile_cols'] }}">
<a class="sr" href="#main">تخطَّ إلى المحتوى</a>
@if($brand['announcement'])<div class="announce">{{ $brand['announcement'] }}</div>@endif
<header class="header">
    <div class="wrap">
        <a class="logo" href="{{ $home }}" aria-label="{{ \App\Support\StoreBrand::name($site) }}">
            @if($logo)<img src="{{ $logo }}" alt="{{ \App\Support\StoreBrand::name($site) }}">@else<span class="mark">{{ mb_substr(\App\Support\StoreBrand::name($site), 0, 1) }}</span><span>{{ \App\Support\StoreBrand::name($site) }}</span>@endif
        </a>
        <form class="search" action="{{ $home }}" method="get" role="search">
            @include('mawkeb.partials.icon', ['name' => 'search'])
            <input type="search" name="q" value="{{ request('q') }}" placeholder="ابحث في المتجر" aria-label="ابحث في المتجر">
        </form>
        <a class="cart-btn" href="{{ route('mawkeb.store.checkout', $params) }}" aria-label="السلة، {{ $cartCount }} منتج">
            @include('mawkeb.partials.icon', ['name' => 'bag'])<span>السلة</span><b class="num">{{ $cartCount }}</b>
        </a>
    </div>
</header>

@php($navCats = $brand['show_categories'] ? \App\Support\Storefront::categories() : [])
@if(count($navCats))
    <nav class="catnav" aria-label="الأقسام"><div class="wrap">
        <a href="{{ $home }}" @if(request()->routeIs('aimeos_home')) aria-current="page" @endif>الكل</a>
        @foreach($navCats as $c)<a href="{{ route('mawkeb.store.category', $params + ['id' => $c['id'], 'slug' => $c['slug']]) }}" @if((string) request()->route('id') === $c['id'] && request()->routeIs('mawkeb.store.category')) aria-current="page" @endif>{{ $c['label'] }}</a>@endforeach
    </div></nav>
@endif
@if(session('cart_added'))
    <div class="toast" role="status">تمت إضافة «{{ session('cart_added') }}» إلى السلة <a href="{{ route('mawkeb.store.checkout', $params) }}">إتمام الطلب</a></div>
@endif

<main id="main">@yield('content')</main>

<footer class="footer">
    <div class="wrap">
        <div>
            <h3>{{ \App\Support\StoreBrand::name($site) }}</h3>
            <p>{{ $brand['about'] ?: ($brand['tagline'] ?: 'تسوّق بأمان، وادفع نقداً عند استلام طلبك.') }}</p>
            @if($brand['instagram'] || $brand['facebook'] || $brand['tiktok'])
                <div class="socials">
                    @if($brand['instagram'])<a href="https://instagram.com/{{ $brand['instagram'] }}" target="_blank" rel="noopener" aria-label="إنستغرام">@include('mawkeb.partials.icon', ['name' => 'instagram'])</a>@endif
                    @if($brand['facebook'])<a href="https://facebook.com/{{ $brand['facebook'] }}" target="_blank" rel="noopener" aria-label="فيسبوك">@include('mawkeb.partials.icon', ['name' => 'facebook'])</a>@endif
                    @if($brand['tiktok'])<a href="https://tiktok.com/@{{ $brand['tiktok'] }}" target="_blank" rel="noopener" aria-label="تيك توك">@include('mawkeb.partials.icon', ['name' => 'tiktok'])</a>@endif
                </div>
            @endif
        </div>
        <div>
            <h3>تواصل معنا</h3>
            <ul>
                @if($wa)<li><a href="{{ $wa }}" target="_blank" rel="noopener">واتساب: <span class="num" dir="ltr">{{ $brand['whatsapp'] }}</span></a></li>@endif
                @if($brand['phone'])<li><a href="tel:{{ $brand['phone'] }}">هاتف: <span class="num" dir="ltr">{{ $brand['phone'] }}</span></a></li>@endif
                <li>الدفع نقداً عند الاستلام</li>
                <li>التوصيل عبر شركة موكب</li>
            </ul>
        </div>
        <div>
            <h3>المتجر</h3>
            <ul>
                <li><a href="{{ $home }}">كل المنتجات</a></li>
                <li><a href="{{ route('mawkeb.store.checkout', $params) }}">سلة التسوق</a></li>
                @if($brand['shipping_policy'])<li><a href="{{ $home }}#policies">سياسة التوصيل</a></li>@endif
                @if($brand['return_policy'])<li><a href="{{ $home }}#policies">سياسة الاسترجاع</a></li>@endif
            </ul>
        </div>
    </div>
    <div class="base">© {{ date('Y') }} {{ \App\Support\StoreBrand::name($site) }}. متجر مبني على <a href="{{ url('/') }}">متاجر موكب</a></div>
</footer>

@if($wa)<a class="wa-float" href="{{ $wa }}" target="_blank" rel="noopener" aria-label="راسلنا على واتساب">@include('mawkeb.partials.icon', ['name' => 'whatsapp'])</a>@endif
@stack('scripts')
</body>
</html>
