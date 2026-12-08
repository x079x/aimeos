<x-guest-layout>
    <x-slot name="title">تأكيد الحساب | متاجر موكب</x-slot>
    <h1>تأكيد حسابك</h1>
    <p>خطوة أخيرة قبل إدارة منتجاتك وطلباتك.</p>
    @if(!empty($stagingLink))
        <div class="alert warn" role="note">
            <b>بيئة الاختبار فقط:</b> البريد غير مفعّل بعد، لذلك يمكنك تأكيد الحساب من هنا. هذا الخيار لا يظهر في النسخة الفعلية.
        </div>
        <a class="btn" href="{{ $stagingLink }}" style="display:flex;align-items:center;justify-content:center;min-height:52px;border-radius:12px;background:var(--o);color:#fff;font-weight:800;text-decoration:none">تأكيد الحساب</a>
    @elseif(session('status') === 'verification-link-sent')
        <div class="alert ok" role="status">أرسلنا رابط تأكيد جديد إلى بريدك الإلكتروني.</div>
    @elseif(in_array(config('mail.default'), ['array', 'log'], true))
        <div class="alert warn">إرسال البريد غير مفعّل حالياً. تواصل مع فريق موكب لتأكيد حسابك.</div>
    @else
        <div class="alert warn">افتح الرابط الذي أرسلناه إلى بريدك الإلكتروني. لم يصلك؟ اطلب رابطاً جديداً.</div>
    @endif
    @unless(in_array(config('mail.default'), ['array', 'log'], true))
        <form method="POST" action="{{ airoute('verification.send') }}" style="margin-top:16px">@csrf<button type="submit">إرسال رابط جديد</button></form>
    @endunless
    <p class="switch-link"><a href="{{ route('mawkeb.dashboard') }}">لوحة التاجر</a></p>
    <form method="POST" action="{{ airoute('logout') }}" style="text-align:center">@csrf<button type="submit" style="background:none!important;color:var(--ink3)!important;font-size:14px!important;min-height:0;text-decoration:underline;width:auto;display:inline">تسجيل الخروج</button></form>
</x-guest-layout>
