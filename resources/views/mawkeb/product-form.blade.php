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
            @if(count($categories) > 1)
                <div class="field">
                    <label for="category">التصنيف</label>
                    <select name="category" id="category">
                        <option value="">بدون تصنيف محدد</option>
                        @foreach($categories as $category)<option value="{{ $category->id }}" @selected((string) old('category', $currentCategory ?? '') === (string) $category->id)>{{ $category->label === 'Home' ? 'الرئيسية' : $category->label }}</option>@endforeach
                    </select>
                    @error('category')<p class="error">{{ $message }}</p>@enderror
                </div>
            @endif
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
