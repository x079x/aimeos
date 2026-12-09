@if($landing && $story)
    <section class="story">
        <div class="story-img"><img src="{{ \App\Support\StoreBrand::mediaUrl($story['image']) }}" alt="" loading="lazy" decoding="async"></div>
        <div class="story-txt">
            <h2>عن {{ $storeName }}</h2>
            <p>{{ $brand['about'] }}</p>
            <a class="btn line" href="{{ $story['link'] ?: '#products' }}">{{ $story['title'] ?: 'اكتشف المجموعة' }}</a>
        </div>
    </section>
@endif
