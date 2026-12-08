<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#23211f">
<title>{{ $title ?? 'متاجر موكب' }}</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800;900&display=swap">
<style>
:root{--o:#e8701a;--o2:#c85c0d;--ow:#fdf0e5;--c:#23211f;--ink:#1f1e1c;--ink2:#5a5650;--ink3:#8b867f;--line:#e3e0db;--bad:#b8402b}
*{box-sizing:border-box}body{margin:0;background:#fff;color:var(--ink);font:400 16px/1.65 Tajawal,system-ui,sans-serif}a{color:inherit}
:focus-visible{outline:3px solid rgba(232,112,26,.5);outline-offset:2px;border-radius:6px}
.shell{min-height:100vh;display:grid;grid-template-columns:minmax(0,1fr) minmax(0,520px)}
.side{background:var(--c);color:#e8e3dc;padding:48px clamp(32px,5vw,72px);display:flex;flex-direction:column}
.brand{display:flex;align-items:center;gap:10px;font-weight:900;font-size:21px;color:#fff;text-decoration:none}
.brand i{width:38px;height:38px;border-radius:11px;background:var(--o);color:#fff;display:grid;place-items:center;font-style:normal}
.side h2{font-size:clamp(30px,3.4vw,46px);line-height:1.2;color:#fff;margin:auto 0 18px;font-weight:900;max-width:13em}
.side ul{list-style:none;padding:0;margin:0 0 auto;display:grid;gap:12px;color:#c9c2b8}
.side li{display:flex;gap:10px}.side li::before{content:"";width:8px;height:8px;border-radius:50%;background:var(--o);margin-top:10px;flex:none}
.side small{color:#8f877d;margin-top:32px}
.main{display:flex;flex-direction:column;justify-content:center;padding:40px clamp(24px,4vw,56px)}
.mobile-brand{display:none}
.card{width:100%;max-width:420px;margin:0 auto}
.card h1{font-size:30px;font-weight:900;margin:0 0 6px;line-height:1.25}
.card h1 + p{color:var(--ink2);margin:0 0 24px}
.card label{display:block;font-weight:700;font-size:15px;margin:0 0 6px;color:var(--ink)}
.card input[type=text],.card input[type=email],.card input[type=password],.card input[type=tel],.card input:not([type]){display:block;width:100%;min-height:50px;border:1.5px solid var(--line);border-radius:12px;padding:11px 14px;font:500 16px Tajawal,sans-serif;color:var(--ink);background:#fff;box-shadow:none;margin:0}
.card input:focus{outline:none;border-color:var(--ink)}
.card .mt-4,.card .mt-1,.card .block{margin-top:0}
.card form > div{margin-bottom:16px}
.card .text-sm{font-size:14px}.card .text-gray-500,.card .text-gray-600{color:var(--ink3)}
.card ul.text-sm,.card .text-red-600{color:var(--bad)!important;list-style:none;padding:0;margin:6px 0 0;font-size:14px;font-weight:700}
.card button[type=submit],.card .btn{display:flex;align-items:center;justify-content:center;width:100%;min-height:52px;border:0;border-radius:12px;background:var(--o)!important;color:#fff!important;font:800 17px Tajawal,sans-serif!important;cursor:pointer;text-transform:none!important;letter-spacing:0!important;padding:0 20px!important;margin:0!important}
.card button[type=submit]:hover{background:var(--o2)!important}
.card .flex{display:flex;flex-direction:column-reverse;gap:14px;align-items:stretch!important}
.card .flex a{text-align:center;color:var(--ink2);text-decoration:underline;font-size:15px}
.card .inline-flex{display:inline-flex;align-items:center;gap:8px}
.card input[type=checkbox]{width:18px;height:18px;accent-color:var(--o)}
.alert{border-radius:12px;padding:12px 14px;margin-bottom:18px;font-size:14px;font-weight:700}
.alert.bad{background:#fbe9e5;color:#8a2c1b}
.alert.ok{background:#e6f4ed;color:#155c3d}
.alert.warn{background:#fbf1de;color:#6d470c;font-weight:500}
.switch-link{text-align:center;margin-top:22px;color:var(--ink2);font-size:15px}
.switch-link a{color:var(--o2);font-weight:800;text-decoration:none}
.url-preview{direction:ltr;text-align:left;background:#f7f6f3;border-radius:10px;padding:8px 12px;font-size:14px;color:var(--ink2);margin-top:8px;overflow-wrap:anywhere}
.url-preview b{color:var(--ink)}
.back-home{text-align:center;margin-top:28px;font-size:14px}
.back-home a{color:var(--ink3)}
@media (max-width:860px){
  .shell{grid-template-columns:1fr}
  .side{display:none}
  .main{justify-content:flex-start;padding:24px 20px 40px}
  .mobile-brand{display:flex;margin:0 auto 28px;max-width:420px;width:100%}
  .card h1{font-size:26px}
}
</style>
</head>
<body>
<div class="shell">
    <aside class="side">
        <a class="brand" href="/"><i>م</i>متاجر موكب</a>
        <h2>متجرك الإلكتروني، والتوصيل مع موكب.</h2>
        <ul>
            <li>متجر باسمك ورابطك، مجاناً لتجار موكب</li>
            <li>الزبون يطلب بخطوة وحدة ويدفع عند الاستلام</li>
            <li>رسوم توصيل للضفة والقدس والداخل حسب عنوان الزبون</li>
            <li>كل طلباتك في لوحة وحدة</li>
        </ul>
        <small>خدمة من شركة موكب للتوصيل.</small>
    </aside>
    <main class="main">
        <a class="brand mobile-brand" href="/" style="color:var(--ink)"><i>م</i>متاجر موكب</a>
        <div class="card">{{ $slot }}</div>
        <p class="back-home"><a href="/">العودة إلى الصفحة الرئيسية</a></p>
    </main>
</div>
</body>
</html>
