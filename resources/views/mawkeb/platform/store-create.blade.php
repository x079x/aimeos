@extends('layouts.merchant')
@section('title', 'متجر جديد')
@section('content')
<a class="back" href="{{ route('mawkeb.platform.stores') }}">@include('mawkeb.partials.icon', ['name' => 'arrow'])المتاجر</a>
@include('mawkeb.platform.nav', ['title' => 'متجر جديد', 'subtitle' => 'ننشئ المتجر وحساب صاحبه، وتعطيه بيانات الدخول بنفسك.', 'noErrors' => true])
@if($errors->any())<div class="notice bad" role="alert"><span><b>لم يتم الإنشاء.</b>راجع الحقول المظللة بالأحمر.</span></div>@endif
<form method="post" action="{{ route('mawkeb.platform.stores.store') }}" class="stack" style="max-width:820px" novalidate>@csrf
    <section class="panel">
        <h3>@include('mawkeb.partials.icon', ['name' => 'store'])المتجر</h3>
        <div class="row-2">
            <div class="field @error('store_name') has-err @enderror"><label for="store_name">اسم المتجر</label><input id="store_name" name="store_name" maxlength="100" value="{{ old('store_name') }}" required>@error('store_name')<p class="error">{{ $message }}</p>@enderror</div>
            <div class="field @error('code') has-err @enderror">
                <label for="code">رابط المتجر</label>
                <div class="prefix-input"><span>/ar/</span><input id="code" name="code" maxlength="50" value="{{ old('code') }}" placeholder="my-store" required></div>
                @error('code')<p class="error">{{ $message }}</p>@else<p class="help">إنجليزي صغير وأرقام وشرطة. لا يمكن تغييره لاحقاً.</p>@enderror
            </div>
        </div>
    </section>
    <section class="panel">
        <h3>@include('mawkeb.partials.icon', ['name' => 'user'])صاحب المتجر</h3>
        <div class="row-2">
            <div class="field @error('name') has-err @enderror"><label for="name">الاسم</label><input id="name" name="name" maxlength="80" value="{{ old('name') }}" required>@error('name')<p class="error">{{ $message }}</p>@enderror</div>
            <div class="field @error('mobile') has-err @enderror"><label for="mobile">الجوال <span class="muted">(اختياري)</span></label><input id="mobile" name="mobile" type="tel" dir="ltr" maxlength="20" value="{{ old('mobile') }}">@error('mobile')<p class="error">{{ $message }}</p>@enderror</div>
        </div>
        <div class="row-2">
            <div class="field @error('email') has-err @enderror" style="margin-bottom:0"><label for="email">بريد الدخول</label><input id="email" name="email" type="email" dir="ltr" maxlength="191" value="{{ old('email') }}" required>@error('email')<p class="error">{{ $message }}</p>@else<p class="help">للدخول فقط، لا نرسل له رسائل.</p>@enderror</div>
            <div class="field @error('password') has-err @enderror" style="margin-bottom:0"><label for="password">كلمة المرور <span class="muted">(فارغة = ننشئ واحدة)</span></label><input id="password" name="password" type="text" dir="ltr" minlength="8" maxlength="100" autocomplete="new-password">@error('password')<p class="error">{{ $message }}</p>@enderror</div>
        </div>
    </section>
    <section class="panel">
        <h3>@include('mawkeb.partials.icon', ['name' => 'brush'])قالب البداية</h3>
        <p class="sub">ألوان وخط وترتيب الصفحة وأقسام جاهزة وصفحة «الأسئلة الشائعة». لا نضيف منتجات، والتاجر يغيّر كل شيء لاحقاً.</p>
        <div class="tpl-grid" role="radiogroup" aria-label="قالب البداية">
            @foreach(\App\Support\StoreTemplates::TEMPLATES as $tk => $tpl)
                <label class="tpl"><input type="radio" name="template" value="{{ $tk }}" @checked(old('template', 'fashion') === $tk)>
                    <span class="tpl-swatch" style="background:{{ $tpl['brand']['primary'] ?? '#d9d4cc' }}"></span>
                    <b>{{ $tpl['label'] }}</b><small>{{ $tpl['hint'] }}</small></label>
            @endforeach
        </div>
    </section>
    <div class="savebar"><span class="muted">يحتاج الإنشاء بضع ثوانٍ.</span><button class="btn" type="submit">إنشاء المتجر والحساب</button></div>
</form>
@endsection
@push('scripts')
<script>
(function () {
    var name = document.getElementById('store_name'), code = document.getElementById('code'), touched = !!code.value;
    code.addEventListener('input', function () { touched = true; code.value = code.value.toLowerCase().replace(/[^a-z0-9-]/g, ''); });
    name.addEventListener('input', function () { if (!touched) code.value = name.value.toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, ''); });
    var form = code.closest('form'); form.addEventListener('submit', function () { var b = form.querySelector('[type=submit]'); b.disabled = true; b.textContent = 'جاري الإنشاء…'; });
})();
</script>
@endpush
