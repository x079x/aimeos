@php($url = route('mawkeb.store.product', ['locale' => 'ar', 'site' => $code, 'id' => $p['id'], 'slug' => $p['slug']]))
<article class="card">
    <a class="img" href="{{ $url }}" tabindex="-1" aria-hidden="true">
        @if($p['image'])<img src="{{ $p['image'] }}" alt="" loading="lazy">@else<span class="ph">@include('mawkeb.partials.icon', ['name' => 'image'])</span>@endif
        @if(!$p['in_stock'])<span class="tag out">نفدت الكمية</span>@elseif($p['discount'])<span class="tag">خصم {{ $p['discount'] }}٪</span>@elseif($p['new'])<span class="tag new">جديد</span>@endif
    </a>
    <h3><a href="{{ $url }}">{{ $p['name'] }}</a></h3>
    <div class="price num">@if($p['price'] !== null)<b>{{ \App\Support\Storefront::money($p['price']) }} ₪</b>@if($p['original'])<s>{{ \App\Support\Storefront::money($p['original']) }} ₪</s>@endif @endif</div>
    <form method="post" action="{{ route('mawkeb.store.cart.add', ['locale' => 'ar', 'site' => $code]) }}">@csrf
        <input type="hidden" name="product" value="{{ $p['id'] }}">
        <button class="quick" type="submit" @disabled(!$p['in_stock'])>{{ $p['in_stock'] ? 'أضف إلى السلة' : 'غير متوفر' }}</button>
    </form>
</article>
