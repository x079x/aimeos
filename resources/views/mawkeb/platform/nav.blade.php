<div class="page-head">
    <div><h1>{{ $title }}</h1><p>{{ $subtitle ?? 'إدارة منصة متاجر موكب' }}</p></div>
    @isset($actions)<div style="display:flex;gap:8px;flex-wrap:wrap">{!! $actions !!}</div>@endisset
</div>
@if($errors->any() && empty($noErrors))<div class="notice bad" role="alert"><span>{{ $errors->first() }}</span></div>@endif
