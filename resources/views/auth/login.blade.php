<x-guest-layout>
    <h1 class="text-2xl font-bold mb-2">تسجيل الدخول</h1>
    <p class="text-gray-600 mb-4">أهلاً بعودتك إلى متاجر موكب.</p>
    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <!-- Validation Errors -->
    <x-auth-validation-errors class="mb-4" :errors="$errors" />

    <form method="POST" action="{{ airoute('login') }}">
        @csrf

        <!-- Email Address -->
        <div class="mt-4">
            <x-label for="email" :value="'البريد الإلكتروني'" />
            <x-input id="email" class="block mt-1 w-full" type="email" name="email" dir="ltr" :value="old('email')" autocomplete="email" required />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-label for="password" :value="'كلمة المرور'" />
            <x-input id="password" class="block mt-1 w-full"
                type="password"
                name="password"
                autocomplete="current-password"
                required />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Remember Me -->
        <div class="block mt-4">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me" type="checkbox" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" name="remember">
                <span class="ml-2 text-sm text-gray-600">{{ 'تذكرني' }}</span>
            </label>
        </div>

        <div class="flex items-center justify-end mt-4">
            @if (Route::has('password.request'))
                <a class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500" href="{{ airoute('password.request') }}">
                    {{ 'نسيت كلمة المرور؟' }}
                </a>
            @endif

            <x-button class="ml-3">
                {{ 'دخول' }}
            </x-button>
        </div>
    </form>
</x-guest-layout>
