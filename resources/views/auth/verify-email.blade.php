<x-guest-layout>
    <h1 class="text-2xl font-bold mb-3">تأكيد البريد الإلكتروني</h1>
    <p class="mb-4 text-sm text-gray-600">لحماية متجرك، يجب تأكيد البريد الإلكتروني قبل تفعيل إدارة المنتجات والطلبات.</p>
    @if(session('status') === 'mail-unavailable' || in_array(config('mail.default'), ['array', 'log'], true))
        <div class="mb-4 rounded-lg border border-orange-200 bg-orange-50 p-3 text-sm text-gray-800">خدمة إرسال البريد الإلكتروني غير مفعلة في النسخة التجريبية حالياً. يمكنك العودة إلى لوحة التاجر، لكن صلاحيات الإدارة ستظل مقيدة لحين التأكيد.</div>
    @elseif(session('status') === 'verification-link-sent')
        <p class="mb-4 text-sm text-green-700">تم طلب إرسال رابط تأكيد جديد. تحقق من بريدك الإلكتروني.</p>
    @else
        <p class="mb-4 text-sm text-gray-600">افتح رابط التأكيد في بريدك الإلكتروني أو اطلب إرساله مجدداً.</p>
    @endif
    @if(!empty($stagingLink))
        <div class="mb-4 rounded-lg border border-dashed border-orange-400 bg-orange-50 p-3 text-sm text-gray-800" role="note">
            <b>بيئة الاختبار فقط:</b> لأن البريد غير مفعّل بعد، يمكنك تأكيد الحساب من الرابط التالي. هذا الخيار لا يعمل في النسخة الفعلية.
            <div class="mt-3"><a class="inline-block rounded-md bg-orange-600 px-4 py-2 font-bold text-white" href="{{ $stagingLink }}">تأكيد الحساب (اختبار)</a></div>
        </div>
    @endif
    @unless(in_array(config('mail.default'), ['array', 'log'], true))
        <form method="POST" action="{{ airoute('verification.send') }}">@csrf<x-primary-button>إعادة إرسال رابط التأكيد</x-primary-button></form>
    @endunless
    <div class="mt-4"><a href="{{ route('mawkeb.dashboard') }}">العودة إلى لوحة التاجر</a></div>
    <form class="mt-4" method="POST" action="{{ airoute('logout') }}">@csrf<button type="submit">تسجيل الخروج</button></form>
</x-guest-layout>
