@php
    use App\Support\TeamRoles;
    $mkUser = auth()->user();
    $mkSite = $site ?? \App\Support\CurrentStore::site($mkUser);
    $mkCode = $mkSite->code ?? 'default';
    $mkStoreUrl = route('aimeos_home', ['locale' => 'ar', 'site' => $mkCode]);
    $mkActive = $active ?? '';
    $mkLocked = !($mkUser->hasVerifiedEmail() ?? false);
    $can = fn ($p) => !$mkLocked && TeamRoles::can($mkUser, $p);
    $mkGroups = [
        'المتجر' => array_filter([
            'dashboard' => ['الرئيسية', 'home', route('mawkeb.dashboard'), true],
            'orders' => ['الطلبات', 'cart', $can('orders.view') ? route('mawkeb.orders') : null, $can('orders.view')],
            'customers' => ['العملاء', 'users', $can('orders.view') ? route('mawkeb.customers') : null, $can('orders.view')],
            'reports' => ['التقارير', 'chart', $can('reports') ? route('mawkeb.reports') : null, $can('reports')],
            'products' => ['المنتجات', 'box', $can('products.view') ? route('mawkeb.products') : null, $can('products.view')],
            'inventory' => ['المخزون', 'layers', $can('products.view') ? route('mawkeb.inventory') : null, $can('products.view')],
            'categories' => ['الأقسام', 'grid', $can('products.view') ? route('mawkeb.categories') : null, $can('products.view')],
            'reviews' => ['التقييمات', 'star', $can('products.view') ? route('mawkeb.reviews') : null, $can('products.view')],
        ], fn ($i) => $i[3]),
        'التسويق' => array_filter([
            'coupons' => ['كودات الخصم', 'tag', $can('marketing') ? route('mawkeb.coupons') : null, $can('marketing')],
            'abandoned' => ['سلات متروكة', 'bag', $can('marketing') ? route('mawkeb.abandoned') : null, $can('marketing')],
            'stock-alerts' => ['بلغني عند التوفر', 'bell', $can('marketing') ? route('mawkeb.stock-alerts') : null, $can('marketing')],
        ], fn ($i) => $i[3]),
        'التخصيص' => array_filter([
            'appearance' => ['تصميم المتجر', 'brush', $can('design') ? route('mawkeb.appearance') : null, $can('design')],
            'pages' => ['الصفحات والقوائم', 'link', $can('design') ? route('mawkeb.pages') : null, $can('design')],
            'settings' => ['الإعدادات', 'gear', route('mawkeb.account'), !$mkLocked],
        ], fn ($i) => $i[3]),
    ];
    $mkPlatform = $mkUser->superuser && $mkActive === 'platform';
    if ($mkUser->superuser) {
        $mkGroups['المنصة'] = ['platform' => ['إدارة المنصة', 'shield', route('mawkeb.platform'), true]];
    }
    if ($mkPlatform) {
        $mkTab = request()->routeIs('mawkeb.platform.store*') ? 'p-stores' : (request()->routeIs('mawkeb.platform.users*') ? 'p-users'
            : (request()->routeIs('mawkeb.platform.shipments') ? 'p-shipments' : (request()->routeIs('mawkeb.platform.audit') ? 'p-audit' : (request()->routeIs('mawkeb.platform.reports') ? 'p-reports' : 'p-overview'))));
        $mkActive = $mkTab;
        $mkGroups = [
            'إدارة المنصة' => [
                'p-overview' => ['نظرة عامة', 'home', route('mawkeb.platform')],
                'p-stores' => ['المتاجر', 'store', route('mawkeb.platform.stores')],
                'p-reports' => ['التقارير', 'chart', route('mawkeb.platform.reports')],
                'p-users' => ['الحسابات', 'users', route('mawkeb.platform.users')],
                'p-shipments' => ['الشحنات', 'truck', route('mawkeb.platform.shipments')],
                'p-audit' => ['سجل العمليات', 'shield', route('mawkeb.platform.audit')],
            ],
        ];
        $mkDefault = \Illuminate\Support\Facades\DB::table('mshop_locale_site')->where('code', config('mawkeb.default_store'))->first();
    }
    if ($can('settings') && isset($mkGroups['التخصيص']['settings'])) { $mkGroups['التخصيص']['settings'][2] = route('mawkeb.settings.section', 'general'); }
    $mkTabs = array_filter([
        'dashboard' => ['الرئيسية', 'home', route('mawkeb.dashboard')],
        'orders' => $can('orders.view') ? ['الطلبات', 'cart', route('mawkeb.orders')] : null,
        'products' => $can('products.view') ? ['المنتجات', 'box', route('mawkeb.products')] : null,
        'settings' => !$mkLocked ? ['الإعدادات', 'gear', $mkGroups['التخصيص']['settings'][2] ?? route('mawkeb.account')] : null,
    ]);
    if ($mkPlatform) {
        $mkTabs = ['p-overview' => ['المنصة', 'home', route('mawkeb.platform')], 'p-stores' => ['المتاجر', 'store', route('mawkeb.platform.stores')], 'p-users' => ['الحسابات', 'users', route('mawkeb.platform.users')]];
    }
    $mkInitial = mb_substr(trim($mkUser->name ?? '') ?: 'م', 0, 1);
    $mkRole = TeamRoles::label($mkUser);
