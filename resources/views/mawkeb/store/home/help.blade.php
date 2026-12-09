@if($q === '' && ($brand['shipping_policy'] || $brand['return_policy'] || $brand['privacy_policy'] || $brand['whatsapp']))
    <section class="sec help" id="policies">
        <div class="wrap help-grid">
            <div>
                <h2>قبل أن تطلب</h2>
                @if($brand['shipping_policy'])<details class="acc"><summary>التوصيل والدفع</summary><p>{{ $brand['shipping_policy'] }}</p></details>@endif
                @if($brand['return_policy'])<details class="acc"><summary>الاستبدال والاسترجاع</summary><p>{{ $brand['return_policy'] }}</p></details>@endif
                @if($brand['privacy_policy'])<details class="acc" id="privacy"><summary>سياسة الخصوصية</summary><p>{{ $brand['privacy_policy'] }}</p></details>@endif
            </div>
            @if($brand['whatsapp'])
                <div class="help-card">
                    @include('mawkeb.partials.icon', ['name' => 'chat'])
                    <b>محتار بالمقاس أو اللون؟</b>
                    <p>راسلنا ونساعدك تختار قبل ما تطلب.</p>
                    <a class="btn wa" href="{{ \App\Support\StoreBrand::whatsappLink($brand['whatsapp']) }}" target="_blank" rel="noopener">@include('mawkeb.partials.icon', ['name' => 'whatsapp'])راسلنا على واتساب</a>
                </div>
            @endif
        </div>
    </section>
@endif
