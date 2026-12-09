@php
    $site = $siteItem ?? \App\Support\Storefront::site();
    $brand = \App\Support\StoreBrand::from($site);
    $code = $site->getCode();
    $params = ['locale' => 'ar', 'site' => $code];
    $home = route('aimeos_home', $params);
    $storeName = \App\Support\StoreBrand::name($site);
    $logo = $site->getLogo() ? \App\Support\StoreBrand::mediaUrl($site->getLogo()) : '';
    $cartCount = \App\Support\Storefront::basketCount();
    $checkoutUrl = route('mawkeb.store.checkout', $params);
    $wa = \App\Support\StoreBrand::whatsappLink($brand['whatsapp'], 'مرحباً، عندي استفسار عن منتجاتكم');
    $title = trim(View::yieldContent('title'));
    $pageTitle = $title !== '' ? $title.' | '.$storeName : ($brand['seo_title'] ?: $storeName);
    $description = trim(View::yieldContent('description')) ?: ($brand['seo_description'] ?: $brand['tagline']);
    $navCats = $brand['show_categories'] ? \App\Support\Storefront::categories() : [];
    $catUrl = fn ($c) => route('mawkeb.store.category', $params + ['id' => $c['id'], 'slug' => $c['slug']]);
    $currentCat = request()->routeIs('mawkeb.store.category') ? (string) request()->route('id') : null;
    $announcements = array_values(array_filter(array_map('trim', preg_split('/\s*[·|]\s*/u', (string) $brand['announcement']))));
    $money = fn ($v) => \App\Support\Storefront::money((float) $v);
    $menuLinks = \Illuminate\Support\Facades\DB::table('mawkeb_pages')->where('siteid', $site->getSiteId())->where('status', true)->where('place', '!=', 'none')
        ->orderBy('position')->orderBy('id')->limit(30)->get(['slug', 'title', 'url', 'place'])
        ->map(fn ($l) => (object) ['title' => $l->title, 'place' => $l->place, 'href' => $l->url ?: route('mawkeb.store.page', $params + ['slug' => $l->slug]), 'external' => (bool) $l->url && !str_starts_with((string) $l->url, url('/'))]);
    $headerLinks = $menuLinks->filter(fn ($l) => in_array($l->place, ['header', 'both'], true))->values();
    $footerLinks = $menuLinks->filter(fn ($l) => in_array($l->place, ['footer', 'both'], true))->values();
    $favUrl = route('mawkeb.store.favorites', $params);
    $trackUrl = route('mawkeb.store.track', $params);
@endphp
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title>{{ $pageTitle }}</title>
@if($description)<meta name="description" content="{{ $description }}">@endif
<meta property="og:title" content="{{ $pageTitle }}">
<meta property="og:site_name" content="{{ $storeName }}">
@if($description)<meta property="og:description" content="{{ $description }}">@endif
@hasSection('og_image')<meta property="og:image" content="@yield('og_image')">@elseif(count($brand['slides']))<meta property="og:image" content="{{ \App\Support\StoreBrand::mediaUrl($brand['slides'][0]['image']) }}">@elseif($brand['banner'])<meta property="og:image" content="{{ \App\Support\StoreBrand::mediaUrl($brand['banner']) }}">@endif
<meta name="theme-color" content="#ffffff">
@if($site->getIcon())<link rel="icon" href="{{ \App\Support\StoreBrand::mediaUrl($site->getIcon()) }}">@elseif($logo)<link rel="icon" href="{{ $logo }}">@endif
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="{{ \App\Support\StoreBrand::fontUrl($brand['font']) }}">
<link rel="stylesheet" href="{{ asset('mawkeb/store.css') }}?v=9">
<style>:root{--brand:{{ $brand['primary'] }};--brand-dark:{{ $brand['primary_dark'] }};--brand-soft:{{ $brand['primary_soft'] }};--on-brand:{{ $brand['on_primary'] }};--font:'{{ $brand['font'] }}'}</style>
@include('mawkeb.store.partials.pixels')
@stack('head')
</head>
<body class="@yield('body_class') btn-{{ $brand['buttons'] }} card-{{ $brand['cards'] }} mcols-{{ $brand['mobile_cols'] }}">
<a class="skip" href="#main">تخطَّ إلى المحتوى</a>

