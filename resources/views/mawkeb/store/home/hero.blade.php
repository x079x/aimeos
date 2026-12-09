@if($landing && count($slides))
    <section class="hero-slider" aria-roledescription="carousel" aria-label="عروض المتجر" data-slider>
        @foreach($slides as $i => $slide)
            <div class="hs-slide {{ $i === 0 ? 'is-active' : '' }}" role="group" aria-roledescription="slide" aria-label="{{ $i + 1 }} من {{ count($slides) }}" @if($i > 0) aria-hidden="true" @endif>
                <img src="{{ \App\Support\StoreBrand::mediaUrl($slide['image']) }}" alt="" @if($i === 0) fetchpriority="high" @else loading="lazy" @endif decoding="async">
                <div class="hs-cap wrap">
                    @if($i === 0)<h1 class="sr">{{ $storeName }}</h1>@endif
                    @if($slide['title'])<p class="hs-title">{{ $slide['title'] }}</p>@endif
                    @if($slide['subtitle'])<p class="hs-sub">{{ $slide['subtitle'] }}</p>@endif
                    <a class="btn light" href="{{ $slide['link'] ?: '#products' }}" @if($i > 0) tabindex="-1" @endif>تسوّق الآن</a>
                </div>
            </div>
        @endforeach
        @if(count($slides) > 1)
            <div class="hs-nav wrap">
                @foreach($slides as $i => $slide)<button type="button" data-go="{{ $i }}" aria-label="الشريحة {{ $i + 1 }}" @if($i === 0) aria-current="true" @endif><i></i></button>@endforeach
            </div>
        @endif
    </section>
@elseif($landing)
    <section class="hero-plain {{ $brand['banner'] ? 'has-img' : '' }}">
        @if($brand['banner'])<img src="{{ \App\Support\StoreBrand::mediaUrl($brand['banner']) }}" alt="" fetchpriority="high">@endif
        <div class="wrap hs-cap">
            <h1 class="hs-title">{{ $storeName }}</h1>
            <p class="hs-sub">{{ $brand['tagline'] ?: 'اطلب أونلاين وادفع نقداً عند الاستلام، والتوصيل لباب بيتك.' }}</p>
            <a class="btn {{ $brand['banner'] ? 'light' : '' }}" href="#products">تسوّق الآن</a>
        </div>
    </section>
@endif
