@if($brand['instagram'] || $brand['facebook'] || $brand['tiktok'])
    <div class="socials">
        @if($brand['instagram'])<a href="https://instagram.com/{{ $brand['instagram'] }}" target="_blank" rel="noopener" aria-label="إنستغرام">@include('mawkeb.partials.icon', ['name' => 'instagram'])</a>@endif
        @if($brand['facebook'])<a href="https://facebook.com/{{ $brand['facebook'] }}" target="_blank" rel="noopener" aria-label="فيسبوك">@include('mawkeb.partials.icon', ['name' => 'facebook'])</a>@endif
        @if($brand['tiktok'])<a href="https://tiktok.com/@{{ $brand['tiktok'] }}" target="_blank" rel="noopener" aria-label="تيك توك">@include('mawkeb.partials.icon', ['name' => 'tiktok'])</a>@endif
    </div>
@endif
