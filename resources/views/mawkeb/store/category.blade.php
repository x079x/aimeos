@extends('layouts.store')
@php
    $site = $siteItem; $code = $site->getCode();
    $items = $result['items']; $pages = (int) ceil($result['total'] / 24);
    $base = route('mawkeb.store.category', ['locale' => 'ar', 'site' => $code, 'id' => $category['id'], 'slug' => $category['slug']]);
@endphp
@section('title', $category['label'])
@section('content')
<section class="section">
    <div class="wrap">
        <nav class="crumbs" aria-label="مسار التنقل" style="padding:0 0 10px"><a href="{{ route('aimeos_home', ['locale' => 'ar', 'site' => $code]) }}">الرئيسية</a> / <span>{{ $category['label'] }}</span></nav>
        <div class="section-head">
            <h2>{{ $category['label'] }} <span class="muted num" style="font-size:16px">({{ $result['total'] }})</span></h2>
            @if($result['total'] > 1)
                <nav class="sort" aria-label="الترتيب">
                    @foreach(['new' => 'الأحدث', 'price-asc' => 'الأقل سعراً', 'price-desc' => 'الأعلى سعراً'] as $key => $label)
                        <a href="{{ $base.($key === 'new' ? '' : '?sort='.$key) }}" @if($sort === $key) aria-current="true" @endif>{{ $label }}</a>
                    @endforeach
                </nav>
            @endif
        </div>
        @if(count($items))
            <div class="grid">@foreach($items as $p)@include('mawkeb.store.partials.card')@endforeach</div>
            @if($pages > 1)
                <nav class="pager" aria-label="الصفحات">
                    @if($page > 1)<a class="btn line" href="{{ $base.'?'.http_build_query(array_filter(['sort' => $sort === 'new' ? null : $sort, 'page' => $page - 1])) }}">السابق</a>@endif
                    @if($page < $pages)<a class="btn line" href="{{ $base.'?'.http_build_query(array_filter(['sort' => $sort === 'new' ? null : $sort, 'page' => $page + 1])) }}">التالي</a>@endif
                </nav>
            @endif
        @else
            <div class="empty"><b>لا توجد منتجات في هذا القسم بعد</b></div>
        @endif
    </div>
</section>
@endsection
