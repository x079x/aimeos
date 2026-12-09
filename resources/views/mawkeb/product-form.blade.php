@php($editing = isset($product))
<div class="grid-2">
    <div class="stack">
        <section class="panel">
            <h2>معلومات المنتج</h2>
            <p class="sub">هذا ما يراه الزبون في صفحة المنتج.</p>
            <div class="field">
                <label for="label">اسم المنتج</label>
                <input id="label" name="label" required maxlength="255" value="{{ old('label', $product->label ?? '') }}" placeholder="مثال: فستان صيفي قطن">
                @error('label')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div class="field">
                <label for="description">الوصف</label>
                <textarea id="description" name="description" rows="6" maxlength="10000" @disabled($editing && !$descriptionEditable) placeholder="المقاسات، الخامة، طريقة الاستخدام…">{{ old('description', $description ?? '') }}</textarea>
                @error('description')<p class="error">{{ $message }}</p>@enderror
                @if($editing && !$descriptionEditable)<p class="help">لهذا المنتج أكثر من وصف، لذلك لا يمكن تعديله من هنا.</p>@endif
            </div>
            <div class="field">
                <span class="label">صور المنتج</span>
                @if(!empty($gallery))
                    <div class="gallery-edit">
                        @foreach($gallery as $listId => $url)
                            <label class="gimg"><img src="{{ $url }}" alt=""><span><input type="checkbox" name="remove_media[]" value="{{ $listId }}"> حذف</span></label>
                        @endforeach
                    </div>
                @endif
                <div class="dropzone">
                    <div id="image-previews" class="gallery-edit" style="margin:0"></div>
                    <div>
                        <input id="images" name="images[]" type="file" accept="image/jpeg,image/png,image/webp" multiple aria-describedby="image-help">
                        <p class="help" id="image-help">حتى 8 صور، JPG أو PNG أو WebP، 4 ميغابايت للصورة. الصورة الأولى هي الرئيسية.</p>
                    </div>
                </div>
                @error('images')<p class="error">{{ $message }}</p>@enderror
                @error('images.*')<p class="error">{{ $message }}</p>@enderror
            </div>
        </section>

        <section class="panel">
            <h2>السعر والمخزون</h2>
            <p class="sub">الأسعار بالشيكل وتشمل الضريبة.</p>
            <div class="row-2">
                <div class="field">
                    <label for="price">سعر البيع</label>
                    <div class="money"><input id="price" name="price" type="number" inputmode="decimal" min="0" max="999999" step="0.01" @if(!$editing) required @endif value="{{ old('price', $price ?? '') }}" @disabled($editing && $price === null)></div>
                    @error('price')<p class="error">{{ $message }}</p>@enderror
                    @if($editing && $price === null)<p class="help">لهذا المنتج أكثر من سعر، لذلك لا يمكن تعديله من هنا.</p>@endif
                </div>
                <div class="field">
                    <label for="original_price">السعر قبل الخصم <span class="muted">(اختياري)</span></label>
                    <div class="money"><input id="original_price" name="original_price" type="number" inputmode="decimal" min="0" step="0.01" max="999999" value="{{ old('original_price', $originalPrice ?? null) }}" @disabled($editing && $price === null)></div>
                    @error('original_price')<p class="error">{{ $message }}</p>@enderror
                    <p class="help">يظهر مشطوباً بجانب سعر البيع.</p>
                </div>
            </div>
            <div class="row-2">
                <div class="field">
                    <label for="stock">الكمية المتوفرة</label>
                    <input id="stock" name="stock" type="number" inputmode="numeric" min="0" max="1000000" step="1" @if(!$editing) required @endif value="{{ old('stock', $stock ?? 0) }}" @disabled($editing && $stock === null)>
                    @error('stock')<p class="error">{{ $message }}</p>@enderror
                    <p class="help">تنقص تلقائياً مع كل طلب.</p>
                </div>
                <div class="field">
                    <label for="code">رمز المنتج SKU <span class="muted">(اختياري)</span></label>
                    @if($editing)
                        <input id="code" dir="ltr" readonly value="{{ $product->code }}">
                    @else
                        <input id="code" name="code" dir="ltr" maxlength="64" pattern="[A-Za-z0-9_-]+" value="{{ old('code') }}" placeholder="يُنشأ تلقائياً إذا تركته فارغاً">
                    @endif
                    @error('code')<p class="error">{{ $message }}</p>@enderror
                </div>
            </div>
        </section>

        <section class="panel">
            <input type="hidden" name="options_form" value="1">
            <h2>المقاسات والألوان</h2>
            <p class="sub">يختار الزبون منها عند الطلب، وتظهر لك في تفاصيل الطلب.</p>
            @php($opt = $options ?? ['size' => [], 'color' => []])
            <div class="field">
                <label for="sizes">المقاسات <span class="muted">(اختياري)</span></label>
                <input id="sizes" name="sizes" maxlength="400" value="{{ old('sizes', implode('، ', $opt['size'])) }}" placeholder="مثال: S، M، L، XL أو 38، 39، 40">
                <p class="help">افصل بينها بفاصلة.</p>
            </div>
            <div class="field" style="margin-bottom:0">
                <label for="colors">الألوان <span class="muted">(اختياري)</span></label>
                <input id="colors" name="colors" maxlength="400" value="{{ old('colors', implode('، ', $opt['color'])) }}" placeholder="مثال: أسود، أبيض، كحلي">
                <div class="chips" style="margin-top:8px">
                    @foreach(array_slice(\App\Support\ProductOptions::COLORS, 0, 12, true) as $name => $hex)
                        <button type="button" class="chip add-color" data-color="{{ $name }}"><i style="background:{{ $hex }}"></i>{{ $name }}</button>
                    @endforeach
                </div>
            </div>
            <details class="size-guide-edit" @if(old('size_guide', $sizeGuide ?? '')) open @endif>
                <summary>دليل المقاسات لهذا المنتج <span class="muted">(اختياري)</span></summary>
                <div class="field" style="margin:10px 0 0">
                    <label class="sr" for="size_guide">دليل المقاسات</label>
                    <textarea id="size_guide" name="size_guide" maxlength="2000" rows="5" placeholder="سطر لكل مقاس، والأعمدة مفصولة بـ | مثل:&#10;المقاس | الصدر | الطول&#10;M | 100 سم | 70 سم&#10;L | 106 سم | 72 سم">{{ old('size_guide', $sizeGuide ?? '') }}</textarea>
                    <p class="help">إذا تركته فارغاً يظهر دليل المقاسات العام من الإعدادات ← السياسات (إن وُجد).</p>
                </div>
            </details>
            @php($variantRows = $variants ?? [])
            <div class="variants" data-variants='@json((object) $variantRows)'>
                <input type="hidden" name="track_variants" value="0">
                <label class="switch"><input type="checkbox" name="track_variants" value="1" @checked(old('track_variants', count($variantRows) ? '1' : '0') === '1')><span>مخزون منفصل لكل مقاس ولون<span class="meta" style="display:block;font-weight:400;color:var(--ink-3);font-size:12.5px">مثلاً: عندك 3 من M أسود و0 من L أبيض. الزبون لا يستطيع طلب ما نفد.</span></span></label>
                <div class="vgrid-wrap" hidden><table class="vgrid"><thead></thead><tbody></tbody></table><p class="help">المجموع يصبح «الكمية المتوفرة» للمنتج تلقائياً.</p></div>
            </div>
        </section>

        @php($ex = $extras ?? ['specs' => '', 'tags' => '', 'seo_title' => '', 'seo_description' => '', 'related' => []])
        <section class="panel">
            <h2>تفاصيل إضافية</h2>
            <p class="sub">تظهر في صفحة المنتج وتساعد الزبون وجوجل على فهمه.</p>
            <div class="field">
                <label for="specs">المواصفات <span class="muted">(اختياري)</span></label>
                <textarea id="specs" name="specs" rows="4" maxlength="2000" placeholder="سطر لكل مواصفة، مثل:&#10;الخامة: قطن 100٪&#10;بلد الصنع: تركيا&#10;العناية: غسيل على 30 درجة">{{ old('specs', $ex['specs']) }}</textarea>
            </div>
            <div class="field">
                <label for="tags">كلمات مفتاحية <span class="muted">(اختياري)</span></label>
                <input id="tags" name="tags" maxlength="300" value="{{ old('tags', $ex['tags']) }}" placeholder="مثال: صيفي، هدية، قطن">
                <p class="help">افصل بفاصلة. تساعد البحث في متجرك، وتظهر كروابط في صفحة المنتج.</p>
            </div>
            <div class="field">
                <span class="label">«اشتريه مع» <span class="muted">(حتى {{ \App\Support\ProductExtras::MAX_RELATED }} منتجات)</span></span>
                @php($chosenRelated = array_map('strval', (array) old('related', $ex['related'])))
                @if(count($relatedChoices ?? []))
                    <select name="related[]" multiple size="5" aria-label="منتجات مقترحة مع هذا المنتج" data-limit="{{ \App\Support\ProductExtras::MAX_RELATED }}">
                        @foreach($relatedChoices as $rid => $rlabel)<option value="{{ $rid }}" @selected(in_array((string) $rid, $chosenRelated, true))>{{ $rlabel }}</option>@endforeach
                    </select>
                    <p class="help">تظهر تحت زر الطلب ليضيفها الزبون بضغطة. اضغط Ctrl (أو ⌘) لاختيار أكثر من منتج.</p>
                @else<p class="help">أضف منتجات أخرى أولاً.</p>@endif
            </div>
            <details class="size-guide-edit" @if(old('seo_title', $ex['seo_title']) || old('seo_description', $ex['seo_description'])) open @endif>
                <summary>الظهور في جوجل <span class="muted">(اختياري)</span></summary>
                <div class="field" style="margin:10px 0 0"><label for="seo_title">عنوان الصفحة</label><input id="seo_title" name="seo_title" maxlength="70" value="{{ old('seo_title', $ex['seo_title']) }}" placeholder="يُستخدم اسم المنتج إذا تركته فارغاً"></div>
                <div class="field" style="margin:10px 0 0"><label for="seo_description">وصف قصير لجوجل</label><textarea id="seo_description" name="seo_description" rows="2" maxlength="170">{{ old('seo_description', $ex['seo_description']) }}</textarea><p class="help">حتى 160 حرفاً تقريباً.</p></div>
            </details>
        </section>

        <section class="panel">
            <h2>عروض الكمية والعرض المحدود</h2>
            <p class="sub">مثال: قطعتين بـ 150 ₪ بدل 178. يظهر للزبون كخيارات جاهزة ويُحسب تلقائياً.</p>
            @php($tierRows = old('tiers') ?: collect($tiers ?? [])->map(fn ($t, $q) => ['qty' => $q, 'total' => $t])->values()->all())
            @for($t = 0; $t < 3; $t++)
                <div class="row-2 tier-row">
                    <div class="field"><label for="tq{{ $t }}">الكمية</label><input id="tq{{ $t }}" type="number" min="2" max="20" name="tiers[{{ $t }}][qty]" value="{{ $tierRows[$t]['qty'] ?? '' }}" placeholder="{{ $t + 2 }}"></div>
                    <div class="field"><label for="tt{{ $t }}">السعر الإجمالي لهذه الكمية</label><div class="money"><input id="tt{{ $t }}" type="number" step="0.01" min="0" name="tiers[{{ $t }}][total]" value="{{ $tierRows[$t]['total'] ?? '' }}"></div></div>
                </div>
            @endfor
            @error('tiers.*.qty')<p class="error">{{ $message }}</p>@enderror
            @error('tiers.*.total')<p class="error">{{ $message }}</p>@enderror
            <div class="row-2">
                <div class="field" style="margin-bottom:0">
                    <label for="offer_ends">ينتهي العرض في <span class="muted">(اختياري)</span></label>
                    <input id="offer_ends" type="datetime-local" name="offer_ends" value="{{ old('offer_ends', !empty($offerEnds) ? \Illuminate\Support\Carbon::parse($offerEnds)->format('Y-m-d\TH:i') : '') }}">
                    @error('offer_ends')<p class="error">{{ $message }}</p>@enderror
                    <p class="help">يظهر عدّاد تنازلي حقيقي حتى هذا الوقت.</p>
                </div>
                <div class="field" style="margin-bottom:0">
                    <label for="badge">شارة على المنتج <span class="muted">(اختياري)</span></label>
                    <input id="badge" name="badge" maxlength="24" value="{{ old('badge', $badge ?? '') }}" placeholder="مثال: الأكثر طلباً">
                </div>
            </div>
        </section>
    </div>

    <div class="stack">
        <section class="panel">
            <h2>الظهور في المتجر</h2>
            @if($editing)
                <div class="field" style="margin-top:12px">
                    <label class="switch"><input type="hidden" name="status" value="0"><input type="checkbox" name="status" value="1" @checked((string) old('status', $product->status) === '1')>منشور في المتجر</label>
                    <p class="help">أوقفه لإخفاء المنتج عن الزبائن دون حذفه.</p>
                </div>
            @else
                <p class="sub">انشر المنتج الآن، أو احفظه مسودة وأكمله لاحقاً.</p>
            @endif
            <input type="hidden" name="categories_form" value="1">
            <div class="field">
                <span class="label">الأقسام</span>
                @php($chosen = array_map('strval', (array) old('categories', $currentCategories ?? [])))
                @if(count($categories))
                    <div class="chips">
                        @foreach($categories as $category)
                            <label class="chip"><input type="checkbox" name="categories[]" value="{{ $category->id }}" @checked(in_array((string) $category->id, $chosen, true))><span>{{ $category->label }}</span></label>
                        @endforeach
                    </div>
                @else
                    <p class="help">لا توجد أقسام بعد.</p>
                @endif
                <p class="help"><a class="link" href="{{ route('mawkeb.categories') }}">إدارة الأقسام</a></p>
            </div>
            <div class="form-foot" style="flex-direction:column;align-items:stretch">
                @if($editing)
                    <button class="btn block" type="submit">حفظ التغييرات</button>
                @else
                    <button class="btn block" type="submit" name="status" value="1">نشر المنتج</button>
                    <button class="btn ghost block" type="submit" name="status" value="0">حفظ كمسودة</button>
                @endif
                <a class="btn ghost block" href="{{ route('mawkeb.products') }}">إلغاء</a>
            </div>
        </section>
        @if($editing)
            <section class="panel">
                <h2>إجراءات</h2>
                <p class="sub">أنشئ نسخة لمنتج مشابه، أو احذف المنتج نهائياً.</p>
                <div style="display:flex;gap:8px;flex-wrap:wrap">
                    <button class="btn small ghost" type="submit" form="duplicate-form">نسخ المنتج</button>
                    <button class="btn small ghost" type="submit" form="delete-form" style="color:var(--bad)">حذف</button>
                </div>
            </section>
            <section class="panel">
                <h2>في المتجر</h2>
                <p class="sub">شاهد المنتج كما يراه الزبون.</p>
                <a class="link" target="_blank" rel="noopener" href="{{ route('aimeos_home', ['locale' => 'ar', 'site' => $site->code]) }}">فتح المتجر</a>
            </section>
        @endif
    </div>
