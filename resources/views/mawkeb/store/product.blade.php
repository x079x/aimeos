@extends('layouts.store')
@php
    $site = $siteItem; $code = $site->getCode();
    $brand = \App\Support\StoreBrand::from($site);
    $images = $product['images'] ?: array_filter([$product['image']]);
    $params = ['locale' => 'ar', 'site' => $code];
    $stockClass = !$product['in_stock'] ? 'out' : ($product['stock'] !== null && $product['stock'] <= 5 ? 'low' : '');
    $unit = (float) $product['price'];
    $offers = [1 => $unit] + $product['tiers'];
    $oldQty = (int) old('qty', 1);
    $inline = $brand['order_form'] === 'inline' && $codEnabled && count($zones);
    $rev = $product['reviews'];
    $money = fn ($v) => \App\Support\Storefront::money((float) $v);
    $sizeGuide = $product['size_guide'] !== '' ? $product['size_guide'] : (count($product['options']['size'] ?? []) ? (\App\Support\StoreBrand::from($siteItem)['size_guide'] ?? '') : '');
    $guideRows = array_values(array_filter(array_map(fn ($l) => array_map('trim', explode('|', $l)), preg_split('/\r?\n/', $sizeGuide)), fn ($r) => implode('', $r) !== ''));
@endphp
@section('title', $product['seo_title'] ?: $product['name'])
@section('description', $product['seo_description'] ?: \Illuminate\Support\Str::limit($product['description'], 155))
@push('head')
@php
    $ld = ['@context' => 'https://schema.org', '@type' => 'Product', 'name' => $product['name'], 'sku' => $product['code'],
        'url' => route('mawkeb.store.product', $params + ['id' => $product['id'], 'slug' => $product['slug']]),
        'image' => array_values(array_slice($images, 0, 5)), 'description' => \Illuminate\Support\Str::limit($product['seo_description'] ?: $product['description'], 500, ''),
        'brand' => ['@type' => 'Brand', 'name' => \App\Support\StoreBrand::name($site)]];
    if ($product['price'] !== null) {
        $ld['offers'] = ['@type' => 'Offer', 'price' => number_format($product['price'], 2, '.', ''), 'priceCurrency' => 'ILS',
            'availability' => $product['in_stock'] ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock', 'url' => $ld['url'],
            'itemCondition' => 'https://schema.org/NewCondition'];
    }
    if ($rev['count']) { $ld['aggregateRating'] = ['@type' => 'AggregateRating', 'ratingValue' => $rev['avg'], 'reviewCount' => $rev['count']]; }
    $crumbs = [['@type' => 'ListItem', 'position' => 1, 'name' => 'الرئيسية', 'item' => route('aimeos_home', $params)]];
    foreach ($product['categories'] as $i => $c) { $crumbs[] = ['@type' => 'ListItem', 'position' => $i + 2, 'name' => $c['label'], 'item' => route('mawkeb.store.category', $params + ['id' => $c['id'], 'slug' => \App\Support\Storefront::slug($c['label']) ?: 'c'])]; }
@endphp
<script type="application/ld+json">{!! json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $crumbs], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endpush
@if($images)@section('og_image', $images[0])@endif
@section('body_class', 'has-buybar')