@if(count($announcements))
    <div class="announce" @if(count($announcements) > 1) data-rotate @endif>
        @foreach($announcements as $i => $a)<span @if($i > 0) hidden @endif>{{ $a }}</span>@endforeach
    </div>
@endif

<header class="hdr" id="hdr">
    <div class="hdr-in">
        <div class="hdr-start">
            <button class="icon-btn" type="button" data-open="menu" aria-controls="menu" aria-expanded="false" aria-label="القائمة">@include('mawkeb.partials.icon', ['name' => 'menu'])</button>
            @if(count($navCats))
                <nav class="hdr-nav" aria-label="الأقسام">
                    @foreach(array_slice($navCats, 0, 5) as $c)<a href="{{ $catUrl($c) }}" @if($currentCat === $c['id']) aria-current="page" @endif>{{ $c['label'] }}</a>@endforeach
                    @foreach($headerLinks->take(3) as $l)<a href="{{ $l->href }}" @if($l->external) target="_blank" rel="noopener" @endif>{{ $l->title }}</a>@endforeach
                </nav>
            @elseif($headerLinks->count())
                <nav class="hdr-nav" aria-label="روابط">@foreach($headerLinks->take(5) as $l)<a href="{{ $l->href }}" @if($l->external) target="_blank" rel="noopener" @endif>{{ $l->title }}</a>@endforeach</nav>
            @endif
        </div>
        <a class="brand" href="{{ $home }}" aria-label="{{ $storeName }}، الرئيسية">
            @if($logo)<img src="{{ $logo }}" alt="{{ $storeName }}" width="180" height="60">@else<span class="brand-txt">{{ $storeName }}</span>@endif
        </a>
        <div class="hdr-end">
            <button class="icon-btn" type="button" data-open="search" aria-controls="search" aria-expanded="false" aria-label="بحث">@include('mawkeb.partials.icon', ['name' => 'search'])</button>
            <a class="icon-btn fav-ico hide-xs" href="{{ $favUrl }}" aria-label="المفضلة">@include('mawkeb.partials.icon', ['name' => 'heart'])<b class="count num" data-fav-count hidden></b></a>
            <a class="icon-btn cart-ico" href="{{ $checkoutUrl }}" data-open="cart" aria-controls="cart" aria-label="السلة، {{ $cartCount }} قطعة">
                @include('mawkeb.partials.icon', ['name' => 'bag'])
                <b class="count num" @if(!$cartCount) hidden @endif>{{ $cartCount }}</b>
            </a>
        </div>
    </div>
</header>

{{-- Search panel --}}
<div class="search-panel" id="search" role="dialog" aria-modal="true" aria-label="البحث في المتجر" hidden>
    <div class="wrap">
        <form action="{{ $home }}" method="get" role="search" class="search-form">
            @include('mawkeb.partials.icon', ['name' => 'search'])
            <input type="search" name="q" value="{{ request('q') }}" placeholder="عن ماذا تبحث؟" aria-label="ابحث في المتجر" autocomplete="off" enterkeyhint="search">
            <button class="icon-btn" type="button" data-close aria-label="إغلاق البحث">@include('mawkeb.partials.icon', ['name' => 'close'])</button>
        </form>
        @if(count($navCats))
            <div class="search-cats"><span>تصفّح الأقسام</span>@foreach($navCats as $c)<a href="{{ $catUrl($c) }}">{{ $c['label'] }}</a>@endforeach</div>
        @endif
    </div>
</div>

