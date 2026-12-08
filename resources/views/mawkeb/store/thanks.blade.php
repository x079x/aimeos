@extends('layouts.store')
@php
    $site = $siteItem; $code = $site->getCode();
    $brand = \App\Support\StoreBrand::from($site);
    $wa = \App\Support\StoreBrand::whatsappLink($brand['whatsapp'], 'مرحباً، قمت بالطلب رقم '.$last['id'].' من متجركم.');
@endphp
@section('title', 'تم استلام طلبك')
@section('content')
<div class="thanks">
    <div class="ok">@include('mawkeb.partials.icon', ['name' => 'check'])</div>
    <h1>شكراً {{ $last['name'] }}، وصلنا طلبك</h1>
    <p class="muted">رقم طلبك <b class="num" style="color:var(--ink)">{{ $last['id'] }}</b>. احتفظ به للمتابعة.</p>
    <div class="receipt">
        <div class="sum-row total" style="border:0;margin:0;padding:0"><span>المبلغ عند الاستلام</span><span class="num">{{ \App\Support\Storefront::money($last['total']) }} ₪</span></div>
        <ol class="steps">
            <li><i>1</i><span>سيتواصل معك المتجر هاتفياً لتأكيد الطلب.</span></li>
            <li><i>2</i><span>تسلّم شركة موكب الطلب وتوصله إلى عنوانك.</span></li>
            <li><i>3</i><span>تدفع المبلغ نقداً عند الاستلام.</span></li>
        </ol>
    </div>
    <div style="display:grid;gap:10px">
        @if($wa)<a class="btn wa" href="{{ $wa }}" target="_blank" rel="noopener">@include('mawkeb.partials.icon', ['name' => 'whatsapp'])تواصل مع المتجر على واتساب</a>@endif
        <a class="btn line" href="{{ route('aimeos_home', ['locale' => 'ar', 'site' => $code]) }}">متابعة التسوق</a>
    </div>
</div>
@endsection