@section('content')
<div class="wrap">
    <nav class="crumbs" aria-label="مسار التنقل"><a href="{{ route('aimeos_home', $params) }}">الرئيسية</a>@foreach($product['categories'] as $c) / <a href="{{ route('mawkeb.store.category', $params + ['id' => $c['id'], 'slug' => \App\Support\Storefront::slug($c['label']) ?: 'c']) }}">{{ $c['label'] }}</a>@endforeach</nav>
    @error('cart')<div class="alert" role="alert" style="margin-top:14px">{{ $message }}</div>@enderror
    <div class="pdp">
        <div class="gallery">
            @if($images)
                <div class="g-track" id="g-track" tabindex="0" aria-label="صور المنتج">
                    @foreach($images as $i => $img)
                        <button type="button" class="g-slide" data-zoom="{{ $i }}" aria-label="تكبير الصورة {{ $i + 1 }}"><img src="{{ $img }}" alt="{{ $i === 0 ? $product['name'] : '' }}" @if($i === 0) fetchpriority="high" @else loading="lazy" @endif decoding="async"></button>
                    @endforeach
                </div>
                @if(count($images) > 1)
                    <div class="g-dots" aria-hidden="true">@foreach($images as $i => $img)<i @if($i === 0) class="on" @endif></i>@endforeach</div>
                    <div class="thumbs">
                        @foreach($images as $i => $img)
                            <button type="button" data-to="{{ $i }}" @if($i === 0) aria-current="true" @endif aria-label="عرض الصورة {{ $i + 1 }}"><img src="{{ $img }}" alt="" loading="lazy"></button>
                        @endforeach
                    </div>
                @endif
                <span class="g-zoom" aria-hidden="true">@include('mawkeb.partials.icon', ['name' => 'zoom'])</span>
            @else
                <div class="g-track"><span class="g-slide ph">@include('mawkeb.partials.icon', ['name' => 'image'])</span></div>
            @endif
        </div>

        <div>
            @if($product['badge'] || $product['discount'])
                <div class="top-badges">@if($product['discount'])<span>خصم {{ $product['discount'] }}٪</span>@endif @if($product['badge'])<span>{{ $product['badge'] }}</span>@endif</div>
            @endif
            <div class="title-row"><h1>{{ $product['name'] }}</h1><button class="fav-btn" type="button" data-fav="{{ $product['id'] }}" aria-pressed="false" aria-label="أضف إلى المفضلة">@include('mawkeb.partials.icon', ['name' => 'heart'])</button></div>
            @if($rev['count'] && $brand['show_reviews'])<a href="#reviews">@include('mawkeb.store.partials.stars', ['rating' => $rev['avg'], 'count' => $rev['count']])</a>@endif
            <div class="price num" style="margin-top:8px">
                @if($product['price'] !== null)<b>{{ $money($product['price']) }} ₪</b>@endif
                @if($product['original'])<s>{{ $money($product['original']) }} ₪</s><span class="save">وفّر {{ $money($product['original'] - $product['price']) }} ₪</span>@endif
            </div>
            <p class="stock {{ $stockClass }}">
                @if(!$product['in_stock'])نفدت الكمية حالياً
                @elseif($stockClass === 'low')بقي {{ $product['stock'] }} قطع فقط
                @else متوفر وجاهز للتوصيل @endif
            </p>
            @if($product['offer_ends'])
                <div class="countdown" data-ends="{{ \Illuminate\Support\Carbon::parse($product['offer_ends'])->toIso8601String() }}" role="timer" aria-live="off">
                    <span>العرض ينتهي خلال</span>
                    <span class="t num"><i data-u="d">0<small>يوم</small></i><i data-u="h">0<small>ساعة</small></i><i data-u="m">0<small>دقيقة</small></i><i data-u="s">0<small>ثانية</small></i></span>
                </div>
            @endif

            <form id="buy-form" method="post" action="{{ $inline ? route('mawkeb.store.quick', $params + ['id' => $product['id']]) : route('mawkeb.store.cart.add', $params) }}" data-ajax="{{ $inline ? 'order' : 'cart' }}" @if($inline) data-lead="{{ route('mawkeb.store.lead', $params) }}" data-lead-product="{{ $product['id'] }}" @endif novalidate>@csrf
                @unless($inline)<div data-alert-slot></div>@endunless
                <input type="hidden" name="product" value="{{ $product['id'] }}">
                <input type="hidden" name="token" value="{{ $token }}">

                @if(count($offers) > 1)
                    <div class="offers" role="radiogroup" aria-label="العروض">
                        @foreach($offers as $qty => $total)
                            @php($full = $unit * $qty)
                            <label class="offer">
                                <input type="radio" name="offer" value="{{ $qty }}" data-qty="{{ $qty }}" data-total="{{ $total * ($qty === 1 ? 1 : 1) }}" @checked($oldQty === $qty || ($qty === 1 && !isset($offers[$oldQty])))>
                                <span class="offer-body">
                                    <span><b>{{ $qty === 1 ? 'قطعة واحدة' : ($qty === 2 ? 'قطعتين' : $qty.' قطع') }}</b>@if($qty > 1 && $full > $total)<small>وفّر {{ $money($full - $total) }} ₪</small>@endif</span>
                                    <span class="p num">{{ $money($total) }} ₪@if($qty > 1 && $full > $total)<s>{{ $money($full) }} ₪</s>@endif</span>
                                </span>
                                @if($qty > 1 && $loop->index === 1)<em class="ribbon">الأكثر طلباً</em>@endif
                            </label>
                        @endforeach
                    </div>
                @endif

                @foreach(['size' => 'المقاس', 'color' => 'اللون'] as $type => $label)
                    @if(count($product['options'][$type]))
                        <div class="opt-group @error($type) has-err @enderror">
                            <div class="opt-head"><b id="lbl-{{ $type }}">{{ $label }}</b>@if($type === 'size' && $sizeGuide !== '')<button type="button" class="link-btn" data-open-guide>دليل المقاسات</button>@endif</div>
                            <div class="opts" role="radiogroup" aria-labelledby="lbl-{{ $type }}">
                                @foreach($product['options'][$type] as $o)
                                    <label class="opt"><input type="radio" name="{{ $type }}" value="{{ $o['id'] }}" data-label="{{ mb_strtolower($o['label']) }}" required @checked(old($type) === $o['id'] || (count($product['options'][$type]) === 1))><span>@if($o['hex'])<i style="background:{{ $o['hex'] }}"></i>@endif{{ $o['label'] }}</span></label>
                                @endforeach
                            </div>
                            @error($type)<p class="err">{{ $message }}</p>@enderror
                        </div>
                    @endif
                @endforeach

                <div class="buy" style="margin-top:18px">
                    @if(!empty($product['variants']))<p class="variant-left" id="variant-left" aria-live="polite" hidden></p>@endif
                    <div class="qty" data-qty>
                        <button type="button" data-step="1" aria-label="زيادة الكمية">+</button>
                        <input type="number" name="qty" id="qty" value="{{ $oldQty }}" min="1" max="{{ min(50, $product['stock'] ?? 50) ?: 1 }}" inputmode="numeric" aria-label="الكمية">
                        <button type="button" data-step="-1" aria-label="إنقاص الكمية">−</button>
                    </div>
                    @unless($inline)
                        <button class="btn" type="submit" name="buy" value="1" @disabled(!$product['in_stock'])>اطلب الآن</button>
                        <button class="btn line" type="submit" @disabled(!$product['in_stock'])>@include('mawkeb.partials.icon', ['name' => 'bag'])أضف إلى السلة</button>
                    @endunless
                </div>

                @if($inline && $product['in_stock'])
                    <section class="order-box" id="order" aria-labelledby="order-title">
                        <h2 id="order-title">اطلب الآن، والدفع عند الاستلام</h2>
                        <p class="sub">اكتب بياناتك وسنتواصل معك لتأكيد الطلب.</p>
                        <div data-alert-slot>@if($errors->has('checkout') || $errors->has('qty'))<div class="alert" role="alert">{{ $errors->first('checkout') ?: $errors->first('qty') }}</div>@endif</div>
                        <div class="trap" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
                        <div class="field @error('name') has-err @enderror"><label for="name">الاسم الكامل</label><input id="name" name="name" autocomplete="name" required maxlength="80" value="{{ old('name') }}">@error('name')<div class="err">{{ $message }}</div>@enderror</div>
                        <div class="field @error('phone') has-err @enderror"><label for="phone">رقم الهاتف</label><input id="phone" name="phone" type="tel" inputmode="numeric" autocomplete="tel-national" dir="ltr" style="text-align:right" placeholder="05XXXXXXXX" required maxlength="14" data-local-phone aria-describedby="phone-hint" value="{{ old('phone') }}"><div class="hint" id="phone-hint">رقم الجوال المحلي، 10 أرقام يبدأ بـ 05</div>@error('phone')<div class="err">{{ $message }}</div>@enderror</div>
                        <div class="field @error('region') has-err @enderror">
                            <label for="region">منطقة التوصيل</label>
                            <select id="region" name="region" required>
                        <option value="">اختر منطقتك</option>
                        @foreach($zones as $zoneCode => $zone)
                            <option value="{{ $zoneCode }}" data-fee="{{ $zone['fee'] }}" @selected(old('region') === $zoneCode)>{{ $zone['label'] }} — {{ $zone['fee'] > 0 ? \App\Support\Storefront::money($zone['fee']).' ₪' : 'توصيل مجاني' }}</option>
                        @endforeach
                    </select>
                            @error('region')<div class="err">{{ $message }}</div>@enderror
                        </div>
                        <div class="row2">
                            <div class="field @error('city') has-err @enderror"><label for="city">المدينة / البلدة</label><input id="city" name="city" autocomplete="address-level2" required maxlength="60" value="{{ old('city') }}">@error('city')<div class="err">{{ $message }}</div>@enderror</div>
                            <div class="field @error('address') has-err @enderror"><label for="address">العنوان بالتفصيل</label><input id="address" name="address" autocomplete="street-address" required maxlength="160" placeholder="الحي، الشارع، أقرب معلم" value="{{ old('address') }}">@error('address')<div class="err">{{ $message }}</div>@enderror</div>
                        </div>
                        <div class="field"><label for="notes">ملاحظات <span class="muted">(اختياري)</span></label><input id="notes" name="notes" maxlength="500" value="{{ old('notes') }}"></div>
                        <details class="coupon-inline" @if(old('coupon') || $errors->has('coupon')) open @endif>
                            <summary>عندك كود خصم؟</summary>
                            <div class="field @error('coupon') has-err @enderror" style="margin-top:8px"><label class="sr" for="coupon">كود الخصم</label><input id="coupon" name="coupon" dir="ltr" maxlength="40" autocomplete="off" placeholder="SALE10" value="{{ old('coupon') }}">@error('coupon')<p class="err">{{ $message }}</p>@else<p class="muted small" style="margin:4px 0 0">يُخصم من المبلغ عند تأكيد الطلب.</p>@enderror</div>
                        </details>
                        @php($withPick = array_values(array_filter($with ?? [], fn ($w) => $w['in_stock'] && !$w['has_options'])))
                        @if(count($withPick))
                            <fieldset class="buy-with">
                                <legend>اشتريه مع</legend>
                                @foreach($withPick as $w)
                                    <label class="bw-item"><input type="checkbox" name="with[]" value="{{ $w['id'] }}" data-with-price="{{ $w['price'] }}" @checked(in_array($w['id'], (array) old('with', []), true))>
                                        @if($w['image'])<img src="{{ $w['image'] }}" alt="" loading="lazy">@endif<span>{{ $w['name'] }}</span><b class="num">+{{ $money($w['price']) }} ₪</b></label>
                                @endforeach
                            </fieldset>
                        @endif
                        <div class="sum">
                            <div class="sum-row"><span>المنتج</span><b class="num" id="sum-items">{{ $money($unit) }} ₪</b></div>
                            <div class="sum-row discount" id="sum-discount-row" hidden><span>خصم تلقائي {{ rtrim(rtrim(number_format($autoOffers['percent'] ?? 0, 2), '0'), '.') }}٪</span><b class="num" id="sum-discount"></b></div>
                            <div class="sum-row"><span>التوصيل</span><b class="num" id="sum-fee">اختر المنطقة</b></div>
                            <div class="sum-row total"><span>المجموع عند الاستلام</span><span class="num" id="sum-total">{{ $money($unit) }} ₪</span></div>
                        </div>
                        <button class="btn" type="submit" id="order-submit">تأكيد الطلب</button>
                        <p class="or"><button type="submit" form="cart-form">أو أضف إلى السلة وتابع التسوق</button></p>
                        @if($brand['show_trust'])
                            <div class="trust-row">
                                <div>@include('mawkeb.partials.icon', ['name' => 'cash'])الدفع عند الاستلام</div>
                                <div>@include('mawkeb.partials.icon', ['name' => 'truck'])توصيل مع موكب</div>
                                <div>@include('mawkeb.partials.icon', ['name' => 'return']){{ $brand['return_policy'] ? 'استبدال حسب السياسة' : 'تواصل مباشر' }}</div>
                            </div>
                        @endif
                    </section>
                @endif
            </form>
            @if($inline)
                <form id="cart-form" method="post" action="{{ route('mawkeb.store.cart.add', $params) }}" data-ajax="cart" hidden>@csrf<input type="hidden" name="product" value="{{ $product['id'] }}"></form>
            @endif

            @if($product['description'])
                <div class="desc"><h2>تفاصيل المنتج</h2>{{ $product['description'] }}</div>
            @endif
            @if(count($product['specs']))
                <table class="specs"><caption class="sr">المواصفات</caption><tbody>@foreach($product['specs'] as [$sl, $sv])<tr><th scope="row">{{ $sl }}</th><td>{{ $sv }}</td></tr>@endforeach</tbody></table>
            @endif
            @if(!$product['in_stock'] || !empty($product['variants']))
                <details class="notify" id="notify" @if(!$product['in_stock'] || session('notify_sent')) open @endif>
                    <summary>@include('mawkeb.partials.icon', ['name' => 'bell'])<span>{{ $product['in_stock'] ? 'مقاسك أو لونك غير متوفر؟ بلغني عند توفره' : 'بلغني عندما يتوفر' }}</span></summary>
                    @if(session('notify_sent'))<p class="ok-note" role="status">{{ session('notify_sent') }}</p>@else
                    <form method="post" action="{{ route('mawkeb.store.notify', $params + ['id' => $product['id']]) }}" data-ajax="notify" novalidate>@csrf
                        @if(count($product['options']['size']) || count($product['options']['color']))
                            <div class="row2">
                                @foreach(['size' => 'المقاس', 'color' => 'اللون'] as $ot => $ol)
                                    @if(count($product['options'][$ot]))<div class="field"><label for="nt-{{ $ot }}">{{ $ol }}</label><select id="nt-{{ $ot }}" name="{{ $ot }}"><option value="">أي {{ $ol }}</option>@foreach($product['options'][$ot] as $o)<option>{{ $o['label'] }}</option>@endforeach</select></div>@endif
                                @endforeach
                            </div>
                        @endif
                        <div class="row2">
                            <div class="field"><label for="nt-name">الاسم <span class="muted">(اختياري)</span></label><input id="nt-name" name="name" maxlength="80"></div>
                            <div class="field"><label for="nt-phone">رقم الجوال</label><input id="nt-phone" name="phone" type="tel" inputmode="numeric" maxlength="14" placeholder="05XXXXXXXX" data-local-phone dir="ltr" style="text-align:right" required></div>
                        </div>
                        <div data-alert-slot></div>
                        <button class="btn dark" type="submit">بلغوني</button>
                    </form>@endif
                </details>
            @endif
            @if(count($product['tags']))
                <p class="tag-row">@foreach($product['tags'] as $tg)<a href="{{ route('aimeos_home', $params + ['q' => $tg]) }}">#{{ $tg }}</a>@endforeach</p>
            @endif
            @if($brand['shipping_policy'])<details class="info"><summary>التوصيل</summary><p>{{ $brand['shipping_policy'] }}</p></details>@endif
            @if($brand['return_policy'])<details class="info"><summary>الاستبدال والاسترجاع</summary><p>{{ $brand['return_policy'] }}</p></details>@endif
            @if($brand['whatsapp'])<p style="margin-top:16px"><a class="btn wa" style="width:100%" href="{{ \App\Support\StoreBrand::whatsappLink($brand['whatsapp'], 'مرحباً، أريد الاستفسار عن: '.$product['name']) }}" target="_blank" rel="noopener">@include('mawkeb.partials.icon', ['name' => 'whatsapp'])اسألنا على واتساب</a></p>@endif
        </div>
    </div>
