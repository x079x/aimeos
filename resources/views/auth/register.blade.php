<x-guest-layout>
    <x-slot name="title">أنشئ متجرك | متاجر موكب</x-slot>
    <h1>أنشئ متجرك مجاناً</h1>
    <p>دقيقتان وتصير جاهزاً لاستقبال الطلبات.</p>
    <x-auth-validation-errors :errors="$errors" />
    <form method="POST" action="{{ airoute('register') }}" id="register-form">
        @csrf
        <div>
            <label for="name">اسمك</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" autocomplete="name" maxlength="100" required>
            <x-input-error :messages="$errors->get('name')" />
        </div>
        @if(config('app.shop_multishop') && config('app.shop_registration'))
            <div>
                <label for="store_name">اسم المتجر</label>
                <input id="store_name" type="text" name="store_name" value="{{ old('store_name') }}" maxlength="100" placeholder="كما سيظهر لزبائنك" required>
                <x-input-error :messages="$errors->get('store_name')" />
            </div>
            <div>
                <label for="code">رابط المتجر</label>
                <input id="code" type="text" name="code" dir="ltr" value="{{ old('code') }}" autocomplete="off" minlength="3" maxlength="50" pattern="[a-z0-9]+(?:-[a-z0-9]+)*" placeholder="my-store" required>
                <div class="url-preview">{{ url('/ar') }}/<b id="store-preview">my-store</b></div>
                <p class="text-sm text-gray-500" style="margin:6px 0 0">أحرف إنجليزية صغيرة وأرقام وشرطة (-). لا يمكن تغييره لاحقاً.</p>
                <x-input-error :messages="$errors->get('code')" />
            </div>
        @endif
        <div>
            <label for="email">البريد الإلكتروني</label>
            <input id="email" type="email" name="email" dir="ltr" value="{{ old('email') }}" autocomplete="email" required>
            <x-input-error :messages="$errors->get('email')" />
        </div>
        @if(config('app.shop_multishop') && config('app.shop_registration'))
            <div>
                <label for="mobile">رقم الهاتف (واتساب)</label>
                <input id="mobile" type="tel" name="mobile" dir="ltr" inputmode="tel" value="{{ old('mobile') }}" autocomplete="tel" placeholder="05XXXXXXXX" maxlength="20" required>
                <x-input-error :messages="$errors->get('mobile')" />
            </div>
        @endif
        <div>
            <label for="password">كلمة المرور</label>
            <input id="password" type="password" name="password" autocomplete="new-password" required>
            <p class="text-sm text-gray-500" style="margin:6px 0 0">8 أحرف على الأقل، فيها حروف كبيرة وصغيرة.</p>
            <x-input-error :messages="$errors->get('password')" />
        </div>
        <div>
            <label for="password_confirmation">تأكيد كلمة المرور</label>
            <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required>
        </div>
        <button type="submit" id="register-submit">إنشاء المتجر</button>
    </form>
    <p class="switch-link">عندك متجر؟ <a href="{{ airoute('login') }}">سجّل الدخول</a></p>
    <script>
    (function () {
        var code = document.getElementById('code'), preview = document.getElementById('store-preview'), store = document.getElementById('store_name');
        if (code) {
            var touched = !!code.value;
            var update = function () { code.value = code.value.toLowerCase().replace(/[^a-z0-9-]/g, '').replace(/--+/g, '-'); preview.textContent = code.value || 'my-store'; };
            code.addEventListener('input', function () { touched = true; update(); });
            update();
        }
        document.getElementById('register-form').addEventListener('submit', function () {
            var b = document.getElementById('register-submit'); b.disabled = true; b.textContent = 'جاري إنشاء متجرك…';
        });
    })();
    </script>
</x-guest-layout>
