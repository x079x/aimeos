@props(['errors'])
@if ($errors->any())
    <div {{ $attributes->merge(['class' => 'alert bad']) }} role="alert">{{ $errors->first() }}</div>
@endif
