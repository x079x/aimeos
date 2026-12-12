@php
    $wa = config('mawkeb.contact_whatsapp');
    $register = config('mawkeb.public_registration') ? route('register', ['locale' => 'ar', 'site' => 'default'])
        : ($wa ? 'https://wa.me/'.$wa.'?text='.rawurlencode('مرحباً، أريد فتح متجر على متاجر موكب') : route('register', ['locale' => 'ar', 'site' => 'default']));
    $registerExternal = !config('mawkeb.public_registration') && $wa;
    $login = route('login', ['locale' => 'ar', 'site' => 'default']);
    $demoUrl = route('aimeos_home', ['locale' => 'ar', 'site' => config('mawkeb.default_store', 'sadeem')]);
    $ext = $registerExternal ? 'target="_blank" rel="noopener"' : '';
    $icon = fn ($d) => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$d.'</svg>';
    $check = $icon('<path d="m5 12.5 4.2 4.2L19 7"/>');
    $groups = [
        ['البيع', '<path d="M4 9.5V20h16V9.5"/><path d="M3 9.5 5 4h14l2 5.5"/><path d="M9.5 20v-6h5v6"/>', [
            'متجر باسمك ورابطك ولونك وخطك، و5 قوالب جاهزة للبداية',
            'طلب من صفحة المنتج بخطوة وحدة، بدون حساب وبدون بطاقة',
            'مقاسات وألوان مع مخزون لكل مقاس ولون',
            'عروض الكمية، خصم بالكود، وخصم أو توصيل مجاني تلقائي',
            'فلترة بالسعر والمقاس واللون، والمفضلة وآخر ما شاهده الزبون',
        ]],
        ['الطلبات والحماية', '<path d="M12 3.5 19.5 6.5v5.5c0 4.6-3.2 7.6-7.5 8.6-4.3-1-7.5-4-7.5-8.6V6.5z"/><path d="m9 12 2.2 2.2L15.5 10"/>', [
            'كل منطقة توصيل بسعرها: الضفة 20 والقدس 30 والداخل 70 كبداية، وأنت تعدّل',
            'حماية من الطلبات الوهمية: تحقق من الرقم، حظر أرقام، وحد للطلبات بالساعة',
            'تأكيد الطلب مع الزبون على واتساب بضغطة',
            'طلب يدوي لطلبات الواتساب والهاتف، وتعديل الطلب قبل خروجه',
            'صفحة «تتبّع طلبك» للزبون برقم الطلب والجوال',
        ]],
        ['التسويق والإعلانات', '<path d="M4 13.5V10l11-5v14L4 14z"/><path d="M15 9.5c1.7.3 3 1.2 3 2.5s-1.3 2.2-3 2.5"/><path d="M7 14.5 8.5 20h2.5L10 15"/>', [
            'بكسل فيسبوك وتيك توك وجوجل، وحدث الشراء يُحسب مرة وحدة',
            'كتالوج منتجات تلقائي لـ Google Merchant وفيسبوك وإنستغرام',
            'السلات المتروكة مع رسالة متابعة على واتساب',
            '«اشتريه مع» وتوصيات بعد الطلب لرفع قيمة الطلب',
            'جاهز لجوجل: خريطة موقع وبيانات المنتج بنتائج البحث',
        ]],
        ['الإدارة والفريق', '<circle cx="9" cy="8.5" r="3"/><path d="M3.5 19c.6-3 2.9-4.8 5.5-4.8s4.9 1.8 5.5 4.8"/><circle cx="17" cy="9.5" r="2.3"/><path d="M15.8 14.4c2.3-.2 4.2 1.3 4.7 3.8"/>', [
            'فريق بصلاحيات: مدير، طلبات، منتجات، أو مشاهدة فقط',
            'العملاء: مشترياتهم ومرتجعاتهم وملاحظاتك عنهم',
            'تقارير المبيعات والمناطق والمدن ومقارنة بالفترة السابقة',
            'استيراد المنتجات من Excel وتعديل الأسعار بالجملة',
            'تنبيه فوري بكل طلب جديد داخل لوحة التحكم، وطباعة ورقة الطلب',
        ]],
    ];
