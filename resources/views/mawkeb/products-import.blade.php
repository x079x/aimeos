@extends('layouts.merchant')
@section('title', 'استيراد المنتجات')
@section('content')
<div class="page-head">
    <div>
        <a class="back" href="{{ route('mawkeb.products') }}">@include('mawkeb.partials.icon', ['name' => 'back'])المنتجات</a>
        <h1>استيراد المنتجات من Excel</h1>
        <p>أضف عشرات المنتجات مرة واحدة، أو حدّث أسعار وكميات منتجاتك الحالية برمزها.</p>
    </div>
</div>
@if($report)
    <section class="panel">
        <h2>نتيجة الاستيراد</h2>
        <div class="figures" style="grid-template-columns:repeat(3,1fr);margin:12px 0 0">
            <div class="figure"><div class="label">منتجات جديدة</div><div class="value num">{{ $report['created'] }}</div></div>
            <div class="figure"><div class="label">منتجات حُدّثت</div><div class="value num">{{ $report['updated'] }}</div></div>
            <div class="figure"><div class="label">أسطر فيها مشكلة</div><div class="value num" @if(count($report['errors'])) style="color:var(--bad)" @endif>{{ count($report['errors']) }}</div></div>
        </div>
        @if(count($report['errors']))
            <table class="table" style="margin-top:14px">
                <thead><tr><th>السطر</th><th>المنتج</th><th>المشكلة</th></tr></thead>
                <tbody>@foreach($report['errors'] as [$line, $name, $msg])<tr><td class="num">{{ $line }}</td><td>{{ $name ?: '—' }}</td><td style="color:var(--bad)">{{ $msg }}</td></tr>@endforeach</tbody>
            </table>
            <p class="muted small">صحّح هذه الأسطر في الملف وارفعه مرة أخرى: المنتجات التي نجحت تُحدَّث فقط ولا تتكرر إذا كان لها رمز.</p>
        @endif
    </section>
@endif
<div class="grid-2">
    <section class="panel">
        <h2>ارفع الملف</h2>
        @if($errors->any())<div class="notice bad" role="alert"><span>{{ $errors->first() }}</span></div>@endif
        <form method="post" action="{{ route('mawkeb.products.import.store') }}" enctype="multipart/form-data">@csrf
            <label class="dropzone" for="file">@include('mawkeb.partials.icon', ['name' => 'upload'])<b>اختر ملف CSV</b><span class="muted small">حتى {{ \App\Http\Controllers\MawkebCatalogController::MAX_ROWS }} منتج و2 ميغابايت</span>
                <input id="file" name="file" type="file" accept=".csv,text/csv" required style="max-width:100%"></label>
            <button class="btn block" type="submit" style="margin-top:14px">استيراد</button>
        </form>
    </section>
    <section class="panel">
        <h2>كيف أجهّز الملف؟</h2>
        <ol class="steps-list">
            <li><a class="link" href="{{ route('mawkeb.products.export', ['template' => 1]) }}">حمّل القالب</a> أو <a class="link" href="{{ route('mawkeb.products.export') }}">صدّر منتجاتك الحالية</a>.</li>
            <li>افتحه في Excel أو Google Sheets، وعبّئ سطراً لكل منتج.</li>
            <li>احفظه بصيغة <b>CSV UTF-8</b> ثم ارفعه هنا.</li>
        </ol>
        <p class="sub" style="margin-bottom:4px">الأعمدة (الاسم والسعر مطلوبان للمنتج الجديد):</p>
        <div class="import-cols">@foreach($columns as [$ar]) <code>{{ $ar }}</code> @endforeach</div>
        <ul class="muted small" style="margin:12px 0 0;padding-inline-start:18px;display:grid;gap:4px">
            <li>إذا كتبت <b>الكود</b> لمنتج موجود يُحدَّث بدل أن يتكرر، والخانات الفارغة لا تغيّر شيئاً.</li>
            <li>الأقسام تُفصل بـ «؛»، والقسم غير الموجود يُنشأ تلقائياً.</li>
            <li>المقاسات والألوان والكلمات المفتاحية تُفصل بفاصلة.</li>
            <li>رابط الصورة يجب أن يبدأ بـ https، ويُضاف فقط للمنتج الذي لا صور له.</li>
        </ul>
    </section>
</div>
@endsection
