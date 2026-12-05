<label for="original_price">السعر قبل الخصم بالشيكل (اختياري)</label>
<input id="original_price" name="original_price" type="number" min="0" step="0.01" max="999999" value="{{ old('original_price', $originalPrice ?? null) }}" @disabled(isset($product) && $price === null)>
@error('original_price')<p class="error">{{ $message }}</p>@enderror
<label for="image">إضافة صورة للمنتج</label>
<input id="image" name="image" type="file" accept="image/jpeg,image/png"><small>JPG أو PNG حتى ٢ ميغابايت.</small>
@error('image')<p class="error">{{ $message }}</p>@enderror
<label for="category">إضافة المنتج إلى تصنيف</label>
<select name="category" id="category"><option value="">اختر تصنيفاً</option>
@foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('category') == $category->id)>{{ $category->label }}</option>@endforeach</select>
@error('category')<p class="error">{{ $message }}</p>@enderror
