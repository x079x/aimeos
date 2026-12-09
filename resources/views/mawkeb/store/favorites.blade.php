@extends('layouts.store')
@php($params = ['locale' => 'ar', 'site' => $siteItem->getCode()])
@section('title', 'المفضلة')
@section('content')
<section class="section">
    <div class="wrap" data-fav-page data-src="{{ route('mawkeb.store.cards', $params) }}">
        <div class="row-head"><h1 class="page-title">المفضلة</h1></div>
        <p class="muted">المنتجات التي أعجبتك محفوظة على هذا الجهاز فقط.</p>
        <div data-cards><div class="grid skeleton" aria-hidden="true"></div></div>
        <div class="empty-note" data-fav-empty hidden>
            @include('mawkeb.partials.icon', ['name' => 'heart'])
            <b>لا توجد منتجات في المفضلة بعد</b>
            <p>اضغط على القلب في أي منتج ليظهر هنا.</p>
            <a class="btn" href="{{ route('aimeos_home', $params) }}">تصفّح المنتجات</a>
        </div>
    </div>
</section>
@endsection
