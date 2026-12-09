{{-- Filter panel for category and search pages: GET form, works without JavaScript. --}}
@php
    $active = ($filters['min'] !== null) + ($filters['max'] !== null) + count($filters['size']) + count($filters['color']) + (int) $filters['instock'];
    $has = count($facets['size']) || count($facets['color']);
@endphp
<details class="filters" @if($active) open @endif>
    <summary>@include('mawkeb.partials.icon', ['name' => 'menu'])تصفية@if($active)<span class="num">({{ $active }})</span>@endif</summary>
    <form method="get" action="{{ $action }}" class="filters-form">
        @foreach($keep as $k => $v)@if($v !== null && $v !== '')<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif @endforeach
        <fieldset><legend>السعر ₪</legend>
            <div class="price-range"><label class="sr" for="f-min">من</label><input id="f-min" type="number" name="min" min="0" inputmode="numeric" placeholder="من" value="{{ $filters['min'] }}"><span>–</span><label class="sr" for="f-max">إلى</label><input id="f-max" type="number" name="max" min="0" inputmode="numeric" placeholder="إلى" value="{{ $filters['max'] }}"></div>
        </fieldset>
        @if(count($facets['size']))
            <fieldset><legend>المقاس</legend><div class="f-chips">@foreach($facets['size'] as $v)<label><input type="checkbox" name="size[]" value="{{ $v }}" @checked(in_array(mb_strtolower($v), $filters['size'], true))><span>{{ $v }}</span></label>@endforeach</div></fieldset>
        @endif
        @if(count($facets['color']))
            <fieldset><legend>اللون</legend><div class="f-chips">@foreach($facets['color'] as $v)<label><input type="checkbox" name="color[]" value="{{ $v }}" @checked(in_array(mb_strtolower($v), $filters['color'], true))><span><i style="background:{{ \App\Support\ProductOptions::swatch($v) ?? '#ddd' }}"></i>{{ $v }}</span></label>@endforeach</div></fieldset>
        @endif
        <label class="f-check"><input type="checkbox" name="instock" value="1" @checked($filters['instock'])> المتوفر فقط</label>
        <div class="f-actions"><button class="btn" type="submit">عرض النتائج</button>@if($active)<a class="link-btn" href="{{ $action.(array_filter($keep) ? '?'.http_build_query(array_filter($keep)) : '') }}">مسح التصفية</a>@endif</div>
    </form>
</details>
