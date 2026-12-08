@php
    $mkUser = auth()->user();
    $mkSite = $site ?? \Illuminate\Support\Facades\DB::table('mshop_locale_site')->where('siteid', (string) $mkUser->siteid)->first();
    $mkCode = $mkSite->code ?? 'default';
    $mkStoreUrl = route('aimeos_home', ['locale' => 'ar', 'site' => $mkCode]);
    $mkActive = $active ?? '';
    $mkNav = [
        'dashboard' => ['الرئيسية', 'home', route('mawkeb.dashboard')],
        'orders' => ['الطلبات', 'cart', route('mawkeb.orders')],
        'products' => ['المنتجات', 'box', route('mawkeb.products')],
        'settings' => ['التوصيل والإعدادات', 'gear', route('mawkeb.settings')],
    ];
    $mkLocked = !($mkUser->hasVerifiedEmail() ?? false);
@endphp
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="theme-color" content="#23211f">
<title>@yield('title') | متاجر موكب</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap">
<link rel="stylesheet" href="{{ asset('mawkeb/merchant.css') }}?v=3">
</head>
<body>
@if(session('success'))<div class="flash" role="status">{{ session('success') }}</div>@endif
<div class="app">
    <aside class="nav" aria-label="القائمة الرئيسية">
        <div class="brand"><span class="brand-mark">م</span><span><b>متاجر موكب</b><small>لوحة التاجر</small></span></div>
        @foreach($mkNav as $key => [$label, $icon, $href])
            @if(!$mkLocked || $key === 'dashboard')
                <a href="{{ $href }}" @if($mkActive === $key) aria-current="page" @endif>@include('mawkeb.partials.icon', ['name' => $icon]){{ $label }}</a>
            @endif
        @endforeach
        <a href="{{ $mkStoreUrl }}" target="_blank" rel="noopener">@include('mawkeb.partials.icon', ['name' => 'store'])عرض متجري</a>
        @if($mkUser->superuser)
            <div class="sep"></div>
            <a href="{{ route('mawkeb.platform') }}" @if($mkActive === 'platform') aria-current="page" @endif>@include('mawkeb.partials.icon', ['name' => 'shield'])إدارة المنصة</a>
        @endif
        <div class="grow"></div>
        <div class="store-card"><b>{{ $mkSite->label ?? 'متجري' }}</b><span class="ltr">/{{ $mkCode }}</span></div>
    </aside>

    <div class="main">
        <header class="mobile-top">
            <div class="brand"><span class="brand-mark">م</span><span><b>{{ $mkSite->label ?? 'متاجر موكب' }}</b></span></div>
            <a class="btn small dark" href="{{ $mkStoreUrl }}" target="_blank" rel="noopener">@include('mawkeb.partials.icon', ['name' => 'store'])متجري</a>
        </header>
        <header class="topbar">
            <span class="muted">{{ $mkSite->label ?? '' }}</span>
            <div class="who">
                <span class="avatar">{{ mb_substr($mkUser->name ?? 'م', 0, 1) }}</span>
                <span>{{ $mkUser->name }}</span>
                <form method="post" action="{{ route('logout', ['locale' => 'ar', 'site' => $mkCode]) }}">@csrf
                    <button class="btn small ghost" type="submit">@include('mawkeb.partials.icon', ['name' => 'logout'])خروج</button>
                </form>
            </div>
        </header>

        <main class="content" id="main">
            @yield('content')
        </main>
    </div>
</div>

<nav class="tabbar" aria-label="التنقل">
    @foreach($mkNav as $key => [$label, $icon, $href])
        <a href="{{ $mkLocked && $key !== 'dashboard' ? route('mawkeb.dashboard') : $href }}" @if($mkActive === $key) aria-current="page" @endif>@include('mawkeb.partials.icon', ['name' => $icon]){{ $key === 'settings' ? 'الإعدادات' : $label }}</a>
    @endforeach
    <a href="{{ $mkStoreUrl }}" target="_blank" rel="noopener">@include('mawkeb.partials.icon', ['name' => 'store'])متجري</a>
</nav>
@stack('scripts')
</body>
</html>
