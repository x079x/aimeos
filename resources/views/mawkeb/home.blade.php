@php
    $register = config('mawkeb.public_registration') ? route('register', ['locale' => 'ar', 'site' => 'default'])
        : (config('mawkeb.contact_whatsapp') ? 'https://wa.me/'.config('mawkeb.contact_whatsapp').'?text='.rawurlencode('مرحباً، أريد فتح متجر على متاجر موكب') : route('register', ['locale' => 'ar', 'site' => 'default']));
    $login = route('login', ['locale' => 'ar', 'site' => 'default']);
    $demo = route('aimeos_home', ['locale' => 'ar', 'site' => 'default']);
@endphp
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title>متاجر موكب | متجرك الإلكتروني مجاناً مع توصيل موكب</title>
<meta name="description" content="أنشئ متجرك الإلكتروني مجاناً، واستقبل طلبات الدفع عند الاستلام، وخلّي موكب يوصّل ويحصّل عنك. للتجار في الضفة الغربية والقدس والداخل.">
<meta property="og:title" content="متاجر موكب">
<meta property="og:description" content="متجر إلكتروني مجاني لتجار موكب: منتجاتك، طلباتك، والتوصيل مع موكب.">
<meta name="theme-color" content="#23211f">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800;900&display=swap">
<style>
:root{--o:#e8701a;--o2:#c85c0d;--ow:#fdf0e5;--c:#23211f;--c2:#2f2c29;--ink:#1f1e1c;--ink2:#5a5650;--ink3:#8b867f;--line:#e8e5e0;--paper:#f7f6f3}
*{box-sizing:border-box}html{scroll-behavior:smooth}body{margin:0;background:#fff;color:var(--ink);font:400 17px/1.75 Tajawal,system-ui,sans-serif}
a{color:inherit;text-decoration:none}img{max-width:100%;display:block}
:focus-visible{outline:3px solid rgba(232,112,26,.5);outline-offset:3px;border-radius:6px}
.wrap{max-width:1180px;margin:0 auto;padding:0 24px}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:54px;padding:0 26px;border-radius:14px;background:var(--o);color:#fff;font-weight:800;font-size:17px;transition:background .15s}
.btn:hover{background:var(--o2)}
.btn.ghost{background:transparent;color:var(--ink);border:1.5px solid var(--line)}
.btn.ghost:hover{border-color:var(--ink)}
.btn.light{background:#fff;color:var(--ink)}
.top{position:sticky;top:0;z-index:20;background:rgba(255,255,255,.92);backdrop-filter:blur(10px);border-bottom:1px solid var(--line)}
.top .wrap{display:flex;align-items:center;gap:20px;min-height:72px}
.brand{display:flex;align-items:center;gap:10px;font-weight:900;font-size:21px}
.brand i{width:38px;height:38px;border-radius:11px;background:var(--o);color:#fff;display:grid;place-items:center;font-style:normal;font-size:20px}
.top nav{display:flex;gap:22px;margin-inline-start:24px;color:var(--ink2);font-weight:500;font-size:16px}
.top nav a:hover{color:var(--ink)}
.top .act{margin-inline-start:auto;display:flex;gap:10px;align-items:center}
.top .act .btn{min-height:44px;padding:0 18px;font-size:15px;border-radius:11px}
.hero{padding:72px 0 40px;overflow:hidden}
.hero .wrap{display:grid;grid-template-columns:1.1fr .9fr;gap:48px;align-items:center}
.hero h1{font-size:clamp(38px,5.6vw,68px);line-height:1.12;margin:0;font-weight:900;letter-spacing:-1px}
.hero p{font-size:20px;color:var(--ink2);margin:22px 0 0;max-width:30em}
.hero .cta{display:flex;gap:12px;flex-wrap:wrap;margin-top:30px}
.hero small{display:block;margin-top:14px;color:var(--ink3);font-size:15px}
.phone{justify-self:center;width:300px;border-radius:44px;background:var(--c);padding:12px;box-shadow:0 40px 80px -30px rgba(35,33,31,.55)}
.screen{border-radius:34px;overflow:hidden;background:#fff}
.s-bar{display:flex;align-items:center;gap:8px;padding:16px 16px 10px}
.s-bar i{width:28px;height:28px;border-radius:8px;background:#0f766e;color:#fff;display:grid;place-items:center;font-style:normal;font-weight:800;font-size:14px}
.s-bar b{font-size:15px}.s-bar span{margin-inline-start:auto;background:var(--c);color:#fff;border-radius:999px;font-size:11px;padding:3px 10px}
.s-hero{margin:0 12px;border-radius:18px;background:#e6f2f0;padding:18px 16px}
.s-hero b{display:block;font-size:20px;line-height:1.25}.s-hero span{font-size:12px;color:var(--ink2)}
.s-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px;padding:12px}
.s-card .img{aspect-ratio:1;border-radius:12px}
.s-card b{display:block;font-size:12px;margin-top:6px;line-height:1.3}.s-card span{font-size:12px;font-weight:800}
.s-buy{margin:4px 12px 16px;border-radius:12px;background:#0f766e;color:#fff;text-align:center;font-weight:800;font-size:13px;padding:10px}
/* The route: how an order travels */
.route-sec{background:var(--c);color:#efebe5;padding:80px 0;margin-top:56px}
.route-sec h2{font-size:clamp(28px,3.6vw,42px);margin:0;line-height:1.25;font-weight:900;color:#fff;max-width:18em}
.route-sec .lead{color:#b9b2a9;margin:12px 0 0;max-width:38em}
.route{position:relative;display:grid;grid-template-columns:repeat(5,1fr);margin-top:48px}
.route::before{content:"";position:absolute;top:27px;inset-inline:10%;height:3px;background:repeating-linear-gradient(to left,#5b554e 0 12px,transparent 12px 20px)}
.stop{position:relative;text-align:center;padding:0 10px}
.stop .dot{width:56px;height:56px;margin:0 auto 14px;border-radius:50%;background:var(--c2);border:2px solid #5b554e;display:grid;place-items:center;position:relative;z-index:1}
.stop .dot svg{width:26px;height:26px;color:#f3c39d}
.stop.mawkeb .dot{background:var(--o);border-color:var(--o)}.stop.mawkeb .dot svg{color:#fff}
.stop b{display:block;color:#fff;font-size:17px}
.stop span{display:block;color:#a59e95;font-size:14px;line-height:1.6;margin-top:4px}
.section{padding:88px 0}
.section h2{font-size:clamp(28px,3.4vw,40px);margin:0 0 10px;font-weight:900;line-height:1.25}
.section .lead{color:var(--ink2);margin:0 0 40px;max-width:40em}
.feats{display:grid;grid-template-columns:repeat(3,1fr);gap:0;border-top:1px solid var(--line)}
.feat{padding:28px 0 28px 28px;border-bottom:1px solid var(--line)}
.feat:nth-child(3n+2),.feat:nth-child(3n+3){padding-inline-start:28px;border-inline-start:1px solid var(--line)}
.feat svg{width:28px;height:28px;color:var(--o)}
.feat h3{margin:14px 0 6px;font-size:19px}
.feat p{margin:0;color:var(--ink2);font-size:16px}
.free{background:var(--ow)}
.free .wrap{display:grid;grid-template-columns:1fr 1fr;gap:48px;align-items:center}
.free ul{list-style:none;margin:0;padding:0;display:grid;gap:14px}
.free li{display:flex;gap:12px;font-size:17px}
.free li svg{width:24px;height:24px;color:var(--o2);flex:none;margin-top:3px}
.price-card{background:#fff;border-radius:24px;padding:32px;border:1px solid #f1dcc9}
.price-card .big{font-size:64px;font-weight:900;line-height:1}
.price-card .big small{font-size:20px;color:var(--ink2);font-weight:700}
.faq{max-width:820px}
.faq details{border-bottom:1px solid var(--line);padding:20px 0}
.faq summary{cursor:pointer;font-weight:800;font-size:18px;list-style:none;display:flex;justify-content:space-between;gap:16px}
.faq summary::after{content:"+";font-size:26px;line-height:1;color:var(--ink3)}
.faq details[open] summary::after{content:"−"}
.faq p{color:var(--ink2);margin:10px 0 0}
.final{background:var(--o);color:#fff;text-align:center;padding:72px 0}
.final h2{font-size:clamp(30px,4vw,48px);margin:0;font-weight:900}
.final p{color:#ffe7d4;margin:10px 0 26px}
footer{background:var(--c);color:#a59e95;font-size:15px;padding:28px 0}
footer .wrap{display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap}
footer a{color:#e9e4dd}
@media (max-width:900px){
  .top nav{display:none}
  .top .act .ghost{display:none}
  .hero{padding:40px 0 20px}
  .hero .wrap{grid-template-columns:1fr;gap:36px}
  .hero p{font-size:18px}
  .phone{width:270px}
  .route{grid-template-columns:1fr;gap:22px;margin-top:32px}
  .route::before{top:0;bottom:0;inset-inline:auto;right:27px;width:3px;height:auto;background:repeating-linear-gradient(to bottom,#5b554e 0 12px,transparent 12px 20px)}
  .stop{display:grid;grid-template-columns:56px 1fr;gap:16px;text-align:right;padding:0}
  .stop .dot{margin:0}
  .feats{grid-template-columns:1fr}
  .feat,.feat:nth-child(3n+2),.feat:nth-child(3n+3){padding:22px 0;border-inline-start:0}
  .free .wrap{grid-template-columns:1fr}
  .section{padding:60px 0}
}
@media (prefers-reduced-motion:reduce){html{scroll-behavior:auto}}
</style>
</head>
<body>
<header class="top">
    <div class="wrap">
        <a class="brand" href="/"><i>م</i>متاجر موكب</a>
        <nav aria-label="أقسام الصفحة"><a href="#how">كيف يعمل</a><a href="#features">المزايا</a><a href="#free">مجاناً لتجار موكب</a><a href="#faq">أسئلة</a></nav>
        <div class="act">
            @auth
                <a class="btn" href="{{ route('mawkeb.dashboard') }}">لوحة التحكم</a>
            @else
                <a class="btn ghost" href="{{ $login }}">تسجيل الدخول</a>
                <a class="btn" href="{{ $register }}">اطلب متجرك</a>
            @endauth
        </div>
    </div>
</header>

<main>
<section class="hero">
    <div class="wrap">
        <div>
            <h1>من منشور على إنستغرام إلى طلب جاهز للتوصيل.</h1>
            <p>متجر إلكتروني باسمك ورابطك، يستقبل طلبات الدفع عند الاستلام من الضفة والقدس والداخل. وموكب يوصّل ويحصّل عنك.</p>
            <div class="cta">
                <a class="btn" href="{{ $register }}">اطلب متجرك مجاناً</a>
                <a class="btn ghost" href="{{ $demo }}">شاهد متجراً تجريبياً</a>
            </div>
            <small>لا اشتراك شهري ولا بطاقة بنكية. يكفي حساب عند موكب.</small>
        </div>
        <div class="phone" aria-hidden="true">
            <div class="screen">
                <div class="s-bar"><i>ل</i><b>لمسة بيت</b><span>السلة 2</span></div>
                <div class="s-hero"><b>ديكورات بيت بلمسة يدوية</b><span>الدفع عند الاستلام، التوصيل مع موكب</span></div>
                <div class="s-grid">
                    <div class="s-card"><div class="img" style="background:linear-gradient(135deg,#f1d9c4,#e3b48c)"></div><b>مزهرية فخار</b><span>75 ₪</span></div>
                    <div class="s-card"><div class="img" style="background:linear-gradient(135deg,#d6e6e3,#9cc6bf)"></div><b>شمعة معطّرة</b><span>35 ₪</span></div>
                    <div class="s-card"><div class="img" style="background:linear-gradient(135deg,#ece6da,#cfc2a8)"></div><b>سلة قش</b><span>60 ₪</span></div>
                    <div class="s-card"><div class="img" style="background:linear-gradient(135deg,#e9dde6,#c9a8bf)"></div><b>وسادة مطرزة</b><span>90 ₪</span></div>
                </div>
                <div class="s-buy">اطلب الآن</div>
            </div>
        </div>
    </div>
</section>

<section class="route-sec" id="how">
    <div class="wrap">
        <h2>كل طلب يمشي في نفس الطريق، وأنت تتابعه من لوحة وحدة.</h2>
        <p class="lead">بدل الرسائل والملاحظات المتفرقة، كل طلب يدخل نظاماً واضحاً من لحظة الضغط على «اطلب الآن» حتى تحصيل المبلغ.</p>
        <div class="route">
            <div class="stop"><span class="dot"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="4"/></svg></span><div><b>تشارك الرابط</b><span>في منشوراتك وإعلاناتك وواتساب</span></div></div>
            <div class="stop"><span class="dot"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 8h14l-1 12H6z"/><path d="M9 8V6.5a3 3 0 0 1 6 0V8"/></svg></span><div><b>الزبون يطلب</b><span>صفحة واحدة: الاسم والهاتف والعنوان</span></div></div>
            <div class="stop"><span class="dot"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11.5 12 4l9 7.5"/><path d="M5.5 10v9.5h13V10"/></svg></span><div><b>يصلك فوراً</b><span>في لوحتك مع رسوم التوصيل ومبلغ التحصيل</span></div></div>
            <div class="stop mawkeb"><span class="dot"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2.5 6.5h11v10h-11zM13.5 10h4l3 3.2v3.3h-7"/><circle cx="6.5" cy="17.5" r="1.8"/><circle cx="17" cy="17.5" r="1.8"/></svg></span><div><b>موكب يوصّل</b><span>إلى الضفة الغربية والقدس والداخل</span></div></div>
            <div class="stop mawkeb"><span class="dot"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2.5" y="6" width="19" height="12" rx="2"/><circle cx="12" cy="12" r="2.6"/></svg></span><div><b>يُحصَّل المبلغ</b><span>نقداً عند الاستلام، وتتابع الحالة من لوحتك</span></div></div>
        </div>
    </div>
</section>

<section class="section" id="features">
    <div class="wrap">
        <h2>كل ما يحتاجه متجرك، بدون تعقيد</h2>
        <p class="lead">صُمم لتجار يبيعون عبر السوشال ميديا ولا يريدون التعامل مع أنظمة تقنية معقدة.</p>
        <div class="feats">
            <div class="feat"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 9.5V20h16V9.5"/><path d="M3 9.5 5 4h14l2 5.5"/></svg><h3>متجر باسمك ولونك</h3><p>شعارك، لونك، صورة غلاف، وروابط حساباتك، بدون أي برمجة.</p></div>
            <div class="feat"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5 9.2 16.7 19 7"/></svg><h3>شراء بخطوة وحدة</h3><p>صفحة طلب مصممة للموبايل، بدون حساب وبدون بطاقة. الدفع عند الاستلام.</p></div>
            <div class="feat"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2.5 6.5h11v10h-11zM13.5 10h4l3 3.2v3.3h-7"/></svg><h3>رسوم توصيل لكل منطقة</h3><p>حدّد رسوم الضفة والقدس والداخل، ويرى الزبون الرسوم الصحيحة لعنوانه.</p></div>
            <div class="feat"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 4h2.5l2.2 11h10.8L21 7.5H6.4"/></svg><h3>إدارة الطلبات</h3><p>جديد، قيد التجهيز، تم الإرسال، تم التسليم. بحث بالاسم والهاتف وتصدير Excel.</p></div>
            <div class="feat"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3.5 7.5 12 3l8.5 4.5v9L12 21l-8.5-4.5z"/></svg><h3>مخزون يتحدث لوحده</h3><p>الكمية تنقص مع كل طلب، وتنبيه عند اقتراب نفاد المنتج.</p></div>
            <div class="feat"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20l1.3-4A8 8 0 1 1 8.5 19z"/></svg><h3>واتساب في كل مكان</h3><p>زر واتساب في المتجر، وتواصل مع الزبون من صفحة الطلب بضغطة.</p></div>
        </div>
    </div>
</section>

<section class="section free" id="free">
    <div class="wrap">
        <div>
            <h2>مجاني لكل تجار موكب</h2>
            <p class="lead" style="margin-bottom:24px">ما في اشتراك شهري. المتجر جزء من خدمة التوصيل اللي بتستخدمها أصلاً.</p>
            <ul>
                <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.2 4.2L19 7"/></svg>منتجات وطلبات بلا حدود</li>
                <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.2 4.2L19 7"/></svg>واجهة عربية كاملة والعملة بالشيكل</li>
                <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.2 4.2L19 7"/></svg>بيانات متجرك وزبائنك خاصة بك وحدك</li>
                <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.2 4.2L19 7"/></svg>ربط الطلبات مباشرة بحسابك عند موكب، قريباً</li>
            </ul>
        </div>
        <div class="price-card">
            <div class="big">0 <small>₪ شهرياً</small></div>
            <p style="color:var(--ink2);margin:14px 0 22px">تدفع فقط رسوم التوصيل المتفق عليها مع موكب، كالمعتاد.</p>
            <a class="btn" style="width:100%" href="{{ $register }}">اطلب متجرك الآن</a>
        </div>
    </div>
</section>

<section class="section" id="faq">
    <div class="wrap faq">
        <h2>أسئلة شائعة</h2>
        <details><summary>هل أحتاج خبرة تقنية؟</summary><p>لا. تسجّل، تضيف منتجاتك بالاسم والسعر والصورة، تحدد رسوم التوصيل، وتشارك الرابط.</p></details>
        <details><summary>هل الزبون مضطر يعمل حساب؟</summary><p>لا. الزبون يكتب اسمه ورقم هاتفه وعنوانه فقط، ويدفع نقداً عند الاستلام.</p></details>
        <details><summary>لوين بيوصل التوصيل؟</summary><p>الضفة الغربية والقدس والداخل، حسب المناطق اللي بتفعّلها في متجرك ورسومها.</p></details>
        <details><summary>هل الطلبات بتنبعت لموكب تلقائياً؟</summary><p>الربط التلقائي مع نظام موكب قيد التجهيز. حالياً تجهّز الشحنة من صفحة الطلب، وأول ما يكتمل الربط ستُرسل تلقائياً.</p></details>
        <details><summary>هل بقدر أستخدم رابط متجري بالإعلانات؟</summary><p>أكيد. الرابط ثابت وصفحاته سريعة على الموبايل ومهيأة للمشاركة.</p></details>
    </div>
</section>

<section class="final">
    <div class="wrap">
        <h2>متجرك جاهز خلال دقائق</h2>
        <p>سجّل الآن وابدأ باستقبال الطلبات اليوم.</p>
        <a class="btn light" href="{{ $register }}">اطلب متجرك مجاناً</a>
    </div>
</section>
</main>

<footer>
    <div class="wrap">
        <span>© {{ date('Y') }} متاجر موكب. خدمة من شركة موكب للتوصيل.</span>
        <span><a href="{{ $login }}">دخول التجار</a></span>
    </div>
</footer>
</body>
</html>
