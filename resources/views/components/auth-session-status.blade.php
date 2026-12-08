@props(['status'])
@if ($status)
    <div {{ $attributes->merge(['class' => 'alert ok']) }} role="status">{{ $status === 'passwords.sent' ? 'أرسلنا رابط إعادة تعيين كلمة المرور إلى بريدك.' : $status }}</div>
@endif