@endphp
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title>متاجر موكب | متجرك الإلكتروني مجاناً مع توصيل موكب</title>
<meta name="description" content="متجر إلكتروني مجاني لتجار موكب: منتجاتك وطلبات الدفع عند الاستلام في لوحة وحدة، مع حماية من الطلبات الوهمية وأدوات تسويق كاملة. للضفة الغربية والقدس والداخل.">
<link rel="canonical" href="{{ url('/') }}">
<meta property="og:type" content="website">
<meta property="og:title" content="متاجر موكب: متجرك الإلكتروني مجاناً">
<meta property="og:description" content="متجر باسمك، طلبات الدفع عند الاستلام، والتوصيل مع موكب.">
<meta property="og:url" content="{{ url('/') }}">
<meta name="theme-color" content="#23211f">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800;900&display=swap">
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'Organization', 'name' => 'متاجر موكب', 'url' => url('/')], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
<style>
:root{--o:#e8701a;--o2:#c45a0c;--ow:#fdf1e6;--c:#23211f;--c2:#2f2c29;--c3:#5b554e;--ink:#1f1e1c;--ink2:#57534d;--ink3:#8b867f;--line:#e8e5e0;--paper:#f7f6f3}
*{box-sizing:border-box}html{scroll-behavior:smooth}body{margin:0;background:#fff;color:var(--ink);font:400 17px/1.75 Tajawal,system-ui,sans-serif;-webkit-font-smoothing:antialiased}
a{color:inherit;text-decoration:none}img{max-width:100%;display:block}
:focus-visible{outline:3px solid rgba(232,112,26,.55);outline-offset:3px;border-radius:8px}
.sr{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap}
.skip{position:absolute;top:-60px;right:16px;background:var(--c);color:#fff;padding:10px 16px;border-radius:10px;z-index:50}.skip:focus{top:12px}
.wrap{max-width:1200px;margin:0 auto;padding:0 24px}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:9px;min-height:54px;padding:0 26px;border-radius:14px;background:var(--o);color:#fff;font-weight:800;font-size:17px;border:0;transition:background .15s,transform .15s}
.btn:hover{background:var(--o2)}.btn:active{transform:translateY(1px)}
.btn svg{width:20px;height:20px}
.btn.ghost{background:transparent;color:var(--ink);box-shadow:inset 0 0 0 1.5px var(--line)}
.btn.ghost:hover{box-shadow:inset 0 0 0 1.5px var(--ink)}
.btn.light{background:#fff;color:var(--ink)}.btn.light:hover{background:#f3efe9}
.btn.dark{background:var(--c);color:#fff}.btn.dark:hover{background:#000}

/* header */
.top{position:sticky;top:0;z-index:20;background:rgba(255,255,255,.9);backdrop-filter:saturate(1.4) blur(12px);-webkit-backdrop-filter:saturate(1.4) blur(12px);border-bottom:1px solid transparent;transition:border-color .2s}
.top.scrolled{border-bottom-color:var(--line)}
.top .wrap{display:flex;align-items:center;gap:20px;min-height:72px}
.brand{display:flex;align-items:center;gap:10px;font-weight:900;font-size:21px;white-space:nowrap}
.brand i{width:38px;height:38px;border-radius:11px;background:var(--o);color:#fff;display:grid;place-items:center;font-style:normal;font-size:20px}
.top nav{display:flex;gap:24px;margin-inline-start:20px;color:var(--ink2);font-weight:500;font-size:16px}
.top nav a:hover{color:var(--ink)}
.top .act{margin-inline-start:auto;display:flex;gap:10px;align-items:center}
.top .act .btn{min-height:44px;padding:0 18px;font-size:15px;border-radius:11px}

/* hero */
.hero{padding:64px 0 72px;overflow:hidden;background:linear-gradient(180deg,#fff 0,#fff 55%,var(--paper) 100%)}
.hero .wrap{display:grid;grid-template-columns:1.05fr .95fr;gap:56px;align-items:center}
.eyebrow{display:inline-flex;align-items:center;gap:8px;padding:6px 14px 6px 12px;border-radius:999px;background:var(--ow);color:var(--o2);font-weight:700;font-size:14.5px}
.eyebrow b{width:8px;height:8px;border-radius:50%;background:var(--o)}
.hero h1{font-size:clamp(38px,5vw,62px);line-height:1.1;margin:18px 0 0;font-weight:900;letter-spacing:-1.2px}
.hero h1 span{color:var(--o)}
.hero p.lead{font-size:20px;color:var(--ink2);margin:22px 0 0;max-width:31em}
.hero .cta{display:flex;gap:12px;flex-wrap:wrap;margin-top:32px}
.facts{display:flex;flex-wrap:wrap;gap:10px 22px;margin:28px 0 0;padding:0;list-style:none;color:var(--ink2);font-size:15.5px}
.facts li{display:flex;align-items:center;gap:7px}
.facts svg{width:19px;height:19px;color:var(--o)}

/* hero visual: one store, three delivery areas */
.visual{position:relative;aspect-ratio:1/1;max-width:540px;width:100%;justify-self:center;border-radius:32px;background:var(--c);overflow:hidden;box-shadow:0 50px 90px -50px rgba(35,33,31,.7)}
.visual::before{content:"";position:absolute;inset:0;background:radial-gradient(circle at 82% 18%,rgba(232,112,26,.28),transparent 42%),radial-gradient(circle,rgba(255,255,255,.07) 1px,transparent 1.2px) 0 0/22px 22px}
.visual svg.paths{position:absolute;inset:0;width:100%;height:100%}
.visual .p{fill:none;stroke:#8a8178;stroke-width:2;stroke-dasharray:7 9;vector-effect:non-scaling-stroke}
.visual .p.hot{stroke:var(--o);stroke-dasharray:7 9;animation:flow 1.6s linear infinite}
@keyframes flow{to{stroke-dashoffset:-32}}
.node{position:absolute;width:0;height:0}
.node .pin{position:absolute;left:0;top:0;transform:translate(-50%,-50%);width:46px;height:46px;border-radius:50%;display:grid;place-items:center;background:var(--c2);border:2px solid #5b554e}
.node .pin svg{width:22px;height:22px;color:#f3c39d}
.node .lbl{position:absolute;top:0;transform:translateY(-50%);background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.14);border-radius:12px;padding:6px 12px;color:#fff;font-size:14.5px;line-height:1.45;white-space:nowrap}
.node .lbl small{display:block;color:#b9b2a9;font-size:12.5px}
.node.to-left .lbl{right:34px}
.node.to-right .lbl{left:34px}
.node.store .pin{width:64px;height:64px;background:var(--o);border-color:var(--o);box-shadow:0 0 0 10px rgba(232,112,26,.16)}
.node.store .pin svg{width:28px;height:28px;color:#fff}
.node.store .lbl{top:-50px;left:0;right:auto;transform:translate(-50%,-50%);text-align:center}
.order{position:absolute;left:6%;bottom:6%;width:min(250px,58%);background:#fff;border-radius:18px;padding:14px 16px;box-shadow:0 24px 50px -20px rgba(0,0,0,.6)}
.order header{display:flex;align-items:center;justify-content:space-between;gap:8px;font-weight:800;font-size:15px}
.order header span{font-size:11.5px;font-weight:700;color:var(--o2);background:var(--ow);border-radius:999px;padding:2px 9px}
.order ul{list-style:none;margin:10px 0 0;padding:0;display:grid;gap:6px;font-size:13.5px;color:var(--ink2)}
.order li{display:flex;align-items:center;gap:7px}
.order li svg{width:16px;height:16px;color:#15803d;flex:none}
.visual-note{text-align:center;margin-top:14px;color:var(--ink3);font-size:14px}

/* demo band */
.demo-band{background:var(--paper)}
.demo-card{display:grid;grid-template-columns:1.1fr .9fr;gap:40px;align-items:center;background:#fff;border:1px solid var(--line);border-radius:28px;padding:44px}
.demo-card h2{margin-bottom:8px}
.try{list-style:none;margin:0;padding:0;display:grid;gap:12px;counter-reset:t}
.try li{display:grid;grid-template-columns:34px 1fr;gap:12px;align-items:start;font-size:16.5px;color:var(--ink2)}
.try li::before{counter-increment:t;content:counter(t);width:34px;height:34px;border-radius:50%;display:grid;place-items:center;background:var(--ow);color:var(--o2);font-weight:800}
.try li b{color:var(--ink)}
.demo-actions{display:flex;gap:12px;flex-wrap:wrap;margin-top:26px}

/* steps to start */
.steps{display:grid;grid-template-columns:repeat(3,1fr);gap:20px;counter-reset:st}
.step{position:relative;padding:28px 24px;border-radius:20px;border:1px solid var(--line)}
.step::before{counter-increment:st;content:counter(st);display:block;font-size:44px;font-weight:900;line-height:1;color:var(--o);margin-bottom:12px}
.step h3{margin:0 0 6px;font-size:20px}
.step p{margin:0;color:var(--ink2);font-size:16px}

/* route */
.route-sec{background:var(--c);color:#efebe5;padding:88px 0}
.route-sec h2{font-size:clamp(28px,3.6vw,44px);margin:0;line-height:1.25;font-weight:900;color:#fff;max-width:17em}
.route-sec .lead{color:#b9b2a9;margin:14px 0 0;max-width:40em}
.route{position:relative;display:grid;grid-template-columns:repeat(5,1fr);margin-top:52px}
.route::before{content:"";position:absolute;top:27px;inset-inline:10%;height:3px;background:repeating-linear-gradient(to left,var(--c3) 0 12px,transparent 12px 20px)}
.stop{position:relative;text-align:center;padding:0 10px}
.stop .dot{width:56px;height:56px;margin:0 auto 14px;border-radius:50%;background:var(--c2);border:2px solid var(--c3);display:grid;place-items:center;position:relative;z-index:1}
.stop .dot svg{width:26px;height:26px;color:#f3c39d}
.stop.mawkeb .dot{background:var(--o);border-color:var(--o)}.stop.mawkeb .dot svg{color:#fff}
.stop b{display:block;color:#fff;font-size:17px}
.stop span{display:block;color:#a59e95;font-size:14.5px;line-height:1.6;margin-top:4px}

/* sections */
.section{padding:96px 0}
.section h2{font-size:clamp(28px,3.4vw,42px);margin:0 0 10px;font-weight:900;line-height:1.25}
.section .lead{color:var(--ink2);margin:0 0 40px;max-width:42em;font-size:18px}
.head-row{display:flex;justify-content:space-between;align-items:end;gap:20px;flex-wrap:wrap;margin-bottom:32px}
.head-row .lead{margin:0}

/* features */
.groups{display:grid;grid-template-columns:repeat(4,1fr);gap:20px}
.group{border-radius:20px;padding:26px 22px;background:#fff;border:1px solid var(--line)}
.group .ic{width:48px;height:48px;border-radius:14px;background:var(--ow);display:grid;place-items:center}
.group .ic svg{width:26px;height:26px;color:var(--o2)}
.group h3{font-size:20px;margin:16px 0 10px}
.group ul{list-style:none;margin:0;padding:0;display:grid;gap:10px}
.group li{display:flex;gap:9px;color:var(--ink2);font-size:15.5px;line-height:1.6}
.group li svg{width:18px;height:18px;flex:none;color:var(--o);margin-top:4px}

/* free */
.free{background:var(--ow)}
.free .wrap{display:grid;grid-template-columns:1.1fr .9fr;gap:56px;align-items:center}
.free ul{list-style:none;margin:0;padding:0;display:grid;gap:14px}
.free li{display:flex;gap:12px;font-size:17.5px}
.free li svg{width:24px;height:24px;color:var(--o2);flex:none;margin-top:3px}
.price-card{background:#fff;border-radius:26px;padding:34px;border:1px solid #f1dcc9;box-shadow:0 30px 60px -40px rgba(196,90,12,.45)}
.price-card .big{font-size:76px;font-weight:900;line-height:1}
.price-card .big small{font-size:20px;color:var(--ink2);font-weight:700}

/* faq */
.faq-wrap{display:grid;grid-template-columns:.8fr 1.2fr;gap:56px}
.faq details{border-bottom:1px solid var(--line);padding:20px 0}
.faq details:first-child{border-top:1px solid var(--line)}
.faq summary{cursor:pointer;font-weight:800;font-size:18px;list-style:none;display:flex;justify-content:space-between;gap:16px}
.faq summary::-webkit-details-marker{display:none}
.faq summary::after{content:"+";font-size:26px;line-height:1;color:var(--ink3);transition:transform .2s}
.faq details[open] summary::after{transform:rotate(45deg)}
.faq p{color:var(--ink2);margin:10px 0 0}

.final{background:var(--o);color:#fff;text-align:center;padding:84px 0}
.final h2{font-size:clamp(30px,4vw,50px);margin:0;font-weight:900}
.final p{color:#ffe7d4;margin:10px 0 28px;font-size:19px}
.final .cta{display:flex;gap:12px;justify-content:center;flex-wrap:wrap}
.final .btn.ghost{color:#fff;box-shadow:inset 0 0 0 1.5px rgba(255,255,255,.55)}
.final .btn.ghost:hover{box-shadow:inset 0 0 0 1.5px #fff}
footer{background:var(--c);color:#a59e95;font-size:15px;padding:30px 0}
footer .wrap{display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap}
footer nav{display:flex;gap:20px;flex-wrap:wrap}
footer a{color:#e9e4dd}footer a:hover{color:#fff}

@media (max-width:1060px){
  .groups{grid-template-columns:1fr 1fr}
}
@media (max-width:900px){
  .top nav{display:none}
  .top .act .ghost{display:none}
  .hero{padding:36px 0 56px}
  .hero .wrap{grid-template-columns:1fr;gap:48px}
  .hero p.lead{font-size:18px}
  .demo-card{grid-template-columns:1fr;padding:28px 22px;gap:24px}
  .steps{grid-template-columns:1fr}
  .route{grid-template-columns:1fr;gap:24px;margin-top:36px}
  .route::before{top:0;bottom:0;inset-inline:auto;right:27px;width:3px;height:auto;background:repeating-linear-gradient(to bottom,var(--c3) 0 12px,transparent 12px 20px)}
  .stop{display:grid;grid-template-columns:56px 1fr;gap:16px;text-align:right;padding:0}
  .stop .dot{margin:0}
  .groups{grid-template-columns:1fr}
  .free .wrap,.faq-wrap{grid-template-columns:1fr;gap:32px}
  .section{padding:64px 0}
}
@media (max-width:520px){.wrap{padding:0 18px}.hero .cta .btn{width:100%}.node .lbl{font-size:12.5px;padding:4px 9px}.node .lbl small{font-size:11px}.node .pin{width:36px;height:36px}.node.store .pin{width:50px;height:50px}.node.to-left .lbl{right:26px}.node.to-right .lbl{left:26px}.node.store .lbl{top:-40px}.order{display:none}}
@media (prefers-reduced-motion:reduce){html{scroll-behavior:auto}.btn{transition:none}.visual .p.hot{animation:none}}
</style>
</head>
<body>
<a class="skip" href="#main">تخطَّ إلى المحتوى</a>
<header class="top" data-top>
    <div class="wrap">
        <a class="brand" href="/"><i>م</i>متاجر موكب</a>
        <nav aria-label="أقسام الصفحة"><a href="#how">كيف يعمل</a><a href="#features">المزايا</a><a href="#demo">جرّب المنصة</a><a href="#free">مجاناً</a><a href="#faq">أسئلة</a></nav>
        <div class="act">
            @auth
                <a class="btn" href="{{ route('mawkeb.dashboard') }}">لوحة التحكم</a>
            @else
                <a class="btn ghost" href="{{ $login }}">دخول التجار</a>
                <a class="btn" href="{{ $register }}" {!! $ext !!}>اطلب متجرك</a>
            @endauth
        </div>
    </div>
</header>

<main id="main">
<section class="hero">
    <div class="wrap">
        <div>
            <span class="eyebrow"><b></b>مجاني لكل تجار موكب</span>
            <h1>متجرك الإلكتروني جاهز، <span>والتوصيل علينا.</span></h1>
            <p class="lead">متجر باسمك ورابطك يستقبل طلبات الدفع عند الاستلام من الضفة والقدس والداخل، ويحميك من الطلبات الوهمية، ويعطيك كل أدوات البيع والإعلان في لوحة وحدة.</p>
            <div class="cta">
                <a class="btn" href="{{ $register }}" {!! $ext !!}>اطلب متجرك مجاناً</a>
                <a class="btn ghost" href="#demo">جرّب المنصة</a>
            </div>
            <ul class="facts">
                <li>{!! $check !!}بدون اشتراك شهري</li>
                <li>{!! $check !!}الدفع عند الاستلام</li>
                <li>{!! $check !!}عربي بالكامل وبالشيكل</li>
            </ul>
        </div>
        <div>
            <figure class="visual" role="img" aria-label="متجرك يستقبل الطلبات ويوصلها موكب إلى الضفة الغربية والقدس والداخل">
                <svg class="paths" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
                    <path class="p hot" d="M74 26 C 54 22, 32 24, 16 38"/>
                    <path class="p" d="M74 26 C 66 38, 56 48, 44 58"/>
                    <path class="p" d="M74 26 C 90 40, 90 56, 82 68"/>
                </svg>
                <div class="node store" style="left:74%;top:26%"><span class="pin">{!! $icon('<path d="M4 9.5V20h16V9.5"/><path d="M3 9.5 5 4h14l2 5.5"/><path d="M9.5 20v-6h5v6"/>') !!}</span><span class="lbl">متجرك<small>رابط واحد لكل منصاتك</small></span></div>
                <div class="node to-right" style="left:16%;top:38%"><span class="pin">{!! $icon('<path d="M12 21s-6.5-5.6-6.5-11a6.5 6.5 0 0 1 13 0c0 5.4-6.5 11-6.5 11z"/><circle cx="12" cy="10" r="2.4"/>') !!}</span><span class="lbl">الضفة الغربية<small>من 20 ₪</small></span></div>
                <div class="node to-left" style="left:44%;top:58%"><span class="pin">{!! $icon('<path d="M12 21s-6.5-5.6-6.5-11a6.5 6.5 0 0 1 13 0c0 5.4-6.5 11-6.5 11z"/><circle cx="12" cy="10" r="2.4"/>') !!}</span><span class="lbl">القدس<small>من 30 ₪</small></span></div>
                <div class="node to-left" style="left:82%;top:68%"><span class="pin">{!! $icon('<path d="M12 21s-6.5-5.6-6.5-11a6.5 6.5 0 0 1 13 0c0 5.4-6.5 11-6.5 11z"/><circle cx="12" cy="10" r="2.4"/>') !!}</span><span class="lbl">الداخل<small>من 70 ₪</small></span></div>
                <div class="order" aria-hidden="true">
                    <header>طلب جديد<span>الدفع عند الاستلام</span></header>
                    <ul>
                        <li>{!! $check !!}رقم الجوال صحيح</li>
                        <li>{!! $check !!}رسوم التوصيل محسوبة</li>
                        <li>{!! $check !!}الكمية محجوزة من المخزون</li>
                    </ul>
                </div>
            </figure>
            <p class="visual-note">رسوم التوصيل الافتراضية، وكل تاجر يعدّلها لمناطقه.</p>
        </div>
    </div>
</section>

<section class="route-sec" id="how">
    <div class="wrap">
        <h2>كل طلب يمشي في نفس الطريق، وأنت تتابعه من لوحة وحدة.</h2>
        <p class="lead">بدل الرسائل والملاحظات المتفرقة، كل طلب يدخل نظاماً واضحاً من لحظة الضغط على «اطلب الآن» حتى تحصيل المبلغ.</p>
        <div class="route">
            <div class="stop"><span class="dot">{!! $icon('<rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="4"/>') !!}</span><div><b>تشارك الرابط</b><span>في منشوراتك وإعلاناتك وواتساب</span></div></div>
            <div class="stop"><span class="dot">{!! $icon('<path d="M5 8h14l-1 12H6z"/><path d="M9 8V6.5a3 3 0 0 1 6 0V8"/>') !!}</span><div><b>الزبون يطلب</b><span>الاسم والجوال والعنوان، بدون حساب</span></div></div>
            <div class="stop"><span class="dot">{!! $icon('<path d="M6 16.5V11a6 6 0 0 1 12 0v5.5l1.5 2h-15z"/><path d="M10 20.5a2 2 0 0 0 4 0"/>') !!}</span><div><b>يصلك تنبيه فوراً</b><span>تتحقق من الرقم وتأكد الطلب على واتساب</span></div></div>
            <div class="stop mawkeb"><span class="dot">{!! $icon('<path d="M2.5 6.5h11v10h-11zM13.5 10h4l3 3.2v3.3h-7"/><circle cx="6.5" cy="17.5" r="1.8"/><circle cx="17" cy="17.5" r="1.8"/>') !!}</span><div><b>موكب يوصّل</b><span>للضفة الغربية والقدس والداخل</span></div></div>
            <div class="stop mawkeb"><span class="dot">{!! $icon('<rect x="2.5" y="6" width="19" height="12" rx="2"/><circle cx="12" cy="12" r="2.6"/>') !!}</span><div><b>يُحصَّل المبلغ</b><span>نقداً عند الاستلام، وتتابع الحالة من لوحتك</span></div></div>
        </div>
    </div>
</section>

<section class="section" id="features">
    <div class="wrap">
        <h2>كل اللي بتحتاجه لتبيع أونلاين</h2>
        <p class="lead">مصمم لتجار بيبيعوا من السوشال ميديا: سهل من أول يوم، وفيه أدوات المتاجر الكبيرة لما تكبر.</p>
        <div class="groups">
            @foreach($groups as [$title, $svg, $items])
                <article class="group">
                    <span class="ic">{!! $icon($svg) !!}</span>
                    <h3>{{ $title }}</h3>
                    <ul>@foreach($items as $it)<li>{!! $check !!}<span>{{ $it }}</span></li>@endforeach</ul>
                </article>
            @endforeach
        </div>
    </div>
</section>

<section class="section" id="start" style="padding-top:0">
    <div class="wrap">
        <h2>ابدأ بثلاث خطوات</h2>
        <p class="lead">ما في تسجيل معقّد ولا إعدادات تقنية: فريق موكب بجهّزلك كل شي.</p>
        <div class="steps">
            <article class="step"><h3>تواصل مع موكب</h3><p>احكيلنا اسم متجرك ونوع منتجاتك.</p></article>
            <article class="step"><h3>استلم متجرك</h3><p>بنجهّز المتجر بقالب يناسب منتجاتك، وبتستلم بيانات الدخول.</p></article>
            <article class="step"><h3>أضف منتجاتك وشارك الرابط</h3><p>من لوحة التحكم أو من ملف Excel، وابدأ تستقبل الطلبات.</p></article>
        </div>
    </div>
</section>

<section class="section demo-band" id="demo">
    <div class="wrap">
        <div class="demo-card">
            <div>
                <h2>جرّب المنصة قبل ما تبدأ</h2>
                <p class="lead" style="margin:0">متجر {{ config('mawkeb.default_store') === 'sadeem' ? 'سديم' : 'تجريبي' }} مبني بالكامل على متاجر موكب، مفتوح لتشوف تجربة زبونك بنفسك.</p>
                <div class="demo-actions">
                    <a class="btn dark" href="{{ $demoUrl }}">افتح المتجر التجريبي</a>
                </div>
            </div>
            <ol class="try">
                <li><span><b>تصفّح من الجوال</b>: الأقسام والفلترة والبحث.</span></li>
                <li><span><b>افتح أي منتج</b>: المقاسات والألوان وعروض الكمية.</span></li>
                <li><span><b>جرّب الطلب</b>: نموذج واحد بالاسم والجوال والعنوان.</span></li>
            </ol>
        </div>
    </div>
</section>

<section class="section free" id="free">
    <div class="wrap">
        <div>
            <h2>مجاني لكل تجار موكب</h2>
            <p class="lead" style="margin-bottom:26px">ما في اشتراك شهري ولا عمولة على المبيعات. المتجر جزء من خدمة التوصيل اللي بتستخدمها أصلاً.</p>
            <ul>
                <li>{!! $check !!}منتجات وطلبات بلا حدود</li>
                <li>{!! $check !!}فريق عمل بصلاحيات مختلفة</li>
                <li>{!! $check !!}بيانات متجرك وزبائنك خاصة فيك، وبتقدر تصدّرها</li>
                <li>{!! $check !!}فريق موكب بجهّزلك المتجر وحساب الدخول</li>
            </ul>
        </div>
        <div class="price-card">
            <div class="big">0 <small>₪ شهرياً</small></div>
            <p style="color:var(--ink2);margin:14px 0 24px">بتدفع بس رسوم التوصيل المتفق عليها مع موكب، متل العادة.</p>
            <a class="btn" style="width:100%" href="{{ $register }}" {!! $ext !!}>اطلب متجرك الآن</a>
        </div>
    </div>
</section>

<section class="section" id="faq">
    <div class="wrap faq-wrap">
        <div>
            <h2>أسئلة شائعة</h2>
            <p class="lead">ما لقيت جوابك؟ تواصل مع فريق موكب.</p>
        </div>
        <div class="faq">
            <details><summary>كيف بفتح متجري؟</summary><p>فريق موكب بجهّزلك المتجر وحساب الدخول، وبتستلم بيانات الدخول مباشرة. بعدها بتضيف منتجاتك وبتشارك الرابط.</p></details>
            <details><summary>هل بحتاج خبرة تقنية؟</summary><p>لا. بتختار قالب، بتضيف المنتج بالاسم والسعر والصورة، وبتقدر تستورد منتجات كثير مرة وحدة من ملف Excel.</p></details>
            <details><summary>هل الزبون لازم يعمل حساب؟</summary><p>لا. الزبون بكتب اسمه ورقم جواله المحلي وعنوانه بس، وبيدفع نقداً عند الاستلام.</p></details>
            <details><summary>كيف بتحميني من الطلبات الوهمية؟</summary><p>النظام بيتحقق من رقم الجوال، وبيعلّم الطلبات المشبوهة والأرقام اللي رجّعت قبل، وبتقدر تحظر أرقام وتحدد عدد الطلبات من نفس الرقم بالساعة، وتأكد أي طلب على واتساب بضغطة.</p></details>
            <details><summary>هل الطلبات بتنبعت لموكب تلقائياً؟</summary><p>الربط التلقائي مع نظام موكب قيد التجهيز. حالياً بتتابع الطلب من لوحتك وبتسلّمه لموكب متل العادة، وأول ما يكتمل الربط بتنبعت الشحنة من صفحة الطلب.</p></details>
            <details><summary>هل بقدر أستخدم رابط متجري بالإعلانات؟</summary><p>أكيد. الرابط ثابت وسريع على الموبايل، وبتربط بكسل فيسبوك وتيك توك وجوجل، وفي كتالوج منتجات جاهز للإعلانات الديناميكية.</p></details>
        </div>
    </div>
</section>

<section class="final">
    <div class="wrap">
        <h2>جاهز تبيع أونلاين؟</h2>
        <p>اطلب متجرك من موكب، وابدأ تستقبل الطلبات بنفس اليوم.</p>
        <div class="cta">
            <a class="btn light" href="{{ $register }}" {!! $ext !!}>اطلب متجرك مجاناً</a>
            <a class="btn ghost" href="{{ $demoUrl }}">شوف المتجر التجريبي</a>
        </div>
    </div>
</section>
</main>

<footer>
    <div class="wrap">
        <span>© {{ date('Y') }} متاجر موكب. خدمة من شركة موكب للتوصيل.</span>
        <nav aria-label="روابط"><a href="{{ $demoUrl }}">المتجر التجريبي</a><a href="{{ $login }}">دخول التجار</a></nav>
    </div>
</footer>
<script>
(function () {
    var top = document.querySelector('[data-top]');
    var on = function () { top.classList.toggle('scrolled', window.scrollY > 8); };
    on(); window.addEventListener('scroll', on, {passive: true});
})();
</script>
</body>
</html>
