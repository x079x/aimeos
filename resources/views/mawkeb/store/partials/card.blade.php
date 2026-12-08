@php($url = route('mawkeb.store.product', ['locale' => 'ar', 'site' => $code, 'id' => $p['id'], 'slug' => $p['slug']]))
<article class="card">
    <a class="img" href="{{ $url }}" tabindex="-1" aria-hidden="true">
        @if($p['image'])<img src="{{ $p['image'] }}" alt="" loading="lazy">@else<span class="ph">@include('mawkeb.partials.icon', ['name' => 'image'])</span>@endif
        @if(!$p['in_stock'])<span class="tag out">نفدت الكمية</span>
        @elseif($p['discount'])<span class="tag">-{{ $p['discount'] }}٪</span>
        @elseif($p['badge'])<span class="tag badge">{{ $p['badge'] }}</span>
        @elseif($p['new'])<span class="tag new">جديد</span>@endif
    </a>
    <h3><a href="{{ $url }}">{{ $p['name'] }}</a></h3>
    <div class="meta">
        <div class="price num">@if($p['price'] !== null)<b>{{ \App\Support\Storefront::money($p['price']) }} ₪</b>@if($p['original'])<s>{{ \App\Support\Storefront::money($p['original']) }} ₪</s>@endif @endif</div>
        @include('mawkeb.store.partials.stars', ['rating' => $p['rating'], 'count' => $p['rating_count']])
    </div>
    @if($p['offer_ends'])<div class="countdown-mini">عرض لفترة محدودة</div>@elseif($p['has_tiers'])<div class="countdown-mini" style="color:var(--ok)">خصم عند شراء أكثر من قطعة</div>@endif
    @if($p['has_options'] || $p['has_tiers'])
        <a class="quick" href="{{ $url }}#order" style="display:flex;align-items:center;justify-content:center;margin-top:auto;padding-top:0">{{ $p['in_stock'] ? 'اطلب الآن' : 'غير متوفر' }}</a>
    @else
        <form method="post" action="{{ route('mawkeb.store.cart.add', ['locale' => 'ar', 'site' => $code]) }}">@csrf
            <input type="hidden" name="product" value="{{ $p['id'] }}">
            <button class="quick" type="submit" @disabled(!$p['in_stock'])>{{ $p['in_stock'] ? 'أضف إلى السلة' : 'غير متوفر' }}</button>
        </form>
    @endif
</article>
