@extends('layouts.store')
@php
    $site = $siteItem; $code = $site->getCode();
    $items = $result['items']; $pages = (int) ceil($result['total'] / 24);
    $base = route('mawkeb.store.category', ['locale' => 'ar', 'site' => $code, 'id' => $category['id'], 'slug' => $category['slug']]);
    $siblings = \App\Support\Storefront::categories();
    $fq = array_filter(['min' => $filters['min'], 'max' => $filters['max'], 'size' => $filters['size'] ?: null, 'color' => $filters['color'] ?: null, 'instock' => $filters['instock'] ? 1 : null], fn ($v) => $v !== null);
    $link = fn (array $extra) => $base.(($qs = http_build_query(array_filter($extra + $fq, fn ($v) => $v !== null))) ? '?'.$qs : '');
@endphp
@section('title', $category['label'])
@section('content')
<section class="page-head">
    <div class="wrap">
        <nav class="crumbs" aria-label="مسار التنقل"><a href="{{ route('aimeos_home', ['locale' => 'ar', 'site' => $code]) }}">الرئيسية</a><span aria-hidden="true">/</span><span>{{ $category['label'] }}</span></nav>
        <h1>{{ $category['label'] }}</h1>
        <p class="muted num">{{ $result['total'] }} {{ $result['total'] === 1 ? 'منتج' : ($result['total'] === 2 ? 'منتجان' : 'منتجات') }}</p>
        @if(count($siblings) > 1)
            <nav class="chips" aria-label="الأقسام">
                @foreach($siblings as $c)<a href="{{ route('mawkeb.store.category', ['locale' => 'ar', 'site' => $code, 'id' => $c['id'], 'slug' => $c['slug']]) }}" @if($c['id'] === $category['id']) aria-current="page" @endif>{{ $c['label'] }}</a>@endforeach
            </nav>
        @endif
    </div>
</section>
<section class="sec" style="padding-top:0">
    <div class="wrap">
        <div class="toolbar">
            @include('mawkeb.store.partials.filters', ['action' => $base, 'keep' => ['sort' => $sort === 'new' ? null : $sort]])
            @if($result['total'] > 1)
                <nav class="sort" aria-label="الترتيب">
                    @foreach(['new' => 'الأحدث', 'price-asc' => 'الأقل سعراً', 'price-desc' => 'الأعلى سعراً'] as $key => $label)
                        <a href="{{ $link(['sort' => $key === 'new' ? null : $key]) }}" @if($sort === $key) aria-current="true" @endif>{{ $label }}</a>
                    @endforeach
                </nav>
            @endif
        </div>
        @if(count($items))
            <div class="grid">@foreach($items as $p)@include('mawkeb.store.partials.card')@endforeach</div>
            @include('mawkeb.store.partials.pager', ['url' => fn ($n) => $link(['sort' => $sort === 'new' ? null : $sort, 'page' => $n > 1 ? $n : null])])
        @else
            <div class="empty">@include('mawkeb.partials.icon', ['name' => 'box'])<b>{{ $fq ? 'لا توجد منتجات مطابقة للتصفية' : 'لا توجد منتجات في هذا القسم بعد' }}</b><a class="btn line" href="{{ route('aimeos_home', ['locale' => 'ar', 'site' => $code]) }}">تصفّح كل المنتجات</a></div>
        @endif
    </div>
</section>
@endsection
