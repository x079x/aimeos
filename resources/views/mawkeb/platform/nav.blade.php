<div class="page-head">
    <div><h1>{{ $title }}</h1><p>إدارة منصة متاجر موكب</p></div>
</div>
<nav class="tabs" aria-label="إدارة المنصة" style="margin:0 0 20px;padding:0;border-bottom:1px solid var(--line)">
    @foreach(['mawkeb.platform' => 'نظرة عامة', 'mawkeb.platform.stores' => 'المتاجر', 'mawkeb.platform.shipments' => 'الشحنات', 'mawkeb.platform.audit' => 'سجل العمليات'] as $route => $label)
        <a href="{{ route($route) }}" @if(request()->routeIs($route)) aria-current="true" @endif>{{ $label }}</a>
    @endforeach
</nav>
