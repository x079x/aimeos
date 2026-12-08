@extends('layouts.merchant')
@section('title', 'حسابي')
@php
    $device = function (?string $ua) {
        $ua = (string) $ua;
        $os = str_contains($ua, 'iPhone') ? 'iPhone' : (str_contains($ua, 'Android') ? 'Android' : (str_contains($ua, 'Windows') ? 'Windows' : (str_contains($ua, 'Mac OS') ? 'Mac' : 'جهاز آخر')));
        $br = str_contains($ua, 'Edg/') ? 'Edge' : (str_contains($ua, 'Chrome') ? 'Chrome' : (str_contains($ua, 'Firefox') ? 'Firefox' : (str_contains($ua, 'Safari') ? 'Safari' : 'متصفح')));
        return $br.' · '.$os;
    };
@endphp
@section('settings')
<div class="stack">
    <div class="section-head"><h2>حسابي</h2><p>بياناتك الشخصية وأمان حسابك.</p></div>

    <section class="panel">
        <div class="profile-head">
            <span class="avatar xl">{{ mb_substr($user->name ?: 'م', 0, 1) }}</span>
            <div><b>{{ $user->name }}</b><small class="ltr">{{ $user->email }}</small><span class="badge {{ $user->mawkeb_role ? 'info' : 'ok' }}">{{ $user->superuser ? 'مدير المنصة' : $roleLabel }}</span></div>
        </div>
        <form method="post" action="{{ route('mawkeb.account.profile') }}" novalidate>@csrf @method('PATCH')
            <div class="row-2">
                <div class="field @error('name') has-err @enderror"><label for="name">الاسم</label><input id="name" name="name" maxlength="80" value="{{ old('name', $user->name) }}" required>@error('name')<p class="error">{{ $message }}</p>@enderror</div>
                <div class="field @error('mobile') has-err @enderror"><label for="mobile">رقم الجوال</label><input id="mobile" name="mobile" type="tel" dir="ltr" maxlength="20" value="{{ old('mobile', $user->mobile) }}">@error('mobile')<p class="error">{{ $message }}</p>@enderror</div>
            </div>
            <div class="field"><label for="email">البريد الإلكتروني</label><input id="email" value="{{ $user->email }}" dir="ltr" readonly><p class="help">لتغيير البريد تواصل مع دعم متاجر موكب.</p></div>
            <button class="btn" type="submit">حفظ البيانات</button>
        </form>
    </section>

    <section class="panel" id="security">
        <h3>@include('mawkeb.partials.icon', ['name' => 'lock'])كلمة المرور</h3>
        <p class="sub">بعد التغيير نسجّل خروجك من كل الأجهزة الأخرى.</p>
        <form method="post" action="{{ route('mawkeb.account.password') }}" novalidate>@csrf @method('PUT')
            <div class="field @if($errors->password->has('current_password')) has-err @endif">
                <label for="current_password">كلمة المرور الحالية</label>
                <div class="pw"><input id="current_password" name="current_password" type="password" autocomplete="current-password" required><button type="button" class="pw-toggle" aria-label="إظهار كلمة المرور">إظهار</button></div>
                @if($errors->password->has('current_password'))<p class="error">{{ $errors->password->first('current_password') }}</p>@endif
            </div>
            <div class="row-2">
                <div class="field @if($errors->password->has('password')) has-err @endif">
                    <label for="password">كلمة المرور الجديدة</label>
                    <div class="pw"><input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required><button type="button" class="pw-toggle" aria-label="إظهار كلمة المرور">إظهار</button></div>
                    <div class="pw-meter" aria-hidden="true"><i></i></div>
                    @if($errors->password->has('password'))<p class="error">{{ $errors->password->first('password') }}</p>@else<p class="help">8 أحرف على الأقل.</p>@endif
                </div>
                <div class="field">
                    <label for="password_confirmation">تأكيد كلمة المرور الجديدة</label>
                    <div class="pw"><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required><button type="button" class="pw-toggle" aria-label="إظهار كلمة المرور">إظهار</button></div>
                </div>
            </div>
            <button class="btn dark" type="submit">تغيير كلمة المرور</button>
        </form>
    </section>

    <section class="panel flush" id="sessions">
        <div class="panel-head pad"><div><h3>@include('mawkeb.partials.icon', ['name' => 'device'])الأجهزة المسجّلة</h3><p class="sub" style="margin:0">الأجهزة التي دخلت منها إلى حسابك مؤخراً.</p></div></div>
        @if(count($sessions))
            <ul class="members">
                @foreach($sessions as $s)
                    <li class="member">
                        <span class="avatar lg muted-ava">@include('mawkeb.partials.icon', ['name' => 'device'])</span>
                        <div class="member-info"><b>{{ $device($s->user_agent) }}</b><small><span class="ltr">{{ $s->ip_address }}</span> · {{ \Illuminate\Support\Carbon::createFromTimestamp($s->last_activity)->locale('ar')->diffForHumans() }}</small></div>
                        @if($s->id === $currentSession)<span class="badge ok">هذا الجهاز</span>@endif
                    </li>
                @endforeach
            </ul>
        @endif
        <form method="post" action="{{ route('mawkeb.account.sessions') }}" class="pad sessions-form" novalidate>@csrf
            <div class="field @if($errors->sessions->any()) has-err @endif" style="margin:0;flex:1">
                <label for="sess-pw">لتسجيل الخروج من كل الأجهزة الأخرى، اكتب كلمة المرور</label>
                <input id="sess-pw" name="current_password" type="password" autocomplete="current-password">
                @if($errors->sessions->any())<p class="error">{{ $errors->sessions->first() }}</p>@endif
            </div>
            <button class="btn ghost" type="submit">تسجيل الخروج من الأجهزة الأخرى</button>
        </form>
    </section>
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.pw-toggle').forEach(function (b) {
    b.addEventListener('click', function () { var i = b.previousElementSibling, show = i.type === 'password'; i.type = show ? 'text' : 'password'; b.textContent = show ? 'إخفاء' : 'إظهار'; });
});
var pw = document.getElementById('password'), meter = document.querySelector('.pw-meter i');
if (pw && meter) pw.addEventListener('input', function () {
    var v = pw.value, s = 0; if (v.length >= 8) s++; if (v.length >= 12) s++; if (/[A-Z]/.test(v) && /[a-z]/.test(v)) s++; if (/[0-9]/.test(v)) s++; if (/[^A-Za-z0-9]/.test(v)) s++;
    meter.style.width = (v ? Math.max(12, s * 20) : 0) + '%'; meter.dataset.level = s < 2 ? 'weak' : (s < 4 ? 'ok' : 'strong');
});
</script>
@endpush
