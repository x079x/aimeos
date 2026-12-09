<section class="sec" id="products" aria-labelledby="all-title">
    <div class="wrap">
        <div class="block-head">
            <h2 id="all-title">@if($q !== '')نتائج «{{ $q }}» <span class="muted num">({{ $result['total'] }})</span>@else وصل حديثاً @endif</h2>
            @if($q !== '')
                @php($fq = array_filter(['min' => $filters['min'], 'max' => $filters['max'], 'size' => $filters['size'] ?: null, 'color' => $filters['color'] ?: null, 'instock' => $filters['instock'] ? 1 : null], fn ($v) => $v !== null))
                @include('mawkeb.store.partials.filters', ['action' => $base, 'keep' => ['q' => $q, 'sort' => $sort === 'new' ? null : $sort], 'facets' => \App\Support\Storefront::facets()])
            @else
                @php($fq = [])
            @endif
            @if($result['total'] > 1)
                <nav class="sort" aria-label="الترتيب">
                    @foreach(['new' => 'الأحدث', 'price-asc' => 'الأقل سعراً', 'price-desc' => 'الأعلى سعراً'] as $key => $label)
                        <a href="{{ $base.'?'.http_build_query(array_filter(['q' => $q ?: null, 'sort' => $key === 'new' ? null : $key]) + $fq) }}#products" @if($sort === $key) aria-current="true" @endif>{{ $label }}</a>
                    @endforeach
                </nav>
            @endif
        </div>
        @if(count($items))
            <div class="grid">@foreach($items as $p)@include('mawkeb.store.partials.card')@endforeach</div>
            @include('mawkeb.store.partials.pager', ['url' => fn ($n) => $base.'?'.http_build_query(array_filter(['q' => $q ?: null, 'sort' => $sort === 'new' ? null : $sort, 'page' => $n > 1 ? $n : null]) + $fq).'#products'])
        @else
            <div class="empty">
                @include('mawkeb.partials.icon', ['name' => 'search'])
                @if($q !== '')<b>لم نجد منتجات بهذا الاسم</b><p>جرّب كلمة أخرى أو تصفّح كل المنتجات.</p><a class="btn line" href="{{ $base }}">كل المنتجات</a>
                @else<b>المنتجات في الطريق</b><p>هذا المتجر يجهّز تشكيلته، عد قريباً.</p>@endif
            </div>
        @endif
    </div>
</section>