{{-- Menu drawer --}}
<aside class="drawer drawer-start" id="menu" role="dialog" aria-modal="true" aria-label="القائمة" hidden>
    <div class="drawer-head">
        <a class="brand" href="{{ $home }}">@if($logo)<img src="{{ $logo }}" alt="{{ $storeName }}">@else<span class="brand-txt">{{ $storeName }}</span>@endif</a>
        <button class="icon-btn" type="button" data-close aria-label="إغلاق القائمة">@include('mawkeb.partials.icon', ['name' => 'close'])</button>
    </div>
    <div class="drawer-body">
        <nav class="menu-list" aria-label="القائمة الرئيسية">
            <a href="{{ $home }}">الرئيسية @include('mawkeb.partials.icon', ['name' => 'back'])</a>
            <a href="{{ $home }}#products">كل المنتجات @include('mawkeb.partials.icon', ['name' => 'back'])</a>
            @foreach($navCats as $c)<a href="{{ $catUrl($c) }}" @if($currentCat === $c['id']) aria-current="page" @endif>{{ $c['label'] }} @include('mawkeb.partials.icon', ['name' => 'back'])</a>@endforeach
            @foreach($headerLinks as $l)<a href="{{ $l->href }}" @if($l->external) target="_blank" rel="noopener" @endif>{{ $l->title }} @include('mawkeb.partials.icon', ['name' => 'back'])</a>@endforeach
        </nav>
        <div class="menu-sub">
            <a href="{{ $favUrl }}">المفضلة</a>
            <a href="{{ $trackUrl }}">تتبّع طلبك</a>
            @foreach($footerLinks as $l)<a href="{{ $l->href }}" @if($l->external) target="_blank" rel="noopener" @endif>{{ $l->title }}</a>@endforeach
            @if($brand['shipping_policy'])<a href="{{ $home }}#policies">التوصيل والدفع</a>@endif
            @if($brand['return_policy'])<a href="{{ $home }}#policies">الاستبدال والاسترجاع</a>@endif
            <a href="{{ $checkoutUrl }}">سلة التسوق</a>
        </div>
    </div>
    <div class="drawer-foot">
        @if($wa)<a class="btn wa block" href="{{ $wa }}" target="_blank" rel="noopener">@include('mawkeb.partials.icon', ['name' => 'whatsapp'])تواصل معنا على واتساب</a>@endif
        @include('mawkeb.store.partials.socials')
    </div>
</aside>

{{-- Cart drawer --}}
@include('mawkeb.store.partials.cart-drawer', ['site' => $site, 'added' => session('cart_added')])
<div class="scrim" id="scrim" hidden></div>
<div class="toast" id="toast" role="status" aria-live="polite" hidden></div>

<main id="main">@yield('content')</main>

<footer class="ftr">
    <div class="wrap ftr-grid">
        <div class="ftr-brand">
            <a class="brand" href="{{ $home }}">@if($logo)<img src="{{ $logo }}" alt="{{ $storeName }}" loading="lazy">@else<span class="brand-txt">{{ $storeName }}</span>@endif</a>
            <p>{{ $brand['about'] ?: ($brand['tagline'] ?: 'تسوّق بأمان، وادفع نقداً عند استلام طلبك.') }}</p>
            @include('mawkeb.store.partials.socials')
        </div>
        @if(count($navCats))
            <details class="ftr-col" open>
                <summary>تسوّق</summary>
                <ul>@foreach(array_slice($navCats, 0, 8) as $c)<li><a href="{{ $catUrl($c) }}">{{ $c['label'] }}</a></li>@endforeach</ul>
            </details>
        @endif
        <details class="ftr-col" open>
            <summary>المساعدة</summary>
            <ul>
                @if($brand['shipping_policy'])<li><a href="{{ $home }}#policies">التوصيل والدفع</a></li>@endif
                @if($brand['return_policy'])<li><a href="{{ $home }}#policies">الاستبدال والاسترجاع</a></li>@endif
                @if($brand['privacy_policy'])<li><a href="{{ $home }}#privacy">سياسة الخصوصية</a></li>@endif
                <li><a href="{{ $trackUrl }}">تتبّع طلبك</a></li>
                <li><a href="{{ $favUrl }}">المفضلة</a></li>
                @foreach($footerLinks as $l)<li><a href="{{ $l->href }}" @if($l->external) target="_blank" rel="noopener" @endif>{{ $l->title }}</a></li>@endforeach
                <li><a href="{{ $checkoutUrl }}">سلة التسوق</a></li>
            </ul>
        </details>
        <details class="ftr-col" open>
            <summary>تواصل معنا</summary>
            <ul>
                @if($wa)<li><a href="{{ $wa }}" target="_blank" rel="noopener">واتساب <span class="num" dir="ltr">{{ $brand['whatsapp'] }}</span></a></li>@endif
                @if($brand['phone'])<li><a href="tel:{{ $brand['phone'] }}">هاتف <span class="num" dir="ltr">{{ $brand['phone'] }}</span></a></li>@endif
                @if($brand['contact_email'])<li><a href="mailto:{{ $brand['contact_email'] }}" dir="ltr">{{ $brand['contact_email'] }}</a></li>@endif
                <li>الدفع نقداً عند الاستلام</li>
                <li>التوصيل عبر موكب</li>
            </ul>
        </details>
    </div>
    <div class="wrap ftr-base">
        <span>© {{ date('Y') }} {{ $storeName }}</span>
        <a href="{{ url('/') }}">متجر مبني على متاجر موكب</a>
    </div>
