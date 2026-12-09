@if(count($sale))
    <section class="sec" aria-labelledby="sale-title">
        <div class="wrap">
            <div class="block-head">
                <h2 id="sale-title">العروض</h2>
                <div class="rail-arrows" aria-hidden="true"><button type="button" data-rail="sale" data-dir="-1" tabindex="-1">@include('mawkeb.partials.icon', ['name' => 'arrow'])</button><button type="button" data-rail="sale" data-dir="1" tabindex="-1">@include('mawkeb.partials.icon', ['name' => 'back'])</button></div>
            </div>
            <div class="rail" id="rail-sale">@foreach($sale as $p)@include('mawkeb.store.partials.card')@endforeach</div>
        </div>
    </section>
@endif
