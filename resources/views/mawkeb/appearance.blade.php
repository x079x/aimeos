@extends('layouts.merchant')
@section('title', 'تصميم المتجر')
@section('content')
@php
    $storeUrl = route('aimeos_home', ['locale' => 'ar', 'site' => $site->code]);
    $banner = $brand['banner'] ? \App\Support\StoreBrand::mediaUrl($brand['banner']) : null;
    $v = fn ($k) => old($k, $brand[$k] ?? '');
@endphp
<div class="page-head">
    <div><h1>تصميم المتجر</h1><p>اسم متجرك وشعاره ولونه، وما يقرأه الزبون عنك.</p></div>
    <a class="btn ghost" href="{{ $storeUrl }}" target="_blank" rel="noopener">@include('mawkeb.partials.icon', ['name' => 'external'])معاينة المتجر</a>
</div>
@if($errors->any())<div class="notice bad" role="alert"><span><b>لم يتم الحفظ.</b>{{ $errors->first() }}</span></div>@endif

<form method="post" action="{{ route('mawkeb.appearance.update') }}" enctype="multipart/form-data">@csrf
<div class="grid-2">
    <div class="stack">
        <section class="panel">
            <h2>الهوية</h2>
            <p class="sub">تظهر في أعلى كل صفحة من متجرك.</p>
            <div class="field">
                <label for="label">اسم المتجر</label>
                <input id="label" name="label" maxlength="100" required value="{{ old('label', $item->getLabel()) }}" data-preview="name">
                @error('label')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div class="field">
                <span class="label">الشعار</span>
                <div class="dropzone">
                    <img id="logo-preview" src="{{ $logo ?: 'data:image/gif;base64,R0lGODlhAQABAAAAACw=' }}" alt="" @if(!$logo) hidden @endif style="object-fit:contain;background:#fff">
                    <div>
                        <input type="file" name="logo" accept="image/png,image/jpeg,image/webp" data-preview-file="logo">
                        <p class="help">PNG بخلفية شفافة يعطي أفضل نتيجة. حتى 1 ميغابايت.</p>
                        @if($logo)<label class="switch" style="font-weight:500;margin-top:6px"><input type="checkbox" name="remove_logo" value="1">إزالة الشعار</label>@endif
                    </div>
                </div>
                @error('logo')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div class="field" style="margin-bottom:0">
                <span class="label">لون المتجر</span>
                <div class="swatches" role="radiogroup" aria-label="لون المتجر">
                    @foreach(\App\Support\StoreBrand::PALETTE as $hex => $name)
                        <label class="swatch" title="{{ $name }}"><input type="radio" name="primary" value="{{ $hex }}" @checked(old('primary', $brand['primary']) === $hex)><span style="background:{{ $hex }}"></span><span class="sr">{{ $name }}</span></label>
                    @endforeach
                    <label class="swatch custom" title="لون آخر"><input type="radio" name="primary" value="{{ in_array(old('primary', $brand['primary']), array_keys(\App\Support\StoreBrand::PALETTE)) ? '#444444' : old('primary', $brand['primary']) }}" id="custom-radio" @checked(!in_array(old('primary', $brand['primary']), array_keys(\App\Support\StoreBrand::PALETTE)))><input type="color" id="custom-color" value="{{ in_array(old('primary', $brand['primary']), array_keys(\App\Support\StoreBrand::PALETTE)) ? '#444444' : old('primary', $brand['primary']) }}" aria-label="اختر لوناً مخصصاً"></label>
                </div>
                <p class="help">يُستخدم للأزرار والعروض في متجرك.</p>
            </div>
        </section>

        <section class="panel">
            <h2>شكل المتجر</h2>
            <p class="sub">الخط والأزرار وبطاقات المنتجات.</p>
            <div class="field">
                <label for="font">الخط</label>
                <select id="font" name="font">@foreach(\App\Support\StoreBrand::FONTS as $f => $label)<option value="{{ $f }}" @selected(old('font', $brand['font']) === $f)>{{ $label }}</option>@endforeach</select>
            </div>
            <div class="field">
                <span class="label">شكل الأزرار</span>
                <div class="chips">@foreach(\App\Support\StoreBrand::BUTTONS as $k => $label)<label class="chip"><input type="radio" name="buttons" value="{{ $k }}" @checked(old('buttons', $brand['buttons']) === $k)><span>{{ $label }}</span></label>@endforeach</div>
            </div>
            <div class="field">
                <span class="label">بطاقات المنتجات</span>
                <div class="chips">@foreach(\App\Support\StoreBrand::CARDS as $k => $label)<label class="chip"><input type="radio" name="cards" value="{{ $k }}" @checked(old('cards', $brand['cards']) === $k)><span>{{ $label }}</span></label>@endforeach</div>
            </div>
            <div class="field">
                <span class="label">المنتجات على الموبايل</span>
                <div class="chips"><label class="chip"><input type="radio" name="mobile_cols" value="2" @checked((int) old('mobile_cols', $brand['mobile_cols']) === 2)><span>منتجين بالصف</span></label><label class="chip"><input type="radio" name="mobile_cols" value="1" @checked((int) old('mobile_cols', $brand['mobile_cols']) === 1)><span>منتج كبير بالصف</span></label></div>
            </div>
            <div class="field">
                <span class="label">طريقة الطلب</span>
                <div class="chips"><label class="chip"><input type="radio" name="order_form" value="inline" @checked(old('order_form', $brand['order_form']) === 'inline')><span>نموذج الطلب داخل صفحة المنتج</span></label><label class="chip"><input type="radio" name="order_form" value="checkout" @checked(old('order_form', $brand['order_form']) === 'checkout')><span>سلة وصفحة طلب منفصلة</span></label></div>
                <p class="help">نموذج الطلب داخل صفحة المنتج هو الأنسب لإعلانات فيسبوك وإنستغرام.</p>
            </div>
            <div class="field" style="margin-bottom:0;display:grid;gap:10px">
                <label class="switch" style="font-weight:500"><input type="checkbox" name="show_categories" value="1" @checked(old('show_categories', $brand['show_categories']))>إظهار الأقسام</label>
                <label class="switch" style="font-weight:500"><input type="checkbox" name="show_trust" value="1" @checked(old('show_trust', $brand['show_trust']))>إظهار مزايا الطلب (الدفع عند الاستلام، التوصيل)</label>
                <label class="switch" style="font-weight:500"><input type="checkbox" name="show_reviews" value="1" @checked(old('show_reviews', $brand['show_reviews']))>إظهار تقييمات الزبائن</label>
            </div>
        </section>

        <section class="panel">
            <h2>البانرات المتحركة</h2>
            <p class="sub">حتى 5 صور تتبدل في أعلى الصفحة الرئيسية. إذا أضفت بانرات تحل محل صورة الغلاف.</p>
            @php($slides = $brand['slides'])
            @for($i = 0; $i < 5; $i++)
                @php($sl = $slides[$i] ?? null)
                <details class="slide-row" @if($sl || $i === 0) open @endif style="border:1px solid var(--line);border-radius:var(--r-m);padding:12px;margin-bottom:10px">
                    <summary style="cursor:pointer;font-weight:700">البانر {{ $i + 1 }} @if($sl)<span class="badge ok" style="margin-inline-start:6px">مفعّل</span>@endif</summary>
                    <div class="dropzone" style="margin-top:10px">
                        @if($sl)<img src="{{ \App\Support\StoreBrand::mediaUrl($sl['image']) }}" alt="" style="width:120px">@endif
                        <div><input type="file" name="slide_images[{{ $i }}]" accept="image/png,image/jpeg,image/webp"><p class="help">عرضية، 1600×600 مثلاً.</p></div>
                    </div>
                    <div class="row-2" style="margin-top:10px">
                        <div class="field"><label for="st{{ $i }}">العنوان</label><input id="st{{ $i }}" name="slides[{{ $i }}][title]" maxlength="80" value="{{ old("slides.$i.title", $sl['title'] ?? '') }}"></div>
                        <div class="field"><label for="ss{{ $i }}">نص قصير</label><input id="ss{{ $i }}" name="slides[{{ $i }}][subtitle]" maxlength="140" value="{{ old("slides.$i.subtitle", $sl['subtitle'] ?? '') }}"></div>
                    </div>
                    <div class="field" style="margin-bottom:6px"><label for="sl{{ $i }}">رابط الزر <span class="muted">(اختياري)</span></label><input id="sl{{ $i }}" name="slides[{{ $i }}][link]" dir="ltr" maxlength="300" value="{{ old("slides.$i.link", $sl['link'] ?? '') }}" placeholder="https://... أو انسخ رابط منتج من متجرك"></div>
                    @if($sl)<label class="switch" style="font-weight:500"><input type="checkbox" name="slides[{{ $i }}][remove]" value="1">حذف هذا البانر</label>@endif
                </details>
            @endfor
            @error('slide_images.*')<p class="error">{{ $message }}</p>@enderror
            @error('slides.*.link')<p class="error">{{ $message }}</p>@enderror
        </section>

        <section class="panel">
            <h2>الصفحة الرئيسية</h2>
            <div class="field">
                <label for="tagline">جملة تعريفية</label>
                <input id="tagline" name="tagline" maxlength="120" value="{{ $v('tagline') }}" placeholder="مثال: أزياء نسائية مختارة بعناية" data-preview="tagline">
            </div>
            <div class="field">
                <span class="label">صورة الغلاف <span class="muted">(اختياري)</span></span>
                <div class="dropzone">
                    <img id="banner-preview" src="{{ $banner ?: 'data:image/gif;base64,R0lGODlhAQABAAAAACw=' }}" alt="" @if(!$banner) hidden @endif style="width:120px">
                    <div>
                        <input type="file" name="banner" accept="image/png,image/jpeg,image/webp" data-preview-file="banner">
                        <p class="help">صورة عريضة، 1600×700 مثلاً. حتى 3 ميغابايت.</p>
                        @if($banner)<label class="switch" style="font-weight:500;margin-top:6px"><input type="checkbox" name="remove_banner" value="1">إزالة الغلاف</label>@endif
                    </div>
                </div>
                @error('banner')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div class="field" style="margin-bottom:0">
                <label for="announcement">شريط الإعلان <span class="muted">(اختياري)</span></label>
                <input id="announcement" name="announcement" maxlength="140" value="{{ $v('announcement') }}" placeholder="مثال: خصم 10٪ على كل الطلبات هذا الأسبوع" data-preview="announcement">
                <p class="help">سطر قصير يظهر أعلى المتجر.</p>
            </div>
        </section>

        <section class="panel">
            <h2>التواصل</h2>
            <div class="row-2">
                <div class="field"><label for="whatsapp">رقم واتساب</label><input id="whatsapp" name="whatsapp" type="tel" dir="ltr" maxlength="20" value="{{ $v('whatsapp') }}" placeholder="05XXXXXXXX">@error('whatsapp')<p class="error">{{ $message }}</p>@enderror<p class="help">يظهر زر واتساب عائم في متجرك.</p></div>
                <div class="field"><label for="phone">رقم الهاتف</label><input id="phone" name="phone" type="tel" dir="ltr" maxlength="20" value="{{ $v('phone') }}">@error('phone')<p class="error">{{ $message }}</p>@enderror</div>
            </div>
            <div class="row-2">
                <div class="field"><label for="instagram">إنستغرام</label><input id="instagram" name="instagram" dir="ltr" maxlength="120" value="{{ $v('instagram') }}" placeholder="mystore">@error('instagram')<p class="error">{{ $message }}</p>@enderror</div>
                <div class="field"><label for="facebook">فيسبوك</label><input id="facebook" name="facebook" dir="ltr" maxlength="120" value="{{ $v('facebook') }}" placeholder="mystore">@error('facebook')<p class="error">{{ $message }}</p>@enderror</div>
            </div>
            <div class="field" style="margin-bottom:0"><label for="tiktok">تيك توك</label><input id="tiktok" name="tiktok" dir="ltr" maxlength="120" value="{{ $v('tiktok') }}" placeholder="mystore">@error('tiktok')<p class="error">{{ $message }}</p>@enderror</div>
        </section>

        <section class="panel">
            <h2>عن المتجر والسياسات</h2>
            <div class="field"><label for="about">من نحن</label><textarea id="about" name="about" maxlength="1200" rows="4">{{ $v('about') }}</textarea></div>
            <div class="field"><label for="shipping_policy">سياسة التوصيل</label><textarea id="shipping_policy" name="shipping_policy" maxlength="3000" rows="4" placeholder="مدة التوصيل المتوقعة، المناطق، ما يحدث إذا لم يُستلم الطلب…">{{ $v('shipping_policy') }}</textarea></div>
            <div class="field" style="margin-bottom:0"><label for="return_policy">سياسة الاستبدال والاسترجاع</label><textarea id="return_policy" name="return_policy" maxlength="3000" rows="4">{{ $v('return_policy') }}</textarea></div>
        </section>

        <section class="panel">
            <h2>الظهور في جوجل والمشاركة</h2>
            <div class="field"><label for="seo_title">عنوان الصفحة</label><input id="seo_title" name="seo_title" maxlength="70" value="{{ $v('seo_title') }}" placeholder="{{ $item->getLabel() }}"><p class="help">حتى 70 حرفاً.</p></div>
            <div class="field" style="margin-bottom:0"><label for="seo_description">الوصف</label><textarea id="seo_description" name="seo_description" maxlength="160" rows="2">{{ $v('seo_description') }}</textarea><p class="help">حتى 160 حرفاً، يظهر تحت اسم متجرك في نتائج البحث وعند مشاركة الرابط.</p></div>
        </section>
    </div>

    <div class="stack" style="position:sticky;top:20px">
        <section class="panel">
            <h2>معاينة</h2>
            <p class="sub">تتغير مباشرة أثناء التعديل.</p>
            <div class="store-preview" id="store-preview" style="--p:{{ $brand['primary'] }}">
                <div class="sp-announce" data-out="announcement" @if(!$brand['announcement']) hidden @endif>{{ $brand['announcement'] }}</div>
                <div class="sp-head">
                    <img id="sp-logo" src="{{ $logo ?: '' }}" alt="" @if(!$logo) hidden @endif>
                    <span class="sp-mark" @if($logo) hidden @endif>{{ mb_substr($item->getLabel(), 0, 1) }}</span>
                    <b data-out="name">{{ $item->getLabel() }}</b>
                    <span class="sp-cart">السلة</span>
                </div>
                <div class="sp-hero" @if($banner) style="background-image:linear-gradient(to left,rgba(20,18,16,.75),rgba(20,18,16,.2)),url('{{ $banner }}');color:#fff" @endif id="sp-hero">
                    <b data-out="name">{{ $item->getLabel() }}</b>
                    <span data-out="tagline">{{ $brand['tagline'] ?: 'اطلب أونلاين وادفع نقداً عند الاستلام.' }}</span>
                    <i class="sp-btn">تسوّق الآن</i>
                </div>
                <div class="sp-cards"><i></i><i></i><i></i></div>
            </div>
        </section>
        <button class="btn block" type="submit">حفظ التصميم</button>
    </div>
