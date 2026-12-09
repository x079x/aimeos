@extends('layouts.merchant')
@section('title', 'الصفحات والقوائم')
@section('content')
@php($params = ['locale' => 'ar', 'site' => $site->code])
<div class="page-head"><div><h1>الصفحات والقوائم</h1><p>صفحات مثل «من نحن» و«الأسئلة الشائعة»، وروابط إضافية تظهر في أعلى متجرك أو أسفله.</p></div></div>
@if($errors->any())<div class="notice bad" role="alert"><span>{{ $errors->first() }}</span></div>@endif
<div class="grid-2">
    <section class="panel flush">
        <div class="panel-head pad"><h2>المحتوى ({{ $items->count() }})</h2></div>
        @if($items->count())
            <table class="table">
                <tbody>
                @foreach($items as $i => $it)
                    <tr>
                        <td style="padding-right:22px">
                            <b>{{ $it->title }}</b> @if(!$it->status)<span class="badge draft">مخفي</span>@endif
                            <div class="muted small">{{ $it->url ? 'رابط: '.$it->url : 'صفحة' }} · {{ $places[$it->place] }}</div>
                        </td>
                        <td class="end">
                            <div style="display:flex;gap:4px;justify-content:flex-end;align-items:center">
                                @if(!$it->url && $it->status)<a class="btn ghost small" href="{{ route('mawkeb.store.page', $params + ['slug' => $it->slug]) }}" target="_blank" rel="noopener">عرض</a>@endif
                                <a class="btn ghost small" href="{{ route('mawkeb.pages.edit', $it->id) }}">تعديل</a>
                                <form method="post" action="{{ route('mawkeb.pages.move', $it->id) }}" style="margin:0">@csrf<input type="hidden" name="dir" value="up"><button class="icon-btn" type="submit" aria-label="تحريك للأعلى" @disabled($i === 0)>@include('mawkeb.partials.icon', ['name' => 'chevron'])</button></form>
                                <form method="post" action="{{ route('mawkeb.pages.destroy', $it->id) }}" style="margin:0" onsubmit="return confirm('حذف «{{ $it->title }}»؟')">@csrf @method('DELETE')<button class="icon-btn danger" type="submit" aria-label="حذف {{ $it->title }}">@include('mawkeb.partials.icon', ['name' => 'trash'])</button></form>
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @else
            <div class="empty">@include('mawkeb.partials.icon', ['name' => 'link'])<b>لا توجد صفحات بعد</b>ابدأ بصفحة «من نحن» أو «الأسئلة الشائعة».</div>
        @endif
    </section>
    <section class="panel" id="form">
        @php($e = $edit)
        <h2>{{ $e ? 'تعديل «'.$e->title.'»' : 'إضافة صفحة أو رابط' }}</h2>
        <form method="post" action="{{ $e ? route('mawkeb.pages.update', $e->id) : route('mawkeb.pages.store') }}" data-page-form>@csrf @if($e) @method('PATCH') @endif
            @php($kind = old('kind', $e && $e->url ? 'link' : 'page'))
            <div class="seg" role="radiogroup" aria-label="النوع" style="margin:10px 0 14px">
                <label><input type="radio" name="kind" value="page" @checked($kind === 'page')><span>صفحة</span></label>
                <label><input type="radio" name="kind" value="link" @checked($kind === 'link')><span>رابط</span></label>
            </div>
            <div class="field"><label for="pg-title">العنوان</label><input id="pg-title" name="title" maxlength="120" value="{{ old('title', $e->title ?? '') }}" placeholder="مثال: من نحن"></div>
            <div class="field" data-kind="page"><label for="pg-body">المحتوى</label>
                <textarea id="pg-body" name="body" rows="10" maxlength="20000" placeholder="اكتب نص الصفحة.&#10;## عنوان فرعي&#10;- نقطة في قائمة&#10;**نص عريض**">{{ old('body', $e->body ?? '') }}</textarea>
                <p class="help">سطر يبدأ بـ ## يصبح عنواناً، وسطر يبدأ بـ - يصبح نقطة، و**نص** يصبح عريضاً.</p></div>
            <div class="field" data-kind="link"><label for="pg-url">الرابط</label><input id="pg-url" name="url" dir="ltr" maxlength="300" value="{{ old('url', $e->url ?? '') }}" placeholder="https://instagram.com/mystore"></div>
            <div class="field"><label for="pg-place">يظهر في</label><select id="pg-place" name="place">@foreach($places as $k => $l)<option value="{{ $k }}" @selected(old('place', $e->place ?? 'footer') === $k)>{{ $l }}</option>@endforeach</select></div>
            <label class="checkline"><input type="checkbox" name="status" value="1" @checked(old('status', $e ? (int) $e->status : 1))> ظاهر في المتجر</label>
            <div style="display:flex;gap:8px"><button class="btn" type="submit">{{ $e ? 'حفظ' : 'إضافة' }}</button>@if($e)<a class="btn ghost" href="{{ route('mawkeb.pages') }}">إلغاء</a>@endif</div>
        </form>
    </section>
</div>
@endsection
@push('scripts')
<script>
(function () {
    var f = document.querySelector('[data-page-form]'); if (!f) return;
    function sync() { var k = f.querySelector('[name=kind]:checked').value; f.querySelectorAll('[data-kind]').forEach(function (el) { el.hidden = el.dataset.kind !== k; }); }
    f.addEventListener('change', sync); sync();
})();
</script>
@endpush
