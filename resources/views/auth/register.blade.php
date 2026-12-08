<x-guest-layout>
    <h1 class="text-2xl font-bold mb-2">أنشئ متجرك مجاناً</h1>
    <p class="text-gray-600 mb-4">اختر رابط متجرك وأدخل بيانات حسابك.</p>
    <!-- Validation Errors -->
    <x-auth-validation-errors class="mb-4" :errors="$errors" />

    <form method="POST" action="{{ airoute('register') }}">
        @csrf

        @if(config('app.shop_multishop') && config('app.shop_registration'))
            <div class="mt-4">
                <x-label for="name" :value="'اسم صاحب المتجر'" />
                <x-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name')" autocomplete="name" maxlength="100" required />
                <x-input-error :messages="$errors->get('name')" class="mt-2" />
            </div>
            <div class="mt-4">
                <x-label for="store_name" :value="'اسم المتجر (يظهر للزبائن)'" />
                <x-input id="store_name" class="block mt-1 w-full" type="text" name="store_name" :value="old('store_name')" maxlength="100" required />
                <x-input-error :messages="$errors->get('store_name')" class="mt-2" />
            </div>
            <!-- Code -->
            <div class="mt-4">
                <x-label for="code" :value="'رابط المتجر (بالإنجليزية)'" />
                <x-input id="code" class="block mt-1 w-full" type="text" name="code" dir="ltr" placeholder="my-store" :value="old('code')" autocomplete="off" minlength="3" maxlength="50" pattern="[a-z0-9]+(?:-[a-z0-9]+)*" required />
                <p class="text-sm text-gray-500 mt-2" dir="ltr">{{ url('/ar') }}/<span id="store-preview">my-store</span></p>
                <p class="text-sm text-gray-500">أحرف إنجليزية صغيرة وأرقام وشرطات، من 3 إلى 50 حرفاً.</p>
                <x-input-error :messages="$errors->get('code')" class="mt-2" />
            </div>
        @else
            <!-- Name -->
            <div class="mt-4">
                <x-label for="name" :value="'الاسم'" />
                <x-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name')" autocomplete="name" required autofocus />
                <x-input-error :messages="$errors->get('name')" class="mt-2" />
            </div>
        @endif

        <!-- Email Address -->
        <div class="mt-4">
            <x-label for="email" :value="'البريد الإلكتروني'" />
            <x-input id="email" class="block mt-1 w-full" type="email" name="email" dir="ltr" :value="old('email')" autocomplete="email" required />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        @if(config('app.shop_multishop') && config('app.shop_registration'))
        <!-- Phone -->
        <div class="mt-4">
            <x-label for="mobile" :value="'رقم الهاتف (واتساب)'" />
            <x-input id="mobile" class="block mt-1 w-full" type="tel" name="mobile" dir="ltr" inputmode="tel" :value="old('mobile')" autocomplete="tel" placeholder="05XXXXXXXX" maxlength="20" required />
            <p class="text-sm text-gray-500 mt-1">نتواصل معك عليه بخصوص الشحن والتحصيل.</p>
            <x-input-error :messages="$errors->get('mobile')" class="mt-2" />
        </div>
        @endif

        <!-- Password -->
        <div class="mt-4">
            <x-label for="password" :value="'كلمة المرور'" />
            <x-input id="password" class="block mt-1 w-full"
                type="password"
                name="password"
                autocomplete="new-password"
                required />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Confirm Password -->
        <div class="mt-4">
            <x-label for="password_confirmation" :value="'تأكيد كلمة المرور'" />

            <x-input id="password_confirmation" class="block mt-1 w-full"
                type="password"
                name="password_confirmation"
                autocomplete="new-password"
                required />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end mt-4">
            <a class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500" href="{{ airoute('login') }}">
                {{ 'لديك حساب بالفعل؟' }}
            </a>

            <x-primary-button class="ml-4">
                {{ 'إنشاء المتجر' }}
            </x-primary-button>
        </div>
    </form>
<script>const code=document.getElementById('code');if(code){const preview=document.getElementById('store-preview');const update=()=>{code.value=code.value.toLowerCase();preview.textContent=code.value||'my-store'};code.addEventListener('input',update);update()}</script>
</x-guest-layout>