@endphp
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="theme-color" content="#ffffff">
<title>@yield('title') | متاجر موكب</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="{{ asset('mawkeb/merchant.css') }}?v=9">
</head>
@php($mkDenied = collect(array_keys(TeamRoles::PERMISSIONS))->reject(fn ($p) => TeamRoles::can($mkUser, $p))->values())
<body data-denied="{{ $mkDenied->implode(' ') }}">
<a class="skip" href="#main">تخطَّ إلى المحتوى</a>
@if(session('success'))<div class="flash" role="status">@include('mawkeb.partials.icon', ['name' => 'check']){{ session('success') }}</div>@endif
@if(session('denied'))<div class="flash bad" role="alert">{{ session('denied') }}</div>@endif
<div class="app">
    <aside class="nav" id="nav" aria-label="القائمة الرئيسية">
        <div class="nav-head">
            <a class="brand" href="{{ route('mawkeb.dashboard') }}"><span class="brand-mark">م</span><span><b>متاجر موكب</b><small>{{ $mkPlatform ? 'إدارة المنصة' : 'لوحة التاجر' }}</small></span></a>
            <button class="icon-btn nav-close" type="button" data-nav-close aria-label="إغلاق القائمة">@include('mawkeb.partials.icon', ['name' => 'close'])</button>
        </div>
        @if($mkPlatform)
            @if($mkDefault)
                <form method="post" action="{{ route('mawkeb.platform.default') }}">@csrf
                    <button class="store-switch" type="submit">
                        <span class="store-ava">{{ mb_substr($mkDefault->label, 0, 1) }}</span>
                        <span class="store-meta"><b>{{ $mkDefault->label }}</b><small>المتجر الافتراضي · ادخل وتحكّم</small></span>
                        @include('mawkeb.partials.icon', ['name' => 'back'])
                    </button>
                </form>
            @endif
        @else
            <a class="store-switch" href="{{ $mkStoreUrl }}" target="_blank" rel="noopener">
                <span class="store-ava">{{ mb_substr($mkSite->label ?? 'م', 0, 1) }}</span>
                <span class="store-meta"><b>{{ $mkSite->label ?? 'متجري' }}</b><small class="ltr">/{{ $mkCode }}</small></span>
                @include('mawkeb.partials.icon', ['name' => 'external'])
            </a>
        @endif
        <nav class="nav-groups">
            @foreach($mkGroups as $group => $items)
                @if(count($items))
                    <div class="nav-group">
                        <span class="nav-label">{{ $group }}</span>
                        @foreach($items as $key => [$label, $icon, $href])
                            <a href="{{ $href }}" @if($mkActive === $key) aria-current="page" @endif>@include('mawkeb.partials.icon', ['name' => $icon])<span>{{ $label }}</span>@if($key === 'orders')<span class="nav-count num" data-pending hidden></span>@endif</a>
                        @endforeach
                    </div>
                @endif
            @endforeach
        </nav>
        <div class="nav-foot">
            <a class="nav-help" href="https://wa.me/?text={{ rawurlencode('مرحباً، أحتاج مساعدة في متجري على متاجر موكب: '.$mkCode) }}" target="_blank" rel="noopener">@include('mawkeb.partials.icon', ['name' => 'chat'])<span>تحتاج مساعدة؟</span></a>
        </div>
    </aside>
    <div class="scrim" data-nav-close hidden></div>

    <div class="main">
        @if($mkUser->superuser && !$mkPlatform && \App\Support\CurrentStore::managing($mkUser))
            <div class="mode-bar" role="status">
                @include('mawkeb.partials.icon', ['name' => 'shield'])
                <span>تدير متجر <b>{{ $mkSite->label ?? '' }}</b> بصلاحية مدير المنصة</span>
                <form method="post" action="{{ route('mawkeb.platform.leave') }}">@csrf<button class="btn small" type="submit">رجوع لإدارة المنصة</button></form>
            </div>
        @endif
        <header class="topbar">
            <button class="icon-btn menu-btn" type="button" data-nav-open aria-controls="nav" aria-expanded="false" aria-label="القائمة">@include('mawkeb.partials.icon', ['name' => 'menu'])</button>
            <a class="brand mobile-brand" href="{{ route('mawkeb.dashboard') }}"><span class="brand-mark">م</span></a>
            @if($mkPlatform)
                <form class="top-search" action="{{ route('mawkeb.platform.stores') }}" method="get" role="search">
                    @include('mawkeb.partials.icon', ['name' => 'search'])
                    <input type="search" name="q" placeholder="ابحث عن متجر أو تاجر بالاسم أو البريد أو الهاتف" aria-label="بحث في المتاجر" value="{{ request()->routeIs('mawkeb.platform.stores') ? request('q') : '' }}">
                </form>
            @elseif($can('orders.view'))
                <form class="top-search" action="{{ route('mawkeb.orders') }}" method="get" role="search">
                    @include('mawkeb.partials.icon', ['name' => 'search'])
                    <input type="search" name="q" placeholder="ابحث عن طلب برقمه أو اسم الزبون أو هاتفه" aria-label="بحث في الطلبات" value="{{ $mkActive === 'orders' ? request('q') : '' }}">
                </form>
            @else<span class="grow"></span>@endif
            @unless($mkPlatform)<a class="btn ghost small hide-sm" href="{{ $mkStoreUrl }}" target="_blank" rel="noopener">@include('mawkeb.partials.icon', ['name' => 'external'])عرض المتجر</a>@endunless
            <div class="usermenu">
                <button class="user-btn" type="button" aria-haspopup="menu" aria-expanded="false" data-menu>
                    <span class="avatar">{{ $mkInitial }}</span>
                    <span class="user-meta hide-sm"><b>{{ $mkUser->name }}</b><small>{{ $mkUser->superuser ? 'مدير المنصة' : $mkRole }}</small></span>
                    @include('mawkeb.partials.icon', ['name' => 'chevron'])
                </button>
                <div class="menu" role="menu" hidden>
                    <div class="menu-head"><b>{{ $mkUser->name }}</b><small class="ltr">{{ $mkUser->email }}</small></div>
                    @unless($mkLocked)
                        <a role="menuitem" href="{{ route('mawkeb.account') }}">@include('mawkeb.partials.icon', ['name' => 'user'])حسابي</a>
                        @if($can('team'))<a role="menuitem" href="{{ route('mawkeb.team') }}">@include('mawkeb.partials.icon', ['name' => 'users'])الفريق والصلاحيات</a>@endif
                        @if($can('settings'))<a role="menuitem" href="{{ route('mawkeb.settings.section', 'general') }}">@include('mawkeb.partials.icon', ['name' => 'gear'])إعدادات المتجر</a>@endif
                    @endunless
                    <a role="menuitem" href="{{ $mkStoreUrl }}" target="_blank" rel="noopener">@include('mawkeb.partials.icon', ['name' => 'external'])عرض المتجر</a>
                    <form method="post" action="{{ route('logout', ['locale' => 'ar', 'site' => $mkCode]) }}">@csrf
                        <button role="menuitem" type="submit">@include('mawkeb.partials.icon', ['name' => 'logout'])تسجيل الخروج</button>
                    </form>
                </div>
            </div>
        </header>

        <main class="content" id="main">
            @hasSection('settings')
                <div class="page-head"><div><h1>الإعدادات</h1><p>كل ما يخص متجرك وحسابك في مكان واحد.</p></div></div>
                <div class="settings-shell">
                    @include('mawkeb.partials.settings-nav', ['current' => $settingsTab ?? ''])
                    <div class="settings-body">@yield('settings')</div>
                </div>
            @else
                @yield('content')
            @endif
        </main>
    </div>
