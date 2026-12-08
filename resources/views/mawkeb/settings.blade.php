@extends('layouts.merchant')
@section('title', 'التوصيل والدفع')
@section('content')
@php
    $zoneHelp = [
        'mawkeb-westbank' => 'جنين، طوباس، طولكرم، نابلس، قلقيلية، سلفيت، رام الله والبيرة، أريحا، بيت لحم، الخليل',
        'mawkeb-jerusalem' => 'القدس وضواحيها',
        'mawkeb-interior' => 'الشمال، حيفا، المركز، تل أبيب – يافا، الجنوب',
    ];
    $fee = fn ($item) => $item?->getRefItems('price', 'default', 'default', false)->first()?->getCosts();
    $isOn = fn ($code, $item) => old('service_form') ? (bool) old('enabled.'.$code) : ($item?->getStatus() == 1);
@endphp
<div class="page-head"><div><h1>التوصيل والدفع</h1><p>حدّد أين توصّل وكم يدفع الزبون للتوصيل.</p></div></div>

@if($errors->any())<div class="notice bad" role="alert"><span><b>لم يتم الحفظ.</b>{{ $errors->first() }}</span></div>@endif

<div class="grid-2">
    <form class="panel" method="post" action="{{ route('mawkeb.services.update') }}">@csrf @method('PATCH')
        <input type="hidden" name="service_form" value="1">
        <h2>الدفع ومناطق التوصيل</h2>
        <p class="sub">يرى الزبون المنطقة المناسبة لعنوانه فقط، مع رسومها، ويُضاف المبلغ إلى ما يُحصَّل عند الاستلام.</p>

        @php($cod = $services['mawkeb-cod'] ?? null)
        <div class="zone {{ $isOn('mawkeb-cod', $cod) ? 'on' : '' }}" style="margin-bottom:18px">
            <label class="switch"><input type="checkbox" name="enabled[mawkeb-cod]" value="1" @checked($isOn('mawkeb-cod', $cod))><span>الدفع عند الاستلام<span class="meta" style="display:block">يدفع الزبون لمندوب موكب عند التسليم.</span></span></label>
        </div>

        <div class="zones">
            @foreach($options as $code => [$type, $provider, $label])
                @continue($type !== 'delivery')
                @php($item = $services[$code] ?? null)
                <div class="zone {{ $isOn($code, $item) ? 'on' : '' }}">
                    <label class="switch"><input type="checkbox" name="enabled[{{ $code }}]" value="1" @checked($isOn($code, $item))><span>{{ $label }}<span class="meta" style="display:block">{{ $zoneHelp[$code] ?? '' }}</span></span></label>
                    <div>
                        <label class="sr" for="fee-{{ $code }}">رسوم التوصيل إلى {{ $label }}</label>
                        <div class="money"><input id="fee-{{ $code }}" type="number" inputmode="decimal" min="0" max="999999" step="0.01" name="fee[{{ $code }}]" placeholder="رسوم التوصيل" value="{{ old('fee.'.$code, $fee($item)) }}"></div>
                        @error('fee.'.$code)<p class="error">{{ $message }}</p>@enderror
                    </div>
                </div>
            @endforeach
        </div>
        <p class="help muted" style="font-size:13px;margin:12px 0 16px">أدخل الرسوم المتفق عليها مع موكب لكل منطقة. اكتب 0 إذا كان التوصيل مجانياً للزبون.</p>
        <button class="btn" type="submit">حفظ إعدادات التوصيل</button>
    </form>

    <div class="stack">
        <section class="panel">
            <h2>اسم المتجر وشكله</h2>
            <p class="sub">الاسم والشعار واللون والتواصل والسياسات من صفحة تصميم المتجر.</p>
            <a class="btn dark" href="{{ route('mawkeb.appearance') }}">تصميم المتجر</a>
        </section>
        <section class="panel">
            <h2>اللغة والعملة</h2>
            <dl class="kv" style="margin-top:10px"><dt>اللغة</dt><dd>العربية</dd><dt>العملة</dt><dd>الشيكل ₪</dd></dl>
        </section>
    </div>
</div>
@endsection
