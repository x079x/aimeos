@php($code = $siteItem->getCode())
<div class="grid">@foreach($cards as $p)@include('mawkeb.store.partials.card')@endforeach</div>
