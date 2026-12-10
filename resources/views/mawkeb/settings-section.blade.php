@extends('layouts.merchant')
@section('title', \App\Http\Controllers\MawkebSettingsController::SECTIONS[$section][0])
@php
    $v = fn ($k) => old($k, $brand[$k] ?? '');
    $storeUrl = route('aimeos_home', ['locale' => 'ar', 'site' => $site->code]);
@endphp
@section('settings')
<form method="post" action="{{ route('mawkeb.settings.section.update', $section) }}" class="stack" novalidate>@csrf @method('PATCH')
    @if($errors->any())<div class="notice bad" role="alert"><span><b>لم يتم الحفظ.</b>راجع الحقول المظللة بالأحمر.</span></div>@endif

    @if($section === 'general')
        <div class="section-head"><h2>معلومات المتجر</h2><p>تظهر لزبائنك في أعلى المتجر وأسفله وعند المشاركة.</p></div>
        <section class="panel">
            <h3>الأساسيات</h3>
            <div class="field @error('label') has-err @enderror">
                <label for="label">اسم المتجر</label>
                <input id="label" name="label" maxlength="100" required value="{{ old('label', $item->getLabel()) }}">
                @error('label')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div class="field">
                <label>رابط المتجر</label>
                <div class="share">
                    <input id="store-link" value="{{ $storeUrl }}" readonly dir="ltr">
                    <button class="btn ghost" type="button" data-copy="#store-link">@include('mawkeb.partials.icon', ['name' => 'copy'])نسخ</button>
                </div>
                <p class="help">رابط المتجر ثابت ولا يمكن تغييره حالياً.</p>
            </div>
            <div class="field @error('tagline') has-err @enderror">
                <label for="tagline">وصف قصير <span class="muted">(اختياري)</span></label>
                <input id="tagline" name="tagline" maxlength="120" value="{{ $v('tagline') }}" placeholder="مثال: أزياء نسائية مختارة بعناية">
                <p class="help">يظهر في الصفحة الرئيسية عندما لا توجد بانرات.</p>
            </div>
            <div class="field @error('about') has-err @enderror" style="margin-bottom:0">
                <label for="about">نبذة عن المتجر <span class="muted">(اختياري)</span></label>
                <textarea id="about" name="about" maxlength="1200" rows="4" placeholder="من أنتم، ماذا تبيعون، ولماذا يشتري الزبون منكم">{{ $v('about') }}</textarea>
                <p class="help">تظهر في قسم «عن المتجر» وفي أسفل كل الصفحات.</p>
            </div>
        </section>
        <section class="panel">
            <h3>التواصل</h3>
            <div class="row-2">
                <div class="field @error('whatsapp') has-err @enderror"><label for="whatsapp">رقم واتساب</label><input id="whatsapp" name="whatsapp" type="tel" dir="ltr" maxlength="20" value="{{ $v('whatsapp') }}" placeholder="05XXXXXXXX">@error('whatsapp')<p class="error">{{ $message }}</p>@enderror<p class="help">يظهر زر واتساب عائم في متجرك.</p></div>
                <div class="field @error('phone') has-err @enderror"><label for="phone">رقم الهاتف</label><input id="phone" name="phone" type="tel" dir="ltr" maxlength="20" value="{{ $v('phone') }}">@error('phone')<p class="error">{{ $message }}</p>@enderror</div>
            </div>
            <div class="field @error('contact_email') has-err @enderror" style="margin-bottom:0"><label for="contact_email">بريد التواصل <span class="muted">(اختياري)</span></label><input id="contact_email" name="contact_email" type="email" dir="ltr" maxlength="120" value="{{ $v('contact_email') }}">@error('contact_email')<p class="error">{{ $message }}</p>@enderror</div>
        </section>
        <section class="panel">
            <h3>حسابات التواصل الاجتماعي</h3>
            <p class="sub">اكتب اسم الحساب فقط، بدون الرابط.</p>
            <div class="row-3">
                @foreach(['instagram' => 'إنستغرام', 'facebook' => 'فيسبوك', 'tiktok' => 'تيك توك'] as $key => $label)
                    <div class="field @error($key) has-err @enderror" style="margin-bottom:0"><label for="{{ $key }}">{{ $label }}</label><div class="prefix-input"><span>@</span><input id="{{ $key }}" name="{{ $key }}" dir="ltr" maxlength="120" value="{{ $v($key) }}" placeholder="mystore"></div>@error($key)<p class="error">{{ $message }}</p>@enderror</div>
                @endforeach
            </div>
        </section>
    @elseif($section === 'policies')
        <div class="section-head"><h2>السياسات</h2><p>سياسات واضحة تقلل الاستفسارات والمرتجعات. تظهر في المتجر وفي صفحة كل منتج.</p></div>
        @foreach([
            'shipping_policy' => ['سياسة التوصيل والدفع', 'مدة التوصيل المتوقعة، المناطق، ماذا يحدث إذا لم يُستلم الطلب…', 3000, 5],
            'return_policy' => ['سياسة الاستبدال والاسترجاع', 'خلال كم يوم، بأي شروط، ومن يدفع رسوم التوصيل…', 3000, 5],
            'privacy_policy' => ['سياسة الخصوصية', 'ما البيانات التي تجمعها (الاسم، الهاتف، العنوان) ولماذا تستخدمها…', 5000, 6],
            'size_guide' => ['دليل المقاسات العام', "يظهر في كل منتج له مقاسات. سطر لكل مقاس والأعمدة مفصولة بـ |\nالمقاس | الصدر | الطول\nM | 100 سم | 70 سم", 2000, 5],
        ] as $key => [$label, $ph, $max, $rows])
            <section class="panel">
                <div class="field @error($key) has-err @enderror" style="margin-bottom:0">
                    <label for="{{ $key }}" class="h3">{{ $label }}</label>
                    <textarea id="{{ $key }}" name="{{ $key }}" maxlength="{{ $max }}" rows="{{ $rows }}" placeholder="{{ $ph }}" data-count>{{ $v($key) }}</textarea>
                    <p class="help"><span class="num" data-counter>{{ mb_strlen($v($key)) }}</span> / {{ $max }}</p>
                    @error($key)<p class="error">{{ $message }}</p>@enderror
                </div>
            </section>
        @endforeach
    @elseif($section === 'pixels')
        <div class="section-head"><h2>البكسلات والتتبع</h2><p>اربط متجرك بإعلاناتك لتعرف أي إعلان جاب طلبات. ضع المعرّف فقط، ونحن نضيف الكود ونرسل الأحداث.</p></div>
        <section class="panel">
            @foreach([
                'meta_pixel' => ['بكسل فيسبوك وإنستغرام (Meta)', '123456789012345', 'من مدير الأحداث في فيسبوك: Events Manager ← Data sources ← رقم الـ Pixel ID.'],
                'tiktok_pixel' => ['بكسل تيك توك', 'C1A2B3C4D5E6F7G8H9I0', 'من TikTok Ads Manager ← Assets ← Events ← Pixel ID.'],
                'ga4_id' => ['جوجل أناليتكس 4', 'G-AB12CD34EF', 'من Google Analytics ← Admin ← Data streams ← Measurement ID.'],
            ] as $key => [$label, $ph, $help])
                <div class="field @error($key) has-err @enderror" @if($loop->last) style="margin-bottom:0" @endif>
                    <label for="{{ $key }}">{{ $label }}</label>
                    <input id="{{ $key }}" name="{{ $key }}" dir="ltr" maxlength="30" value="{{ $v($key) }}" placeholder="{{ $ph }}" autocomplete="off">
                    @error($key)<p class="error">{{ $message }}</p>@else<p class="help">{{ $help }}</p>@enderror
                </div>
            @endforeach
        </section>
        <section class="panel">
            <h3>الأحداث التي نرسلها</h3>
            <dl class="kv" style="margin-top:10px">
                <dt>PageView</dt><dd>كل صفحة في المتجر</dd>
                <dt>ViewContent</dt><dd>فتح صفحة منتج، مع السعر</dd>
                <dt>AddToCart</dt><dd>إضافة منتج إلى السلة</dd>
                <dt>InitiateCheckout</dt><dd>فتح صفحة إتمام الطلب</dd>
                <dt>Purchase</dt><dd>مرة واحدة لكل طلب مؤكَّد، مع المبلغ ورقم الطلب. لا يتكرر عند تحديث صفحة الشكر.</dd>
            </dl>
        </section>
    @else
        <div class="section-head"><h2>جوجل والمشاركة</h2><p>كيف يظهر متجرك في نتائج البحث وعند مشاركة الرابط على واتساب وفيسبوك.</p></div>
        <section class="panel">
            <div class="field @error('seo_title') has-err @enderror">
                <label for="seo_title">عنوان الصفحة</label>
                <input id="seo_title" name="seo_title" maxlength="70" value="{{ $v('seo_title') }}" placeholder="{{ $item->getLabel() }}" data-count data-seo="title">
                <p class="help"><span class="num" data-counter>{{ mb_strlen($v('seo_title')) }}</span> / 70 حرفاً</p>
                @error('seo_title')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div class="field @error('seo_description') has-err @enderror" style="margin-bottom:0">
                <label for="seo_description">الوصف</label>
                <textarea id="seo_description" name="seo_description" maxlength="160" rows="3" data-count data-seo="desc" placeholder="جملة أو جملتان تصف متجرك وما يميزه">{{ $v('seo_description') }}</textarea>
                <p class="help"><span class="num" data-counter>{{ mb_strlen($v('seo_description')) }}</span> / 160 حرفاً</p>
                @error('seo_description')<p class="error">{{ $message }}</p>@enderror
            </div>
        </section>
        <section class="panel">
            <h3>معاينة في نتائج جوجل</h3>
            <div class="serp">
                <span class="serp-url ltr">{{ preg_replace('#^https?://#', '', $storeUrl) }}</span>
                <b class="serp-title" data-seo-out="title">{{ $v('seo_title') ?: $item->getLabel() }}</b>
                <p class="serp-desc" data-seo-out="desc">{{ $v('seo_description') ?: ($brand['tagline'] ?: 'اطلب أونلاين وادفع نقداً عند الاستلام.') }}</p>
            </div>
        </section>
        @php($feedParams = ['locale' => 'ar', 'site' => $item->getCode()])
        <section class="panel">
            <h3>روابط للإعلانات ومحركات البحث</h3>
            <p class="sub">تتحدّث تلقائياً من منتجاتك المنشورة (كل 15 دقيقة). انسخ الرابط والصقه في المكان المذكور.</p>
            @foreach([
                ['feed-xml', 'كتالوج المنتجات: Google Merchant Center وفيسبوك/إنستغرام (Commerce Manager ← مصدر البيانات ← رابط مجدول)', route('mawkeb.store.feed', $feedParams + ['format' => 'xml'])],
                ['feed-csv', 'نفس الكتالوج بصيغة CSV (لـ TikTok أو أي منصة تطلب ملفاً)', route('mawkeb.store.feed', $feedParams + ['format' => 'csv'])],
                ['sitemap', 'خريطة الموقع: Google Search Console ← Sitemaps', route('mawkeb.store.sitemap', $feedParams)],
            ] as [$fid, $flabel, $furl])
                <div class="field"><label for="{{ $fid }}">{{ $flabel }}</label>
                    <div class="copy-row"><input id="{{ $fid }}" value="{{ $furl }}" readonly dir="ltr"><button class="btn ghost small" type="button" data-copy="#{{ $fid }}">نسخ</button></div></div>
            @endforeach
            <p class="help">المنتج يدخل الكتالوج إذا كان منشوراً وله سعر وصورة.</p>
        </section>
    @endif

    <div class="savebar">
        <span class="muted">التغييرات تظهر في متجرك فور الحفظ.</span>
        <button class="btn" type="submit">حفظ التغييرات</button>
    </div>
</form>
@endsection

@push('scripts')
<script>
document.querySelectorAll('[data-count]').forEach(function (el) {
    var out = el.closest('.field').querySelector('[data-counter]');
    var seo = el.dataset.seo && document.querySelector('[data-seo-out="' + el.dataset.seo + '"]');
    var fallback = seo ? seo.textContent : '';
    el.addEventListener('input', function () { if (out) out.textContent = el.value.length; if (seo) seo.textContent = el.value || fallback; });
});
</script>
@endpush