</div>

@if($brand['show_reviews'])
<section class="reviews" id="reviews">
    <div class="wrap">
        <div class="row-head"><h2>آراء الزبائن</h2></div>
        @if($rev['count'])
            <div class="rev-summary"><span class="big num">{{ $rev['avg'] }}</span><div>@include('mawkeb.store.partials.stars', ['rating' => $rev['avg'], 'count' => null])<div class="muted">{{ $rev['count'] }} تقييم من زبائن اشتروا المنتج</div></div></div>
            <div class="rev-list">
                @foreach($rev['items'] as $r)
                    <article class="rev">
                        <div style="display:flex;justify-content:space-between;gap:10px"><b>{{ $r->name }}</b>@include('mawkeb.store.partials.stars', ['rating' => $r->rating, 'count' => null])</div>
                        @if($r->comment)<p>{{ $r->comment }}</p>@endif
                        @if(!empty($r->photos))<div class="rev-photos">@foreach($r->photos as $ph)<a href="{{ $ph }}" target="_blank" rel="noopener"><img src="{{ $ph }}" alt="صورة من الزبون" loading="lazy"></a>@endforeach</div>@endif
                        @if($r->response)<div class="reply"><b>رد المتجر:</b> {{ $r->response }}</div>@endif
                    </article>
                @endforeach
            </div>
        @else
            <p class="muted">لا توجد تقييمات بعد. التقييمات هنا من زبائن طلبوا المنتج فعلاً.</p>
        @endif
        @if(session('review_sent'))<div class="ok-note" role="status" style="margin-top:16px">شكراً لك! سيظهر تقييمك بعد مراجعة المتجر.</div>@endif
        <details class="rev-form" @if($errors->review->any()) open @endif>
            <summary>اشتريت هذا المنتج؟ أضف تقييمك</summary>
            <form method="post" action="{{ route('mawkeb.store.review', $params + ['id' => $product['id']]) }}" style="margin-top:14px" enctype="multipart/form-data">@csrf
                @if($errors->review->any())<div class="alert" role="alert">{{ $errors->review->first() }}</div>@endif
                <div class="field"><span class="label" style="display:block;font-weight:700;margin-bottom:6px">تقييمك</span>
                    <div class="star-input">@for($s = 5; $s >= 1; $s--)<input type="radio" id="rs{{ $s }}" name="rating" value="{{ $s }}" @checked((int) old('rating') === $s)><label for="rs{{ $s }}" title="{{ $s }} نجوم">★</label>@endfor</div>
                </div>
                <div class="row2">
                    <div class="field"><label for="rv-order">رقم الطلب</label><input id="rv-order" name="order" inputmode="numeric" value="{{ old('order') }}" required></div>
                    <div class="field"><label for="rv-phone">رقم الهاتف المستخدم في الطلب</label><input id="rv-phone" name="phone" type="tel" inputmode="numeric" maxlength="10" placeholder="05XXXXXXXX" data-local-phone dir="ltr" style="text-align:right" value="{{ old('phone') }}" required></div>
                </div>
                <div class="field"><label for="rv-name">الاسم الظاهر</label><input id="rv-name" name="review_name" maxlength="60" value="{{ old('review_name') }}" required></div>
                <div class="field"><label for="rv-comment">رأيك <span class="muted">(اختياري)</span></label><textarea id="rv-comment" name="comment" maxlength="600">{{ old('comment') }}</textarea></div>
                <div class="field"><label for="rv-photos">صور المنتج عندك <span class="muted">(اختياري، حتى 3)</span></label><input id="rv-photos" name="photos[]" type="file" accept="image/jpeg,image/png,image/webp" multiple></div>
                <button class="btn dark" type="submit">إرسال التقييم</button>
            </form>
        </details>
    </div>