</footer>

@if($wa)<a class="wa-float" href="{{ $wa }}" target="_blank" rel="noopener" aria-label="راسلنا على واتساب">@include('mawkeb.partials.icon', ['name' => 'whatsapp'])</a>@endif

<script>
(function () {
    var body = document.body, scrim = document.getElementById('scrim'), open = null, opener = null;
    function show(id, trigger) {
        var el = document.getElementById(id); if (!el) return false;
        if (open) hide(true);
        open = el; opener = trigger || document.activeElement;
        el.hidden = false; scrim.hidden = false;
        requestAnimationFrame(function () { el.classList.add('is-open'); scrim.classList.add('is-open'); });
        body.classList.add('locked');
        document.querySelectorAll('[aria-controls="' + id + '"]').forEach(function (b) { b.setAttribute('aria-expanded', 'true'); });
        var f = el.querySelector('input[type=search]') || el.querySelector('[data-close]'); if (f) setTimeout(function () { f.focus(); }, 60);
        return true;
    }
    function hide(instant) {
        if (!open) return;
        var el = open; open = null;
        el.classList.remove('is-open'); scrim.classList.remove('is-open'); body.classList.remove('locked');
        document.querySelectorAll('[aria-controls="' + el.id + '"]').forEach(function (b) { b.setAttribute('aria-expanded', 'false'); });
        var done = function () { if (!el.classList.contains('is-open')) { el.hidden = true; if (!open) scrim.hidden = true; } };
        instant === true ? done() : setTimeout(done, 280);
        if (opener && opener.focus && instant !== true) opener.focus();
    }
    document.querySelectorAll('[data-open]').forEach(function (b) {
        b.addEventListener('click', function (e) { if (show(b.dataset.open, b)) e.preventDefault(); });
    });
    document.addEventListener('click', function (e) { if (e.target.closest('[data-close]') || e.target === scrim) hide(); });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') hide();
        if (e.key === 'Tab' && open) {
            var f = open.querySelectorAll('a[href],button:not([disabled]),input:not([type=hidden])'); if (!f.length) return;
            var first = f[0], last = f[f.length - 1];
            if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
            else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
        }
    });
    var auto = document.querySelector('[data-autoopen]'); if (auto) show(auto.id);

    /* ---- AJAX forms: add to cart, cart steppers, order forms ---- */
    var toastEl = document.getElementById('toast'), toastTimer;
    function toast(msg, ok) {
        toastEl.textContent = msg; toastEl.className = 'toast' + (ok ? ' ok' : ''); toastEl.hidden = false;
        clearTimeout(toastTimer); toastTimer = setTimeout(function () { toastEl.hidden = true; }, 4500);
    }
    function scope(form) { return form.id === 'cart-form' ? (document.getElementById('buy-form') || form) : form; }
    function clearBox(box) {
        box.classList.remove('has-err');
        box.querySelectorAll('.err').forEach(function (e) { e.remove(); });
        box.querySelectorAll('[aria-invalid]').forEach(function (i) { i.removeAttribute('aria-invalid'); i.removeAttribute('aria-describedby'); });
    }
    function clearErrors(form) {
        [form, scope(form)].forEach(function (f) {
            f.querySelectorAll('.has-err').forEach(clearBox);
            f.querySelectorAll('.err').forEach(function (e) { e.remove(); });
            f.querySelectorAll('[data-alert-slot]').forEach(function (a) { a.innerHTML = ''; });
        });
    }
    function showErrors(form, errors) {
        var root = scope(form), first = null, general = [], n = 0;
        Object.keys(errors).forEach(function (key) {
            var msg = [].concat(errors[key])[0];
            var input = root.querySelector('[name="' + key + '"]') || form.querySelector('[name="' + key + '"]');
            var box = input && input.closest('.field, .opt-group');
            if (!box) { general.push(msg); return; }
            clearBox(box); box.classList.add('has-err'); n++;
            var p = document.createElement('p'); p.className = 'err'; p.id = 'err-' + key; p.textContent = msg;
            box.appendChild(p);
            box.querySelectorAll('input:not([type=hidden]),select,textarea').forEach(function (i) { i.setAttribute('aria-invalid', 'true'); i.setAttribute('aria-describedby', p.id); });
            if (!first) first = box;
        });
        var slot = root.querySelector('[data-alert-slot]');
        var summary = general.length ? general.join(' ') : (n > 1 ? 'في ' + n + ' خانات تحتاج تعديل، صحّحها وأعد المحاولة.' : '');
        if (summary && slot) {
            slot.innerHTML = '<div class="alert" role="alert"></div>'; slot.firstChild.textContent = summary;
        } else if (general.length) { toast(general.join(' ')); }
        var target = first || (slot && slot.firstChild);
        if (target) {
            var top = target.getBoundingClientRect().top;
            if (top < 80 || top > window.innerHeight - 120) target.scrollIntoView({behavior: 'smooth', block: 'center'});
            var focusEl = first && first.querySelector('input:not([type=hidden]):not([type=radio]),select,textarea');
            if (focusEl) setTimeout(function () { focusEl.focus({preventScroll: true}); }, 350);
            target.classList.remove('shake'); void target.offsetWidth; target.classList.add('shake');
        }
    }
    document.addEventListener('input', function (e) { var box = e.target.closest && e.target.closest('.has-err'); if (box) clearBox(box); });
    document.addEventListener('change', function (e) { var box = e.target.closest && e.target.closest('.has-err'); if (box) clearBox(box); });
    function replaceCart(html, count) {
        var old = document.getElementById('cart'), wrap = document.createElement('div');
        wrap.innerHTML = html.trim(); var el = wrap.firstElementChild; if (!el) return;
        var wasOpen = open === old;
        el.removeAttribute('data-autoopen');
        if (wasOpen) { el.hidden = false; el.classList.add('is-open'); open = el; }
        old.replaceWith(el);
        document.querySelectorAll('.cart-ico .count').forEach(function (b) { b.textContent = count; b.hidden = !count; });
        document.querySelectorAll('.cart-ico').forEach(function (a) { a.setAttribute('aria-label', 'السلة، ' + count + ' قطعة'); });
        if (!wasOpen) show('cart');
    }
    // Mobile fields take the local number only (05XXXXXXXX): Arabic digits become Western digits,
    // other characters are dropped, and a pasted +970/+972 number is turned into its local form.
    document.addEventListener('input', function (e) {
        var f = e.target.closest && e.target.closest('[data-local-phone]'); if (!f) return;
        var d = f.value.replace(/[٠-٩]/g, function (c) { return '٠١٢٣٤٥٦٧٨٩'.indexOf(c); })
            .replace(/[۰-۹]/g, function (c) { return '۰۱۲۳۴۵۶۷۸۹'.indexOf(c); }).replace(/\D+/g, '');
        var m = d.match(/^(?:00)?97[02](5\d{8})$/);
        if (m) d = '0' + m[1];
        // while an international prefix is being typed, wait for the full number before cutting
        d = d.slice(0, /^(?:00|97)/.test(d) ? 14 : 10);
        if (d !== f.value) f.value = d;
    });
    document.addEventListener('paste', function (e) {
        var f = e.target.closest && e.target.closest('[data-local-phone]'); if (!f || !e.clipboardData) return;
        var t = e.clipboardData.getData('text'); if (!/(?:\+|00)?97[02]/.test(t.replace(/[\s\-]/g, ''))) return;
        e.preventDefault(); f.value = t; f.dispatchEvent(new Event('input', {bubbles: true}));
    });
    // Abandoned checkout: remember name/phone/zone once a valid mobile is typed (merchant follows up).
    document.querySelectorAll('form[data-lead]').forEach(function (form) {
        var timer, last = '';
        var send = function () {
            var phone = (form.querySelector('[name=phone]') || {}).value || '';
            var digits = phone.replace(/[٠-٩]/g, function (d) { return '٠١٢٣٤٥٦٧٨٩'.indexOf(d); }).replace(/\D+/g, '');
            if (!/^05\d{8}$/.test(digits)) return;
            var fd = new FormData();
            fd.append('_token', form.querySelector('[name=_token]').value);
            ['name', 'phone', 'region'].forEach(function (n) { var el = form.querySelector('[name=' + n + ']'); if (el) fd.append(n, el.value); });
            if (form.dataset.leadProduct) { fd.append('product', form.dataset.leadProduct); var q = form.querySelector('[name=qty]'); fd.append('qty', q ? q.value : 1); }
            var sig = Array.from(fd.entries()).filter(function (p) { return p[0] !== '_token'; }).join('|'); if (sig === last) return; last = sig;
            fetch(form.dataset.lead, {method: 'POST', body: fd, credentials: 'same-origin', headers: {'Accept': 'application/json'}}).catch(function () {});
        };
        form.addEventListener('change', function () { clearTimeout(timer); timer = setTimeout(send, 600); });
    });
    document.addEventListener('submit', function (e) {
        var form = e.target, mode = form.dataset && form.dataset.ajax;
        if (!mode || !window.fetch || !window.FormData) return;
        e.preventDefault();
        if (form.dataset.busy) return;
        var btn = e.submitter || form.querySelector('[type=submit]') || document.querySelector('[type=submit][form="' + form.id + '"]');
        var fd; try { fd = new FormData(form, e.submitter); } catch (x) { fd = new FormData(form); if (e.submitter && e.submitter.name) fd.append(e.submitter.name, e.submitter.value); }
        clearErrors(form);
        form.dataset.busy = '1';
        var label = btn ? btn.innerHTML : '';
        if (btn) { btn.classList.add('is-loading'); btn.setAttribute('aria-busy', 'true'); if (mode === 'order') btn.textContent = 'جاري تأكيد طلبك…'; }
        var leaving = false;
        fetch(form.action, {method: 'POST', body: fd, credentials: 'same-origin', headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}})
            .then(function (r) { return r.json().catch(function () { return {}; }).then(function (d) { return {status: r.status, data: d}; }); })
            .then(function (res) {
                var d = res.data || {};
                if (d.token) document.querySelectorAll('input[name=token]').forEach(function (i) { i.value = d.token; });
                if (res.status === 200 && d.redirect) { leaving = true; window.location.href = d.redirect; return; }
                if (res.status === 200 && d.drawer) { replaceCart(d.drawer, d.count || 0); if (d.track) window.mkTrack('AddToCart', d.track); return; }
                if (res.status === 200 && d.message) { var ok = document.createElement('p'); ok.className = 'ok-note'; ok.setAttribute('role', 'status'); ok.textContent = d.message; form.replaceWith(ok); return; }
                if (res.status === 419) { toast('انتهت الجلسة. حدّث الصفحة وحاول مرة أخرى.'); return; }
                if (res.status === 422 && d.errors) { showErrors(form, d.errors); return; }
                if (res.status === 429) { toast('محاولات كثيرة. انتظر دقيقة وحاول مرة أخرى.'); return; }
                toast('صار خطأ غير متوقع. حاول مرة أخرى.');
            })
            .catch(function () { toast('تعذّر الاتصال. تحقق من الإنترنت وحاول مرة أخرى.'); })
            .then(function () {
                if (leaving) return;
                delete form.dataset.busy;
                if (btn) { btn.classList.remove('is-loading'); btn.removeAttribute('aria-busy'); btn.innerHTML = label; }
            });
    });
    // Favourites and recently viewed: kept in this browser only (no account needed).
    var store = @json($code), favKey = 'mk-fav-' + store, recKey = 'mk-recent-' + store;
    var read = function (k) { try { return JSON.parse(localStorage.getItem(k) || '[]').filter(function (x) { return /^\d+$/.test(String(x)); }).map(String); } catch (x) { return []; } };
    var write = function (k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (x) {} };
    function paintFav() {
        var favs = read(favKey);
        document.querySelectorAll('[data-fav]').forEach(function (b) { var on = favs.indexOf(b.dataset.fav) > -1; b.classList.toggle('on', on); b.setAttribute('aria-pressed', on ? 'true' : 'false'); b.setAttribute('aria-label', on ? 'إزالة من المفضلة' : 'أضف إلى المفضلة'); });
        document.querySelectorAll('[data-fav-count]').forEach(function (c) { c.textContent = favs.length; c.hidden = !favs.length; });
    }
    document.addEventListener('click', function (e) {
        var b = e.target.closest('[data-fav]'); if (!b) return;
        e.preventDefault(); e.stopPropagation();
        var favs = read(favKey), i = favs.indexOf(b.dataset.fav);
        if (i > -1) favs.splice(i, 1); else { favs.unshift(b.dataset.fav); toast('أُضيف إلى المفضلة'); }
        write(favKey, favs.slice(0, 60)); paintFav();
    });
    paintFav();
    function loadCards(box, ids, after) {
        if (!ids.length) { after && after(0); return; }
        fetch(box.dataset.src + '?ids=' + ids.join(','), {credentials: 'same-origin'}).then(function (r) { return r.ok ? r.text() : ''; }).then(function (html) {
            var grid = box.querySelector('[data-cards]'); grid.innerHTML = html; paintFav(); after && after(grid.querySelectorAll('.card').length);
        }).catch(function () {});
    }
    var recent = document.querySelector('[data-recent]');
    if (recent) {
        var cur = recent.dataset.current, list = read(recKey).filter(function (x) { return x !== cur; });
        recent.dataset.src = recent.dataset.recent; recent.querySelector('[data-recent-grid]').setAttribute('data-cards', '');
        loadCards(recent, list.slice(0, 8), function (n) { recent.hidden = !n; });
        if (cur) write(recKey, [cur].concat(list).slice(0, 20));
    }
    var favPage = document.querySelector('[data-fav-page]');
    if (favPage) { loadCards(favPage, read(favKey).slice(0, 24), function (n) { favPage.querySelector('[data-fav-empty]').hidden = !!n; }); }
    // header shadow once the page scrolls
    var hdr = document.getElementById('hdr');
    var onScroll = function () { hdr.classList.toggle('scrolled', window.scrollY > 8); };
    window.addEventListener('scroll', onScroll, {passive: true}); onScroll();
    // footer columns start collapsed on phones
    if (matchMedia('(max-width: 767px)').matches) document.querySelectorAll('.ftr-col[open]').forEach(function (d) { d.removeAttribute('open'); });
    // rotating announcement
    var ann = document.querySelector('.announce[data-rotate]');
    if (ann && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
        var spans = ann.querySelectorAll('span'), k = 0;
        setInterval(function () { spans[k].hidden = true; k = (k + 1) % spans.length; spans[k].hidden = false; }, 4000);
    }
})();
</script>
@stack('scripts')
</body>
</html>
