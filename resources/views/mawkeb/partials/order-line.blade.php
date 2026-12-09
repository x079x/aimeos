<div class="order-line">
    <div class="field @error('lines.'.$i.'.product') has-err @enderror" style="margin:0">
        <label class="sr" for="line-{{ $i }}">المنتج</label>
        <select id="line-{{ $i }}" name="lines[{{ $i }}][product]" data-product>
            <option value="">اختر منتجاً</option>
            @foreach($catalog as $p)<option value="{{ $p['id'] }}" @selected((string) ($line['product'] ?? '') === (string) $p['id'])>{{ $p['name'] }}</option>@endforeach
        </select>
        <small class="muted" data-info></small>
        @error('lines.'.$i.'.product')<div class="err">{{ $message }}</div>@enderror
    </div>
    <div class="field @error('lines.'.$i.'.size') has-err @enderror" data-opt="size" hidden style="margin:0">
        <label class="sr" for="size-{{ $i }}">المقاس</label><select id="size-{{ $i }}" name="lines[{{ $i }}][size]" data-value="{{ $line['size'] ?? '' }}"></select>
        @error('lines.'.$i.'.size')<div class="err">{{ $message }}</div>@enderror
    </div>
    <div class="field @error('lines.'.$i.'.color') has-err @enderror" data-opt="color" hidden style="margin:0">
        <label class="sr" for="color-{{ $i }}">اللون</label><select id="color-{{ $i }}" name="lines[{{ $i }}][color]" data-value="{{ $line['color'] ?? '' }}"></select>
        @error('lines.'.$i.'.color')<div class="err">{{ $message }}</div>@enderror
    </div>
    <div class="field @error('lines.'.$i.'.qty') has-err @enderror" style="margin:0">
        <label class="sr" for="qty-{{ $i }}">الكمية</label><input id="qty-{{ $i }}" class="num" type="number" min="1" max="500" name="lines[{{ $i }}][qty]" value="{{ $line['qty'] ?? 1 }}" data-line-qty>
        @error('lines.'.$i.'.qty')<div class="err">{{ $message }}</div>@enderror
    </div>
    <button class="icon-btn" type="button" data-remove-line aria-label="حذف السطر">@include('mawkeb.partials.icon', ['name' => 'trash'])</button>
</div>
