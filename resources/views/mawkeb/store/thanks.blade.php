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
@php
    $bought = collect($last['products'] ?? [])->pluck('id')->map(fn ($i) => (string) $i)->all();
    $firstProduct = $bought ? \App\Support\Storefront::product($bought[0]) : null;
    $suggest = collect(\App\Support\Storefront::products(null, 'new', 1, 12, $firstProduct['categories'][0]['id'] ?? null)['items'])
        ->reject(fn ($p) => in_array((string) $p['id'], $bought, true) || !$p['in_stock'])->take(4);
    if ($suggest->count() < 4) {
        $suggest = $suggest->merge(collect(\App\Support\Storefront::products(null, 'new', 1, 12)['items'])->reject(fn ($p) => in_array((string) $p['id'], $bought, true) || !$p['in_stock']))->unique('id')->take(4);
    }
@endphp
@if($suggest->count())
    <section class="sec" aria-labelledby="more-title" style="padding-top:8px">
        <div class="wrap">
            <div class="block-head"><h2 id="more-title">قد يعجبك أيضاً</h2></div>
            <div class="grid">@foreach($suggest as $p)@include('mawkeb.store.partials.card')@endforeach</div>
        </div>
    </section>
@endif
@endsection

@if($firstView && !empty($last['id']))
@push('scripts')
<script>window.mkTrack('Purchase', {value: {{ json_encode(round((float) ($last['total'] ?? 0), 2)) }}, ids: @json(collect($last['products'] ?? [])->pluck('id')->values()), num: {{ (int) collect($last['products'] ?? [])->sum('qty') }}, eventId: @json('order-'.$last['id'])});</script>
@endpush
@endif
