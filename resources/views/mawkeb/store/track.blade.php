@extends('layouts.store')
@php
    $params = ['locale' => 'ar', 'site' => $siteItem->getCode()];
    $steps = [['جديد', -1], ['قيد التجهيز', 2], ['مع شركة التوصيل', 3], ['تم التسليم', 4]];
@endphp
@section('title', 'تتبّع طلبك')
@section('content')
<section class="section">
    <div class="wrap narrow">
        <h1 class="page-title">تتبّع طلبك</h1>
        <p class="muted">اكتب رقم الطلب (موجود في رسالة التأكيد) ورقم الجوال الذي طلبت به.</p>
        <form method="post" action="{{ route('mawkeb.store.track', $params) }}" class="track-form" novalidate>@csrf
            <div class="field @error('order') has-err @enderror"><label for="tr-order">رقم الطلب</label><input id="tr-order" name="order" inputmode="numeric" maxlength="12" value="{{ old('order', $result['order']->id ?? '') }}" required>@error('order')<div class="err">{{ $message }}</div>@enderror</div>
            <div class="field @error('phone') has-err @enderror"><label for="tr-phone">رقم الجوال</label><input id="tr-phone" name="phone" type="tel" inputmode="numeric" maxlength="14" placeholder="05XXXXXXXX" data-local-phone dir="ltr" style="text-align:right" value="{{ old('phone') }}" required>@error('phone')<div class="err">{{ $message }}</div>@enderror</div>
            <button class="btn" type="submit">عرض حالة الطلب</button>
        </form>
        @if($result)
            @php
                $o = $result['order']; $d = (int) $o->statusdelivery; $p = (int) $o->statuspayment;
                $canceled = \App\Support\OrderStatus::isCanceled($p);
                $at = $d === -1 ? 0 : ($d <= 2 ? 1 : ($d === 3 ? 2 : ($d === 4 ? 3 : null)));
            @endphp
            <article class="track-card">
                <header><b>الطلب #{{ $o->id }}</b><span class="muted num">{{ \Illuminate\Support\Carbon::parse($o->ctime)->format('Y/m/d') }}</span></header>
                @if($canceled)
                    <p class="alert">هذا الطلب ملغي. تواصل مع المتجر إذا كان عندك سؤال.</p>
                @elseif($at === null)
                    <p class="alert">{{ \App\Support\OrderStatus::deliveryLabel($d, $p) }}. تواصل مع المتجر لمزيد من التفاصيل.</p>
                @else
                    <ol class="track-steps">@foreach($steps as $i => [$label])<li class="{{ $i < $at ? 'done' : ($i === $at ? 'here' : '') }}"><span>{{ $label }}</span></li>@endforeach</ol>
                @endif
                <ul class="track-items">@foreach($result['items'] as $it)<li>{{ $it->name }} <span class="num">× {{ rtrim(rtrim(number_format((float) $it->quantity, 2, '.', ''), '0'), '.') }}</span></li>@endforeach</ul>
                <p class="track-total"><span>المبلغ عند الاستلام</span><b class="num">{{ \App\Support\Storefront::money((float) $o->price + (float) $o->costs) }} ₪</b></p>
                @if($result['tracking'])<p class="muted">رقم التتبع لدى شركة التوصيل: <b class="ltr num">{{ $result['tracking'] }}</b></p>@endif
            </article>
        @endif
    </div>
</section>
@endsection
