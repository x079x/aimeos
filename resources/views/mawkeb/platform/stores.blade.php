@extends('layouts.merchant')
@section('title', 'المتاجر')
@section('content')
@include('mawkeb.platform.nav', ['title' => 'المتاجر'])
<section class="panel">
    <nav class="tabs" aria-label="تصفية">
        <a href="{{ route('mawkeb.platform.stores', array_filter(['q' => $q ?: null])) }}" @if(!$filter) aria-current="true" @endif>الكل</a>
        <a href="{{ route('mawkeb.platform.stores', array_filter(['q' => $q ?: null, 'filter' => 'unverified'])) }}" @if($filter === 'unverified') aria-current="true" @endif>غير مؤكد</a>
        <a href="{{ route('mawkeb.platform.stores', array_filter(['q' => $q ?: null, 'filter' => 'suspended'])) }}" @if($filter === 'suspended') aria-current="true" @endif>موقوف</a>
    </nav>
    <form class="toolbar" method="get">
        @if($filter)<input type="hidden" name="filter" value="{{ $filter }}">@endif
        <div class="search">@include('mawkeb.partials.icon', ['name' => 'search'])<input type="search" name="q" value="{{ $q }}" maxlength="100" placeholder="اسم المتجر أو الرابط أو اسم التاجر أو بريده أو هاتفه" aria-label="بحث"></div>
        <button class="btn dark" type="submit">بحث</button>
    </form>
    @include('mawkeb.platform.store-table', ['stores' => $stores])
    @if($stores->hasPages())
        <div class="pager"><span class="num">{{ $stores->firstItem() }}–{{ $stores->lastItem() }} من {{ $stores->total() }}</span>
            <span style="display:flex;gap:8px">@if($stores->previousPageUrl())<a class="btn small ghost" href="{{ $stores->previousPageUrl() }}">السابق</a>@endif @if($stores->nextPageUrl())<a class="btn small ghost" href="{{ $stores->nextPageUrl() }}">التالي</a>@endif</span></div>
    @endif
</section>
@endsection
