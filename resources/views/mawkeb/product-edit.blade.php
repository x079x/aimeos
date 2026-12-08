@extends('layouts.merchant')
@section('title', 'تعديل المنتج')
@section('content')
<a class="back" href="{{ route('mawkeb.products') }}">المنتجات</a>
<div class="page-head">
    <div><h1>{{ $product->label }}</h1><p class="ltr muted">{{ $product->code }}</p></div>
    @if((int) $product->status === 1)<span class="badge ok">منشور</span>@else<span class="badge draft">مسودة</span>@endif
</div>
@if($errors->any())<div class="notice bad" role="alert"><span><b>لم يتم الحفظ.</b>{{ $errors->first() }}</span></div>@endif
<form data-ro="products.manage" enctype="multipart/form-data" method="post" action="{{ route('mawkeb.products.update', ['id' => $product->id]) }}">@csrf @method('PATCH')
    @include('mawkeb.product-form')
</form>
<form data-needs="products.manage" id="duplicate-form" method="post" action="{{ route('mawkeb.products.duplicate', ['id' => $product->id]) }}">@csrf</form>
<form data-needs="products.manage" id="delete-form" method="post" action="{{ route('mawkeb.products.bulk') }}" onsubmit="return confirm('حذف هذا المنتج نهائياً؟')">@csrf<input type="hidden" name="action" value="delete"><input type="hidden" name="ids[]" value="{{ $product->id }}"></form>
@endsection