</div>
</form>
@endsection

@push('scripts')
<script>
(function () {
    var preview = document.getElementById('store-preview');
    document.querySelectorAll('[data-preview]').forEach(function (input) {
        input.addEventListener('input', function () {
            document.querySelectorAll('[data-out="' + input.dataset.preview + '"]').forEach(function (el) {
                el.textContent = input.value || (input.dataset.preview === 'tagline' ? 'اطلب أونلاين وادفع نقداً عند الاستلام.' : '');
                if (input.dataset.preview === 'announcement') el.hidden = !input.value;
            });
        });
    });
    var custom = document.getElementById('custom-color'), customRadio = document.getElementById('custom-radio');
    function setColor(c) { preview.style.setProperty('--p', c); }
    document.querySelectorAll('input[name=primary]').forEach(function (r) { r.addEventListener('change', function () { setColor(r.value); }); });
    custom.addEventListener('input', function () { customRadio.value = custom.value; customRadio.checked = true; setColor(custom.value); });
    document.querySelectorAll('[data-preview-file]').forEach(function (input) {
        input.addEventListener('change', function () {
            var f = input.files && input.files[0]; if (!f) return;
            var url = URL.createObjectURL(f), kind = input.dataset.previewFile;
            var img = document.getElementById(kind + '-preview'); img.src = url; img.hidden = false;
            if (kind === 'logo') { var l = document.getElementById('sp-logo'); l.src = url; l.hidden = false; preview.querySelector('.sp-mark').hidden = true; }
            if (kind === 'banner') { var h = document.getElementById('sp-hero'); h.style.backgroundImage = 'linear-gradient(to left,rgba(20,18,16,.75),rgba(20,18,16,.2)),url(' + url + ')'; h.style.color = '#fff'; }
        });
    });
})();
</script>
@endpush