</div>

<nav class="tabbar" aria-label="التنقل">
    @foreach($mkTabs as $key => [$label, $icon, $href])
        <a href="{{ $href }}" @if($mkActive === $key || ($key === 'products' && in_array($mkActive, ['categories', 'reviews', 'coupons', 'abandoned', 'inventory'], true)) || ($key === 'orders' && $mkActive === 'customers') || ($key === 'settings' && $mkActive === 'appearance')) aria-current="page" @endif>@include('mawkeb.partials.icon', ['name' => $icon]){{ $label }}</a>
    @endforeach
    <button type="button" data-nav-open aria-controls="nav">@include('mawkeb.partials.icon', ['name' => 'menu'])المزيد</button>
</nav>
<script>
(function () {
    var nav = document.getElementById('nav'), scrim = document.querySelector('.scrim');
    function setNav(open) {
        nav.classList.toggle('open', open); scrim.hidden = !open; document.body.classList.toggle('locked', open);
        document.querySelectorAll('[data-nav-open]').forEach(function (b) { b.setAttribute('aria-expanded', open ? 'true' : 'false'); });
        if (open) { var f = nav.querySelector('a'); if (f) f.focus(); }
    }
    document.querySelectorAll('[data-nav-open]').forEach(function (b) { b.addEventListener('click', function () { setNav(true); }); });
    document.querySelectorAll('[data-nav-close]').forEach(function (b) { b.addEventListener('click', function () { setNav(false); }); });
    var btn = document.querySelector('[data-menu]'), menu = btn && btn.nextElementSibling;
    function setMenu(open) { menu.hidden = !open; btn.setAttribute('aria-expanded', open ? 'true' : 'false'); if (open) menu.querySelector('a,button').focus(); }
    if (btn) {
        btn.addEventListener('click', function (e) { e.stopPropagation(); setMenu(menu.hidden); });
        document.addEventListener('click', function (e) { if (!menu.hidden && !menu.contains(e.target)) setMenu(false); });
    }
    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;
        if (btn && !menu.hidden) { setMenu(false); btn.focus(); }
        if (nav.classList.contains('open')) setNav(false);
    });
    // Hide or lock controls the member may not use (the server enforces the same rules).
    var denied = (document.body.dataset.denied || '').split(' ').filter(Boolean);
    denied.forEach(function (p) {
        document.querySelectorAll('[data-needs="' + p + '"]').forEach(function (el) { el.hidden = true; });
        document.querySelectorAll('[data-ro="' + p + '"]').forEach(function (el) {
            el.querySelectorAll('input,select,textarea,button').forEach(function (i) { i.disabled = true; });
            var n = document.createElement('div'); n.className = 'notice warn'; n.textContent = 'عرض فقط: صلاحيتك لا تسمح بالتعديل.'; el.prepend(n);
        });
    });
    // Copy buttons: <button data-copy="#input-id">
    document.addEventListener('click', function (e) {
        var b = e.target.closest('[data-copy]'); if (!b) return;
        var el = document.querySelector(b.dataset.copy); if (!el) return;
        var text = el.value || el.textContent;
        var done = function () { var t = b.innerHTML; b.textContent = 'تم النسخ ✓'; setTimeout(function () { b.innerHTML = t; }, 1600); };
        if (navigator.clipboard) navigator.clipboard.writeText(text).then(done, function () { el.select && el.select(); });
        else { el.select && el.select(); document.execCommand('copy'); done(); }
    });
})();
</script>
@if(!$mkPlatform && $can('orders.view'))
<div class="toast-stack" aria-live="polite" data-toasts></div>
<script>
// New-order alerts: polls every 30 s, shows a toast, plays a short tone (once the page was
// touched, as browsers require) and keeps a pending-orders count next to "الطلبات".
(function () {
    var url = @json(route('mawkeb.orders.poll')), last = 0, base = document.title, audio, stack = document.querySelector('[data-toasts]');
    var key = 'mk-last-order-{{ $mkSite->siteid ?? '' }}';
    try { last = parseInt(localStorage.getItem(key) || '0', 10) || 0; } catch (e) {}
    document.addEventListener('pointerdown', function () { if (!audio) { try { audio = new (window.AudioContext || window.webkitAudioContext)(); } catch (e) {} } }, {once: true});
    function tone() {
        if (!audio) return;
        [0, 0.18].forEach(function (t, i) {
            var o = audio.createOscillator(), g = audio.createGain();
            o.frequency.value = i ? 1046 : 784; g.gain.setValueAtTime(0.0001, audio.currentTime + t);
            g.gain.exponentialRampToValueAtTime(0.25, audio.currentTime + t + 0.02); g.gain.exponentialRampToValueAtTime(0.0001, audio.currentTime + t + 0.16);
            o.connect(g); g.connect(audio.destination); o.start(audio.currentTime + t); o.stop(audio.currentTime + t + 0.17);
        });
    }
    function toast(o) {
        var a = document.createElement('a'); a.className = 'toast'; a.href = o.url;
        a.innerHTML = '<b>طلب جديد #' + o.id + '</b><span>' + o.total + ' ₪ عند الاستلام</span>';
        stack.appendChild(a); setTimeout(function () { a.classList.add('out'); setTimeout(function () { a.remove(); }, 400); }, 9000);
    }
    function poll() {
        if (document.hidden) return;
        fetch(url + '?after=' + last, {headers: {'Accept': 'application/json'}, credentials: 'same-origin'}).then(function (r) { return r.ok ? r.json() : null; }).then(function (d) {
            if (!d) return;
            if (last && d.new.length) { d.new.forEach(toast); tone(); }
            last = Math.max(last, d.latest); try { localStorage.setItem(key, String(last)); } catch (e) {}
            document.querySelectorAll('[data-pending]').forEach(function (b) { b.hidden = !d.pending; b.textContent = d.pending; });
            document.title = (d.pending ? '(' + d.pending + ') ' : '') + base;
        }).catch(function () {});
    }
    poll(); setInterval(poll, 30000); document.addEventListener('visibilitychange', poll);
})();
</script>
@endif
@stack('scripts')
</body>
</html>
