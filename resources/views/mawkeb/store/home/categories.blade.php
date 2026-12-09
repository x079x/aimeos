@if(count($cats) > 1)
    <section class="sec" aria-labelledby="cats-title">
        <div class="wrap">
            <div class="block-head"><h2 id="cats-title">تسوّق حسب القسم</h2></div>
            <div class="cat-rail">
                @foreach($cats as $c)
                    <a class="cat" href="{{ $catUrl($c) }}">
                        <span class="cat-img">@if($covers[$c['id']] ?? null)<img src="{{ $covers[$c['id']] }}" alt="" loading="lazy" decoding="async">@endif</span>
                        <span class="cat-name">{{ $c['label'] }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
@endif
