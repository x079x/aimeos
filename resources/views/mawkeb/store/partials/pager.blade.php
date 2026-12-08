@if($pages > 1)
    <nav class="pager" aria-label="الصفحات">
        @if($page > 1)<a href="{{ $url($page - 1) }}" aria-label="الصفحة السابقة">@include('mawkeb.partials.icon', ['name' => 'arrow'])</a>@endif
        @for($n = max(1, $page - 2); $n <= min($pages, $page + 2); $n++)
            <a href="{{ $url($n) }}" class="num" @if($n === $page) aria-current="page" @endif>{{ $n }}</a>
        @endfor
        @if($page < $pages)<a href="{{ $url($page + 1) }}" aria-label="الصفحة التالية">@include('mawkeb.partials.icon', ['name' => 'back'])</a>@endif
    </nav>
@endif
