<x-guest-layout>
    <x-slot name="title">الانضمام إلى فريق متجر | متاجر موكب</x-slot>
    @if(!$inv)
        <h1>الرابط غير صالح</h1>
        <p>هذا الرابط استُخدم من قبل، أو انتهت صلاحيته، أو ألغاه صاحب المتجر. اطلب منه رابط دعوة جديد.</p>
        <a class="btn" href="{{ route('login', ['locale' => 'ar', 'site' => 'default']) }}">تسجيل الدخول</a>
    @elseif(auth()->check())
        <h1>أنت مسجّل دخول بحساب آخر</h1>
        <p>سجّل الخروج أولاً، ثم افتح رابط الدعوة من جديد.</p>
        <form method="post" action="{{ route('logout', ['locale' => 'ar', 'site' => 'default']) }}">@csrf<button type="submit">تسجيل الخروج</button></form>
    @else
        <h1>انضم إلى فريق {{ $inv->site->label }}</h1>
        <p>دعاك صاحب المتجر بصلاحية <b>{{ $roles[$inv->role][0] ?? '' }}</b>: {{ $roles[$inv->role][1] ?? '' }}</p>
        @if($errors->any())<div class="alert bad" role="alert">{{ $errors->first() }}</div>@endif
        <form method="POST" action="{{ route('mawkeb.team.accept', $token) }}" novalidate>
            @csrf
            <div>
                <label for="email">البريد الإلكتروني</label>
                <input id="email" type="email" value="{{ $inv->email }}" dir="ltr" readonly>
            </div>
            <div>
                <label for="name">اسمك</label>
                <input id="name" name="name" value="{{ old('name', $inv->name) }}" autocomplete="name" maxlength="80" required autofocus>
            </div>
            <div>
                <label for="mobile">رقم الجوال <span style="color:var(--ink3);font-weight:500">(اختياري)</span></label>
                <input id="mobile" name="mobile" type="tel" dir="ltr" value="{{ old('mobile') }}" maxlength="20">
            </div>
            <div>
                <label for="password">اختر كلمة مرور</label>
                <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required>
            </div>
            <div>
                <label for="password_confirmation">تأكيد كلمة المرور</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
            </div>
            <button type="submit">الانضمام إلى الفريق</button>
        </form>
    @endif
</x-guest-layout>
