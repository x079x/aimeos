@extends('layouts.merchant')
@section('title', 'الفريق والصلاحيات')
@php($me = auth()->id())
@section('settings')
<div class="stack">
    <div class="section-head row">
        <div><h2>الفريق والصلاحيات</h2><p>أضف موظفيك، وكل واحد يرى ويعدّل فقط ما تسمح له به.</p></div>
        <a class="btn" href="#invite">@include('mawkeb.partials.icon', ['name' => 'plus'])إضافة موظف</a>
    </div>
    @include('mawkeb.partials.credentials')

    @if(session('invite_link'))
        <section class="panel invite-ready" role="status">
            <div class="ir-icon">@include('mawkeb.partials.icon', ['name' => 'link'])</div>
            <div class="ir-body">
                <h3>رابط الدعوة جاهز</h3>
                <p class="sub">أرسله إلى <b class="ltr">{{ session('invite_email') }}</b>. يعمل مرة واحدة خلال 7 أيام، ولن يظهر مرة أخرى بعد مغادرة الصفحة.</p>
                <div class="share">
                    <input id="invite-link" value="{{ session('invite_link') }}" readonly dir="ltr">
                    <button class="btn dark" type="button" data-copy="#invite-link">@include('mawkeb.partials.icon', ['name' => 'copy'])نسخ الرابط</button>
                    <a class="btn wa" href="https://wa.me/?text={{ rawurlencode('دعوة للانضمام إلى فريق '.$site->label.' على متاجر موكب: '.session('invite_link')) }}" target="_blank" rel="noopener">@include('mawkeb.partials.icon', ['name' => 'whatsapp'])إرسال عبر واتساب</a>
                </div>
            </div>
        </section>
    @endif

    <section class="panel flush">
        <div class="panel-head pad"><h3>أعضاء الفريق <span class="muted num">({{ count($members) }})</span></h3></div>
        <ul class="members">
            @foreach($members as $m)
                @php($role = $m->mawkeb_role ?: 'owner')
                <li class="member {{ $m->mawkeb_disabled_at ? 'is-off' : '' }}">
                    <span class="avatar lg">{{ mb_substr($m->name ?: $m->email, 0, 1) }}</span>
                    <div class="member-info">
                        <b>{{ $m->name }} @if((int) $m->id === (int) $me)<span class="muted">(أنت)</span>@endif</b>
                        <small class="ltr">{{ $m->email }}</small>
                    </div>
                    @if($role === 'owner')
                        <span class="badge ok">{{ $roles['owner'][0] }}</span>
                    @else
                        <form method="post" action="{{ route('mawkeb.team.update', $m->id) }}" class="member-actions">@csrf @method('PATCH')
                            <label class="sr" for="role-{{ $m->id }}">صلاحية {{ $m->name }}</label>
                            <select id="role-{{ $m->id }}" name="role" onchange="this.form.submit()">
                                @foreach($assignable as $key => [$label])<option value="{{ $key }}" @selected($role === $key)>{{ $label }}</option>@endforeach
                            </select>
                            <button class="btn ghost small" name="reset_password" value="1" type="submit" onclick="return confirm('إنشاء كلمة مرور جديدة لـ {{ $m->name }}؟ سيُسجَّل خروجه من كل الأجهزة.')">كلمة مرور جديدة</button>
                            @if($m->mawkeb_disabled_at)
                                <span class="badge bad">موقوف</span>
                                <button class="btn ghost small" name="status" value="active" type="submit">تفعيل</button>
                            @else
                                <button class="btn ghost small" name="status" value="disabled" type="submit">إيقاف</button>
                            @endif
                        </form>
                        <form method="post" action="{{ route('mawkeb.team.remove', $m->id) }}" onsubmit="return confirm('إزالة {{ $m->name }} من الفريق؟ سيُحذف حسابه ولن يستطيع الدخول.')">@csrf @method('DELETE')
                            <button class="icon-btn danger" type="submit" aria-label="إزالة {{ $m->name }}">@include('mawkeb.partials.icon', ['name' => 'trash'])</button>
                        </form>
                    @endif
                </li>
            @endforeach
        </ul>
    </section>

    @if(count($invites))
        <section class="panel flush">
            <div class="panel-head pad"><h3>دعوات بانتظار القبول</h3></div>
            <ul class="members">
                @foreach($invites as $inv)
                    <li class="member">
                        <span class="avatar lg muted-ava">@include('mawkeb.partials.icon', ['name' => 'link'])</span>
                        <div class="member-info"><b>{{ $inv->name ?: 'موظف جديد' }}</b><small class="ltr">{{ $inv->email }}</small></div>
                        <span class="badge pending">{{ $roles[$inv->role][0] ?? $inv->role }}</span>
                        <span class="muted small hide-sm">تنتهي {{ \Illuminate\Support\Carbon::parse($inv->expires_at)->locale('ar')->diffForHumans() }}</span>
                        <form method="post" action="{{ route('mawkeb.team.revoke', $inv->id) }}">@csrf @method('DELETE')
                            <button class="btn ghost small" type="submit">إلغاء الدعوة</button>
                        </form>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <section class="panel" id="invite">
        <h3>إضافة موظف</h3>
        <p class="sub">أنشئ له حساباً بكلمة مرور وأرسل له بيانات الدخول، أو أرسل له رابطاً يختار منه كلمة مروره بنفسه.</p>
        <form method="post" action="{{ route('mawkeb.team.invite') }}" novalidate>@csrf
            <div class="seg" role="radiogroup" aria-label="طريقة الإضافة">
                <label><input type="radio" name="method" value="account" @checked(old('method', 'account') === 'account')><span>حساب بكلمة مرور</span></label>
                <label><input type="radio" name="method" value="link" @checked(old('method') === 'link')><span>رابط دعوة</span></label>
            </div>
            <div class="row-2">
                <div class="field @error('name') has-err @enderror"><label for="inv-name">اسم الموظف</label><input id="inv-name" name="name" maxlength="80" value="{{ old('name') }}">@error('name')<p class="error">{{ $message }}</p>@enderror</div>
                <div class="field @error('email') has-err @enderror"><label for="inv-email">بريد الدخول</label><input id="inv-email" name="email" type="email" dir="ltr" maxlength="191" value="{{ old('email') }}" required>@error('email')<p class="error">{{ $message }}</p>@enderror<p class="help">يستخدمه الموظف لتسجيل الدخول فقط، لا نرسل له رسائل.</p></div>
            </div>
            <div class="field @error('password') has-err @enderror" data-method="account">
                <label for="inv-pass">كلمة المرور <span class="muted">(اتركها فارغة لننشئ واحدة قوية)</span></label>
                <input id="inv-pass" name="password" type="text" dir="ltr" minlength="8" maxlength="100" autocomplete="new-password">
                @error('password')<p class="error">{{ $message }}</p>@enderror
            </div>
            <fieldset class="field roles @error('role') has-err @enderror">
                <legend class="label">الصلاحية</legend>
                <div class="role-cards">
                    @foreach($assignable as $key => [$label, $desc, $perms])
                        <label class="role-card">
                            <input type="radio" name="role" value="{{ $key }}" @checked(old('role', 'orders') === $key)>
                            <span class="rc-body">
                                <b>{{ $label }}</b>
                                <small>{{ $desc }}</small>
                                <span class="rc-perms">@foreach($permissions as $p => $pl)<i class="{{ in_array($p, $perms, true) ? 'on' : '' }}">{{ $pl }}</i>@endforeach</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('role')<p class="error">{{ $message }}</p>@enderror
            </fieldset>
            <button class="btn" type="submit" data-label-account="إنشاء الحساب" data-label-link="إنشاء رابط الدعوة">إنشاء الحساب</button>
        </form>
    </section>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var radios = document.querySelectorAll('input[name=method]'), pass = document.querySelector('[data-method=account]'), btn = document.querySelector('#invite button[type=submit]');
    function sync() { var m = document.querySelector('input[name=method]:checked').value; pass.hidden = m !== 'account'; btn.textContent = btn.dataset['label' + (m === 'account' ? 'Account' : 'Link')]; }
    radios.forEach(function (r) { r.addEventListener('change', sync); }); sync();
})();
</script>
@endpush
