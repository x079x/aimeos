{{-- Marketing pixels of this store (IDs validated in StoreBrand). window.mkTrack(event, data) fans out to every pixel. --}}
@if($brand['meta_pixel'] || $brand['tiktok_pixel'] || $brand['ga4_id'])
<script>
window.mkTrack = function (event, d) {
    d = d || {};
    try {
        if (window.fbq) { var fb = {currency: 'ILS'}; if (d.value !== undefined) fb.value = d.value; if (d.ids) { fb.content_ids = d.ids; fb.content_type = 'product'; } if (d.num) fb.num_items = d.num;
            window.fbq('track', event, fb, d.eventId ? {eventID: d.eventId} : undefined); }
        if (window.ttq) { var tt = {currency: 'ILS'}; if (d.value !== undefined) tt.value = d.value; if (d.ids) tt.contents = d.ids.map(function (i) { return {content_id: String(i), content_type: 'product'}; });
            var ttName = {ViewContent: 'ViewContent', AddToCart: 'AddToCart', InitiateCheckout: 'InitiateCheckout', Purchase: 'CompletePayment'}[event]; if (ttName) window.ttq.track(ttName, tt, d.eventId ? {event_id: d.eventId} : undefined); }
        if (window.gtag) { var ga = {currency: 'ILS'}; if (d.value !== undefined) ga.value = d.value; if (d.ids) ga.items = d.ids.map(function (i) { return {item_id: String(i)}; }); if (d.eventId) ga.transaction_id = d.eventId;
            var gaName = {ViewContent: 'view_item', AddToCart: 'add_to_cart', InitiateCheckout: 'begin_checkout', Purchase: 'purchase'}[event]; if (gaName) window.gtag('event', gaName, ga); }
    } catch (e) {}
};
</script>
@if($brand['meta_pixel'])
<script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init','{{ $brand['meta_pixel'] }}');fbq('track','PageView');</script>
@endif
@if($brand['tiktok_pixel'])
<script>!function(w,d,t){w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];ttq.methods=["page","track","identify","instances","debug","on","off","once","ready","alias","group","enableCookie","disableCookie"];ttq.setAndDefer=function(t,e){t[e]=function(){t.push([e].concat(Array.prototype.slice.call(arguments,0)))}};for(var i=0;i<ttq.methods.length;i++)ttq.setAndDefer(ttq,ttq.methods[i]);ttq.instance=function(t){for(var e=ttq._i[t]||[],n=0;n<ttq.methods.length;n++)ttq.setAndDefer(e,ttq.methods[n]);return e};ttq.load=function(e,n){var i="https://analytics.tiktok.com/i18n/pixel/events.js";ttq._i=ttq._i||{},ttq._i[e]=[],ttq._i[e]._u=i,ttq._t=ttq._t||{},ttq._t[e]=+new Date,ttq._o=ttq._o||{},ttq._o[e]=n||{};var o=document.createElement("script");o.type="text/javascript",o.async=!0,o.src=i+"?sdkid="+e+"&lib="+t;var a=document.getElementsByTagName("script")[0];a.parentNode.insertBefore(o,a)};ttq.load('{{ $brand['tiktok_pixel'] }}');ttq.page();}(window,document,'ttq');</script>
@endif
@if($brand['ga4_id'])
<script async src="https://www.googletagmanager.com/gtag/js?id={{ $brand['ga4_id'] }}"></script>
<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','{{ $brand['ga4_id'] }}');</script>
@endif
@else
<script>window.mkTrack = function () {};</script>
@endif