</div>
@push('scripts')
<script>
(function () {
    var box = document.querySelector('.variants'); if (!box) return;
    var toggle = box.querySelector('input[type=checkbox]'), wrap = box.querySelector('.vgrid-wrap'), head = box.querySelector('thead'), body = box.querySelector('tbody');
    var sizes = document.getElementById('sizes'), colors = document.getElementById('colors'), stock = document.getElementById('stock');
    var saved = JSON.parse(box.dataset.variants || '{}'), typed = {};
    var list = function (el) { var seen = {}; return el.value.split(/[,،\n]+/).map(function (v) { return v.trim(); }).filter(function (v) { var k = v.toLowerCase(); if (!v || seen[k]) return false; seen[k] = 1; return true; }).slice(0, 20); };
    var key = function (s, c) { return (s || '').toLowerCase() + '|' + (c || '').toLowerCase(); };
    function sum() { var t = 0; body.querySelectorAll('input').forEach(function (i) { t += Math.max(0, parseInt(i.value || '0', 10) || 0); }); if (stock && toggle.checked) stock.value = t; }
    function render() {
        body.querySelectorAll('input').forEach(function (i) { typed[i.dataset.key] = i.value; });
        var S = list(sizes), C = list(colors), on = toggle.checked && (S.length || C.length);
        wrap.hidden = !on; if (stock) { stock.readOnly = !!on; stock.classList.toggle('is-computed', !!on); }
        if (!on) return;
        var s = S.length ? S : [''], c = C.length ? C : [''];
        head.innerHTML = '<tr><th></th>' + c.map(function (x) { return '<th>' + (x || 'الكمية') + '</th>'; }).join('') + '</tr>';
        body.innerHTML = s.map(function (sz, i) {
            return '<tr><th>' + (sz || 'الكمية') + '</th>' + c.map(function (cl, j) {
                var k = key(sz, cl), v = typed[k] !== undefined ? typed[k] : (saved[k] !== undefined ? saved[k] : 0);
                return '<td><input type="number" min="0" max="1000000" inputmode="numeric" name="variant_stock[' + i + '][' + j + ']" data-key="' + k + '" value="' + v + '" aria-label="' + (sz + ' ' + cl).trim() + '"></td>';
            }).join('') + '</tr>';
        }).join('');
        sum();
    }
    body.addEventListener('input', sum);
    [toggle, sizes, colors].forEach(function (el) { el.addEventListener('input', render); el.addEventListener('change', render); });
    document.querySelectorAll('.add-color').forEach(function (b) { b.addEventListener('click', function () { setTimeout(render, 0); }); });
    render();
})();
</script>
<script>
document.querySelectorAll('.add-color').forEach(function (b) {
    b.addEventListener('click', function () {
        var input = document.getElementById('colors'), list = input.value.split(/[,،]/).map(function (v) { return v.trim(); }).filter(Boolean);
        if (list.indexOf(b.dataset.color) === -1) list.push(b.dataset.color);
        input.value = list.join('، ');
    });
});
(function () {
    var input = document.getElementById('images'), box = document.getElementById('image-previews');
    if (!input || !box) return;
    input.addEventListener('change', function () {
        box.innerHTML = '';
        Array.prototype.slice.call(input.files || [], 0, 8).forEach(function (file) {
            var img = document.createElement('img'); img.src = URL.createObjectURL(file); img.alt = '';
            var wrap = document.createElement('span'); wrap.className = 'gimg'; wrap.appendChild(img); box.appendChild(wrap);
        });
    });
})();
</script>
@endpush