</section>
@endif

@php($withLinks = array_values(array_filter($with ?? [], fn ($w) => !(!$w['has_options'] && $w['in_stock'] && $inline && $product['in_stock']))))
@if(count($withLinks))
    <section class="section" style="border-top:1px solid var(--line)">
        <div class="wrap">
            <div class="row-head"><h2>يُشترى معه عادةً</h2></div>
            <div class="grid">@foreach($withLinks as $p)@include('mawkeb.store.partials.card')@endforeach</div>
        </div>
    </section>
@endif
<section class="section recent" data-recent="{{ route('mawkeb.store.cards', $params) }}" data-current="{{ $product['id'] }}" hidden style="border-top:1px solid var(--line)">
    <div class="wrap"><div class="row-head"><h2>شاهدتها مؤخراً</h2></div><div data-recent-grid></div></div>
</section>
@if(count($related))
    <section class="section" style="border-top:1px solid var(--line)">
        <div class="wrap">
            <div class="row-head"><h2>قد يعجبك أيضاً</h2></div>
            <div class="grid">@foreach($related as $p)@include('mawkeb.store.partials.card')@endforeach</div>
        </div>
    </section>
@endif

@if($sizeGuide !== '')
    <dialog class="guide" id="size-guide" aria-labelledby="guide-title">
        <div class="guide-head"><h2 id="guide-title">دليل المقاسات</h2><button class="icon-btn" type="button" data-close-guide aria-label="إغلاق">@include('mawkeb.partials.icon', ['name' => 'close'])</button></div>
        @if(count($guideRows) > 1 && count($guideRows[0]) > 1)
            <div class="guide-table"><table>
                <thead><tr>@foreach($guideRows[0] as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
                <tbody>@foreach(array_slice($guideRows, 1) as $r)<tr>@foreach($r as $c)<td>{{ $c }}</td>@endforeach</tr>@endforeach</tbody>
            </table></div>
        @else
            <p style="white-space:pre-line">{{ $sizeGuide }}</p>
        @endif
        <p class="muted small" style="margin-top:14px">غير متأكد من مقاسك؟ راسل المتجر قبل الطلب.</p>
    </dialog>
@endif
<div class="buybar">
    <div class="bb-info">
        <b class="num">@if($product['price'] !== null){{ $money($product['price']) }} ₪@endif</b>
        <span>{{ $product['name'] }}</span>
    </div>
    @if($inline && $product['in_stock'])
        <a class="btn" href="#order" id="buybar-cta">اطلب الآن</a>
    @else
        <button class="btn" type="submit" form="buy-form" name="buy" value="1" @disabled(!$product['in_stock'])>{{ $product['in_stock'] ? 'اطلب الآن' : 'غير متوفر' }}</button>
    @endif
</div>

@if($images)
    <div class="lightbox" id="lightbox" role="dialog" aria-modal="true" aria-label="صور المنتج" hidden>
        <button class="icon-btn lb-close" type="button" aria-label="إغلاق">@include('mawkeb.partials.icon', ['name' => 'close'])</button>
        <div class="lb-track">@foreach($images as $img)<div class="lb-slide"><img src="{{ $img }}" alt="" loading="lazy"></div>@endforeach</div>
    </div>
@endif
@endsection

@push('scripts')
<script>window.mkTrack('ViewContent', {value: {{ json_encode(round((float) ($product['price'] ?? 0), 2)) }}, ids: [@json((string) $product['id'])]});</script>
<script>
(function () {
    var track = document.getElementById('g-track');
    if (track) {
        var slides = track.querySelectorAll('.g-slide'), dots = document.querySelectorAll('.g-dots i'), thumbs = document.querySelectorAll('.thumbs button');
        var current = function () { return Math.round(Math.abs(track.scrollLeft) / track.clientWidth); };
        var mark = function () { var k = current(); dots.forEach(function (d, j) { d.classList.toggle('on', j === k); }); thumbs.forEach(function (t, j) { t.setAttribute('aria-current', j === k ? 'true' : 'false'); }); };
        track.addEventListener('scroll', function () { window.requestAnimationFrame(mark); }, {passive: true});
        thumbs.forEach(function (t) { t.addEventListener('click', function () { slides[+t.dataset.to].scrollIntoView({behavior: 'smooth', block: 'nearest', inline: 'start'}); }); });
        var lb = document.getElementById('lightbox');
        if (lb) {
            var lbt = lb.querySelector('.lb-track');
            var close = function () { lb.hidden = true; document.body.classList.remove('locked'); };
            slides.forEach(function (sl) { sl.addEventListener('click', function () {
                lb.hidden = false; document.body.classList.add('locked');
                lbt.children[+sl.dataset.zoom].scrollIntoView({block: 'nearest', inline: 'start'});
                lb.querySelector('.lb-close').focus();
            }); });
            lb.querySelector('.lb-close').addEventListener('click', close);
            lb.addEventListener('click', function (e) { if (e.target.classList.contains('lb-slide')) close(); });
            document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !lb.hidden) close(); });
        }
    }
    var unit = {{ json_encode($unit) }}, offers = {!! json_encode($offers) !!};
    var qty = document.getElementById('qty');
    var fmt = function (n) { return (Math.round(n * 100) / 100).toLocaleString('en-US', {maximumFractionDigits: 2}) + ' ₪'; };
    function itemsTotal(q) {
        // Same rule as Aimeos: the largest tier whose quantity is <= q sets the unit price.
        var best = unit; Object.keys(offers).map(Number).sort(function (a, b) { return a - b; }).forEach(function (t) { if (t <= q) best = offers[t] / t; });
        return best * q;
    }
    var auto = @json(['percent' => (float) ($autoOffers['percent'] ?? 0), 'min' => (float) ($autoOffers['min'] ?? 0), 'free' => (float) ($autoOffers['free_min'] ?? 0)]);
    function update() {
        var q = Math.max(1, parseInt(qty.value, 10) || 1), items = itemsTotal(q);
        document.querySelectorAll('input[name=offer]').forEach(function (r) { r.checked = +r.dataset.qty === q; });
        var si = document.getElementById('sum-items'); if (!si) return;
        document.querySelectorAll('[data-with-price]:checked').forEach(function (c) { items += parseFloat(c.dataset.withPrice) || 0; });
        si.textContent = fmt(items);
        var coupon = document.getElementById('coupon'), off = 0;
        if (auto.percent > 0 && items >= auto.min && !(coupon && coupon.value.trim())) { off = Math.round(items * auto.percent) / 100; }
        var dr = document.getElementById('sum-discount-row'); if (dr) { dr.hidden = !off; document.getElementById('sum-discount').textContent = '−' + fmt(off); }
        var sel = document.getElementById('region'), opt = sel && sel.options[sel.selectedIndex], fee = opt && opt.value ? (parseFloat(opt.dataset.fee) || 0) : null;
        if (fee !== null && auto.free > 0 && items - off >= auto.free) fee = 0;
        document.getElementById('sum-fee').textContent = fee === null ? 'اختر المنطقة' : (fee > 0 ? fmt(fee) : 'مجاناً');
        document.getElementById('sum-total').textContent = fmt(items - off + (fee || 0));
    }
    document.querySelectorAll('[data-with-price]').forEach(function (c) { c.addEventListener('change', update); });
    document.querySelectorAll('input[name=offer]').forEach(function (r) { r.addEventListener('change', function () { qty.value = r.dataset.qty; update(); }); });
    document.querySelectorAll('[data-qty] [data-step]').forEach(function (b) {
        b.addEventListener('click', function () { qty.value = Math.max(1, Math.min(parseInt(qty.max, 10) || 50, (parseInt(qty.value, 10) || 1) + parseInt(b.dataset.step, 10))); update(); });
    });
    qty.addEventListener('input', update);
    var region = document.getElementById('region'); if (region) region.addEventListener('change', update);
    update();
    // copy chosen options into the secondary "add to cart" form
    var cart = document.getElementById('cart-form');
    if (cart) cart.addEventListener('submit', function () {
        cart.querySelectorAll('[data-copy]').forEach(function (h) { h.remove(); });
        var add = function (n, v) { var h = document.createElement('input'); h.type = 'hidden'; h.name = n; h.value = v; h.dataset.copy = '1'; cart.appendChild(h); };
        ['size', 'color'].forEach(function (n) { var c = document.querySelector('#buy-form input[name=' + n + ']:checked'); if (c) add(n, c.value); });
        add('qty', qty.value);
    });
    // mobile buy bar: visible once the buy area has scrolled away, hidden while the order form is on screen
    var bar = document.querySelector('.buybar'), anchor = document.getElementById('buy-form');
    if (bar && anchor && 'IntersectionObserver' in window) {
        var past = false, formVisible = false, box = document.getElementById('order');
        var sync = function () { bar.classList.toggle('show', past && !formVisible); };
        new IntersectionObserver(function (e) { past = !e[0].isIntersecting && e[0].boundingClientRect.top < 0; sync(); }).observe(document.querySelector('.pdp h1'));
        if (box) new IntersectionObserver(function (e) { formVisible = e[0].isIntersecting; sync(); }, {threshold: 0}).observe(box);
    } else if (bar) { bar.classList.add('show'); }
    var guide = document.getElementById('size-guide');
    if (guide && guide.showModal) {
        document.querySelectorAll('[data-open-guide]').forEach(function (b) { b.addEventListener('click', function () { guide.showModal(); }); });
        guide.querySelector('[data-close-guide]').addEventListener('click', function () { guide.close(); });
        guide.addEventListener('click', function (e) { if (e.target === guide) guide.close(); });
    }
    // Stock per size/colour: grey out what is sold out for the current choice.
    var variants = @json((object) ($product['variants'] ?? []));
    if (Object.keys(variants).length) {
        var picked = function (t) { var c = document.querySelector('#buy-form input[name=' + t + ']:checked'); return c ? c.dataset.label : null; };
        var hasType = function (t) { return !!document.querySelector('#buy-form input[name=' + t + ']'); };
        var left = function (s, c) { var k = (s || '') + '|' + (c || ''); return variants[k] === undefined ? 0 : variants[k]; };
        var info = document.getElementById('variant-left');
        var paint = function () {
            ['size', 'color'].forEach(function (t) {
                var other = t === 'size' ? 'color' : 'size', o = picked(other);
                document.querySelectorAll('#buy-form input[name=' + t + ']').forEach(function (inp) {
                    var me = inp.dataset.label, n = 0;
                    if (!hasType(other)) n = t === 'size' ? left(me, '') : left('', me);
                    else if (o !== null) n = t === 'size' ? left(me, o) : left(o, me);
                    else Object.keys(variants).forEach(function (k) { var p = k.split('|'); if ((t === 'size' ? p[0] : p[1]) === me) n += variants[k]; });
                    inp.closest('.opt').classList.toggle('is-out', n <= 0);
                    inp.disabled = n <= 0 && !inp.checked;
                });
            });
            var s = hasType('size') ? picked('size') : '', c = hasType('color') ? picked('color') : '';
            if (info) {
                if (s !== null && c !== null) { var n = left(s || '', c || ''); info.hidden = n > 5; info.textContent = n <= 0 ? 'نفد هذا الاختيار' : 'متبقي ' + n + ' فقط'; info.classList.toggle('out', n <= 0); }
                else info.hidden = true;
            }
        };
        document.querySelectorAll('#buy-form input[name=size], #buy-form input[name=color]').forEach(function (i) { i.addEventListener('change', paint); });
        paint();
    }
    var cd = document.querySelector('.countdown');
    if (cd) {
        var end = new Date(cd.dataset.ends).getTime();
        var tick = function () {
            var s = Math.max(0, Math.floor((end - Date.now()) / 1000));
            if (s === 0) { cd.hidden = true; return; }
            var u = {d: Math.floor(s / 86400), h: Math.floor(s % 86400 / 3600), m: Math.floor(s % 3600 / 60), s: s % 60};
            Object.keys(u).forEach(function (k) { var el = cd.querySelector('[data-u=' + k + ']'); el.firstChild.nodeValue = String(u[k]).padStart(2, '0'); });
        };
        tick(); setInterval(tick, 1000);
    }
})();
</script>
@endpush
