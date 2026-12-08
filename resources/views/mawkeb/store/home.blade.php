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
@if($q === '' && $page === 1)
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
    <section class="trust" aria-label="مزايا الطلب">
        <div class="wrap">
            <div>@include('mawkeb.partials.icon', ['name' => 'cash'])<span><b>الدفع عند الاستلام</b><span>ادفع نقداً عندما يصلك طلبك</span></span></div>
            <div>@include('mawkeb.partials.icon', ['name' => 'truck'])<span><b>توصيل مع موكب</b><span>{{ $zones ? implode('، ', array_column($zones, 'label')) : 'إلى باب بيتك' }}</span></span></div>
            <div>@include('mawkeb.partials.icon', ['name' => 'chat'])<span><b>نرد على استفساراتك</b><span>{{ $brand['whatsapp'] ? 'عبر واتساب' : 'قبل وبعد الطلب' }}</span></span></div>
        </div>
    </section>
@endif

<section class="section" id="products">
    <div class="wrap">
        <div class="section-head">
            <h2>@if($q !== '')نتائج «{{ $q }}» <span class="muted num" style="font-size:16px">({{ $result['total'] }})</span>@else كل المنتجات @endif</h2>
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
