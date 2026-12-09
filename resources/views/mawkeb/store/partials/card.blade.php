@php($url = route('mawkeb.store.product', ['locale' => 'ar', 'site' => $code, 'id' => $p['id'], 'slug' => $p['slug']]))
<article class="card {{ $p['in_stock'] ? '' : 'is-out' }}">
    <div class="card-media">
        <a class="card-link" href="{{ $url }}" tabindex="-1" aria-hidden="true">
            @if($p['image'])
                <img src="{{ $p['image'] }}" alt="" loading="lazy" decoding="async">
                @if(!empty($p['image2']))<img class="alt" src="{{ $p['image2'] }}" alt="" loading="lazy" decoding="async">@endif
            @else<span class="ph">@include('mawkeb.partials.icon', ['name' => 'image'])</span>@endif
        </a>
        <button class="fav-btn card-fav" type="button" data-fav="{{ $p['id'] }}" aria-pressed="false" aria-label="أضف إلى المفضلة">@include('mawkeb.partials.icon', ['name' => 'heart'])</button>
        <div class="tags">
            @if(!$p['in_stock'])<span class="tag out">نفدت الكمية</span>
            @else
                @if($p['discount'])<span class="tag sale num">−{{ $p['discount'] }}٪</span>@endif
                @if($p['badge'])<span class="tag">{{ $p['badge'] }}</span>@endif
            @endif
        </div>
        @if($p['in_stock'])
            @if($p['has_options'] || $p['has_tiers'])
                <a class="quick" href="{{ $url }}#order" aria-label="اطلب {{ $p['name'] }}">@include('mawkeb.partials.icon', ['name' => 'plus'])<span>اطلب الآن</span></a>
            @else
                <form method="post" action="{{ route('mawkeb.store.cart.add', ['locale' => 'ar', 'site' => $code]) }}" data-ajax="cart">@csrf
                    <input type="hidden" name="product" value="{{ $p['id'] }}">
                    <button class="quick" type="submit" aria-label="أضف {{ $p['name'] }} إلى السلة">@include('mawkeb.partials.icon', ['name' => 'plus'])<span>أضف للسلة</span></button>
                </form>
            @endif
        @endif
    </div>
    <div class="card-body">
        <h3><a href="{{ $url }}">{{ $p['name'] }}</a></h3>
        <div class="price num">
            @if($p['price'] !== null)<b>{{ \App\Support\Storefront::money($p['price']) }} ₪</b>@if($p['original'])<s>{{ \App\Support\Storefront::money($p['original']) }} ₪</s>@endif @endif
        </div>
        @if($p['rating'])@include('mawkeb.store.partials.stars', ['rating' => $p['rating'], 'count' => $p['rating_count']])@endif
        @if($p['offer_ends'])<span class="note hot">عرض لفترة محدودة</span>@elseif($p['has_tiers'])<span class="note">وفّر عند شراء أكثر من قطعة</span>@endif
    </div>
</article>
