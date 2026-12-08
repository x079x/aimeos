@extends('layouts.merchant')
@section('title', 'إضافة منتج')
@section('content')
<a class="back" href="{{ route('mawkeb.products') }}">المنتجات</a>
<div class="page-head"><div><h1>إضافة منتج</h1></div></div>
@if($errors->any())<div class="notice bad" role="alert"><span><b>راجع الحقول المظللة.</b>{{ $errors->first() }}</span></div>@endif
<form enctype="multipart/form-data" method="post" action="{{ route('mawkeb.products.store') }}">@csrf
    @include('mawkeb.product-form')
</form>
@endsection
