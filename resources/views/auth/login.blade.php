<x-guest-layout>
    <x-slot name="title">تسجيل الدخول | متاجر موكب</x-slot>
    <h1>أهلاً بعودتك</h1>
    <p>ادخل إلى لوحة تحكم متجرك.</p>
    <x-auth-session-status :status="session('status')" />
    <x-auth-validation-errors :errors="$errors" />
    <form method="POST" action="{{ airoute('login') }}">
        @csrf
        <div>
            <label for="email">البريد الإلكتروني</label>
            <input id="email" type="email" name="email" dir="ltr" value="{{ old('email') }}" autocomplete="email" required autofocus>
        </div>
        <div>
            <label for="password">كلمة المرور</label>
            <input id="password" type="password" name="password" autocomplete="current-password" required>
        </div>
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px">
            <label for="remember_me" class="inline-flex" style="font-weight:500;margin:0"><input id="remember_me" type="checkbox" name="remember"> تذكرني</label>
            @php($mkWa = config('mawkeb.contact_whatsapp'))
            @if($mkWa)<a href="https://wa.me/{{ $mkWa }}?text={{ rawurlencode('مرحباً، نسيت كلمة مرور حسابي على متاجر موكب') }}" target="_blank" rel="noopener" style="font-size:14px;color:var(--ink2)">نسيت كلمة المرور؟</a>@else<span style="font-size:13px;color:var(--ink3)">نسيت كلمة المرور؟ تواصل مع فريق موكب أو صاحب المتجر</span>@endif
        </div>
        <button type="submit">دخول</button>
    </form>
    <p class="switch-link">ما عندك متجر؟ <a href="{{ airoute('register') }}">اطلب متجرك من فريق موكب</a></p>
</x-guest-layout>
