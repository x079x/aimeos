@php($mkSettingsNav = \App\Http\Controllers\MawkebSettingsController::nav(auth()->user()))
<nav class="settings-nav" aria-label="أقسام الإعدادات">
    @foreach($mkSettingsNav as $key => [$label, $hint, $href])
        <a href="{{ $href }}" @if($current === $key) aria-current="page" @endif><b>{{ $label }}</b><small>{{ $hint }}</small></a>
    @endforeach
</nav>
