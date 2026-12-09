@if($landing && $brand['show_trust'])
    <section class="usp" aria-label="مزايا الطلب">
        <div class="wrap">
            <div>@include('mawkeb.partials.icon', ['name' => 'cash'])<span><b>الدفع عند الاستلام</b><small>ادفع نقداً عند وصول طلبك</small></span></div>
            <div>@include('mawkeb.partials.icon', ['name' => 'truck'])<span><b>توصيل مع موكب</b><small>{{ $zones ? (count($zones) > 3 ? 'إلى '.count($zones).' مناطق' : implode('، ', array_column($zones, 'label'))) : 'إلى باب بيتك' }}</small></span></div>
            <div>@include('mawkeb.partials.icon', ['name' => $brand['return_policy'] ? 'return' : 'chat'])<span><b>{{ $brand['return_policy'] ? 'استبدال سهل' : 'خدمة قريبة منك' }}</b><small>{{ $brand['return_policy'] ? 'حسب سياسة المتجر' : 'نرد على استفساراتك' }}</small></span></div>
        </div>
    </section>
@endif
