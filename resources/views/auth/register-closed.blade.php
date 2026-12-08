@php($wa = config('mawkeb.contact_whatsapp'))
<x-guest-layout>
    <x-slot name="title">اطلب متجرك | متاجر موكب</x-slot>
    <h1>متجرك يجهّزه فريق موكب</h1>
    <p>متاجر موكب مجانية لتجار موكب. تواصل معنا ونجهّز لك متجرك وحساب الدخول، ثم نرسل لك بيانات الدخول مباشرة.</p>
    @if($wa)
        <a class="btn" href="https://wa.me/{{ $wa }}?text={{ rawurlencode('مرحباً، أريد فتح متجر على متاجر موكب') }}" target="_blank" rel="noopener">تواصل معنا على واتساب</a>
    @endif
    <p class="switch-link">عندك حساب؟ <a href="{{ airoute('login') }}">تسجيل الدخول</a></p>
</x-guest-layout>
