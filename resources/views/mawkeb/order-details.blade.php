@extends('layouts.merchant')
@section('title', 'الطلب رقم '.$order->id)
@section('content')
@php
    $d = (int) $order->statusdelivery; $p = (int) $order->statuspayment;
    $flow = [[-1, 'جديد'], [1, 'قيد الانتظار'], [2, 'قيد التجهيز'], [3, 'تم الإرسال'], [4, 'تم التسليم']];
    $position = \App\Support\OrderStatus::isCanceled($p) ? null : ($d === -1 ? 0 : ($d >= 1 && $d <= 4 ? $d : null));
    $address = collect($addresses)->firstWhere('type', 'delivery') ?? collect($addresses)->first();
    $phone = $address ? trim((string) ($address->mobile ?: $address->telephone)) : '';
    $intl = \App\Support\Phone::international($phone);
    $delivery = collect($services)->firstWhere('type', 'delivery');
    $badge = \App\Support\OrderStatus::badge($d, $p);
    $canceled = \App\Support\OrderStatus::isCanceled($p);
@endphp
<a class="back" href="{{ route('mawkeb.orders') }}">الطلبات</a>
<div class="page-head">
    <div>
        <h1>الطلب رقم {{ $order->id }}</h1>
        <p class="num">{{ \Illuminate\Support\Carbon::parse($order->ctime)->format('Y/m/d H:i') }}</p>
    </div>
    <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
        <span class="badge {{ $badge }}" style="font-size:15px;padding:6px 14px">{{ \App\Support\OrderStatus::deliveryLabel($d, $p) }}</span>
        @if(!$canceled && $d < \App\Support\OrderStatus::DELIVERY_DISPATCHED)<a class="btn ghost small" data-needs="orders.manage" href="{{ route('mawkeb.orders.edit', $order->id) }}">@include('mawkeb.partials.icon', ['name' => 'edit'])تعديل</a>@endif
        @if(\App\Support\Phone::normalize($phone))<a class="btn ghost small" href="{{ route('mawkeb.customers.show', \App\Support\Phone::normalize($phone)) }}">@include('mawkeb.partials.icon', ['name' => 'user'])ملف الزبون</a>@endif
        <a class="btn ghost small" href="{{ route('mawkeb.orders.print', ['id' => $order->id]) }}" target="_blank" rel="noopener">@include('mawkeb.partials.icon', ['name' => 'print'])طباعة</a>
    </div>
</div>

@if($errors->any())<div class="notice bad" role="alert"><span>{{ $errors->first() }}</span></div>@endif

<section class="panel">
    @if($position !== null)
        <div class="route progress" style="--stops:5">
            @foreach($flow as $i => [$value, $label])
                <div class="stop {{ $i < $position ? 'done' : ($i === $position ? 'here' : 'later') }}">
                    <span class="dot">@if($i < $position)@include('mawkeb.partials.icon', ['name' => 'check'])@else{{ $i + 1 }}@endif</span>
                    <span class="name">{{ $label }}</span>
                </div>
            @endforeach
        </div>
    @else
        <div class="notice bad" style="margin:0"><span><b>{{ \App\Support\OrderStatus::deliveryLabel($d, $p) }}</b>{{ $canceled ? 'هذا الطلب ملغي وأعيدت كمياته إلى المخزون.' : 'هذا الطلب خرج من مسار التوصيل العادي.' }}</span></div>
    @endif
    @if(\App\Support\OrderStatus::isOperational($d, $p) && !$canceled)
        <form data-needs="orders.manage" class="toolbar" style="margin:18px 0 0;padding-top:16px;border-top:1px dashed var(--line)" method="post" action="{{ route('mawkeb.orders.delivery', $order->id) }}">@csrf @method('PATCH')
            <input type="hidden" name="previous" value="{{ $d }}">
            <label for="delivery" style="margin:0">تغيير الحالة إلى</label>
            <select id="delivery" name="delivery" style="width:auto;min-width:180px">
                @foreach($states as $value => $label)<option value="{{ $value }}" @selected($value == $d)>{{ $label }}</option>@endforeach
            </select>
            <button class="btn dark" type="submit">حفظ الحالة</button>
        </form>
    @endif
</section>

<div class="grid-2" style="margin-top:18px">
    <div class="stack">
        <section class="panel">
            <h2>المنتجات</h2>
            <table class="table" style="margin-top:10px">
                <thead><tr><th>المنتج</th><th>الكمية</th><th class="end">السعر</th></tr></thead>
                <tbody>
                @forelse($products as $item)
                    <tr>
                        <td><b>{{ $item->name }}</b>@if(!empty($item->options))<span class="badge info" style="margin:4px 0">{{ implode('، ', $item->options) }}</span>@endif<span class="sku">{{ $item->prodcode }}</span></td>
                        <td class="num">× {{ rtrim(rtrim(number_format((float) $item->quantity, 2, '.', ''), '0'), '.') }}</td>
                        <td class="end num">{{ $item->price !== null ? number_format((float) $item->price * (float) $item->quantity, 2) : '—' }} ₪</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="muted">لا توجد منتجات مسجلة.</td></tr>
                @endforelse
                </tbody>
            </table>
            <div class="totals num">
                <div><span>المنتجات</span><span>{{ number_format((float) $order->price, 2) }} ₪</span></div>
                <div><span>التوصيل @if($delivery)<span class="muted">({{ $delivery->name }})</span>@endif</span><span>{{ number_format((float) $order->costs, 2) }} ₪</span></div>
                @if((float) $order->rebate > 0)<div class="muted"><span>الخصم المطبق</span><span>{{ number_format((float) $order->rebate, 2) }} ₪</span></div>@endif
                <div class="grand"><span>يُحصَّل من الزبون</span><span>{{ $codAmount !== null ? number_format((float) $codAmount, 2).' ₪' : 'غير محدد' }}</span></div>
            </div>
        </section>

        <section class="panel">
            <div class="panel-head"><h2>الشحن عبر موكب</h2>@if($shipment)<span class="badge {{ $shipment->state === 'submitted' || $shipment->state === 'synchronized' ? 'ok' : ($shipment->state === 'failed' ? 'bad' : 'info') }}">{{ \App\Logistics\ShipmentState::LABELS[$shipment->state] ?? $shipment->state }}</span>@endif</div>
            @if($shipment)
                <dl class="kv">
                    <dt>مرجع الشحنة</dt><dd class="ltr">{{ $shipment->reference }}</dd>
                    <dt>مبلغ التحصيل</dt><dd class="num">{{ $shipment->cod_amount !== null ? number_format((float) $shipment->cod_amount, 2).' ₪' : '—' }}</dd>
                    @if($shipment->carrier_tracking_id)<dt>رقم التتبع</dt><dd class="ltr">{{ $shipment->carrier_tracking_id }}</dd>@endif
                    @if($shipment->last_error)<dt>آخر خطأ</dt><dd style="color:var(--bad)">{{ $shipment->last_error }}</dd>@endif
                </dl>
                @if($shipment->state === \App\Logistics\ShipmentState::FAILED)
                    <form data-needs="orders.manage" method="post" action="{{ route('mawkeb.orders.shipment.retry', ['id' => $order->id]) }}" style="margin-top:14px">@csrf<button class="btn">إعادة المحاولة</button></form>
                @endif
                @if(count($shipmentEvents))
                    <details style="margin-top:14px"><summary class="link" style="cursor:pointer">سجل الشحنة</summary>
                        <ul class="timeline" style="margin-top:10px">
                            @foreach($shipmentEvents as $event)
                                <li><span class="num muted">{{ \Illuminate\Support\Carbon::parse($event->created_at)->format('m/d H:i') }}</span> {{ ['queued' => 'أُضيفت إلى قائمة الشحن', 'submitted' => 'أكدتها شركة التوصيل', 'retry_scheduled' => 'محاولة جديدة مجدولة', 'failed' => 'فشل الإرسال', 'manual_retry' => 'إعادة محاولة يدوية'][$event->event] ?? $event->event }}</li>
                            @endforeach
                        </ul>
                    </details>
                @endif
            @elseif(\App\Support\ShipmentDraft::eligible($order))
                <p class="sub">أضف الطلب إلى قائمة الشحن. يُرسل إلى موكب تلقائياً عند تفعيل الربط، ولا يُعتبر مُرسلاً قبل أن تؤكده شركة التوصيل برقم تتبع.</p>
                <div style="display:flex;gap:8px;flex-wrap:wrap">
                    <form data-needs="orders.manage" method="post" action="{{ route('mawkeb.orders.shipment.queue', ['id' => $order->id]) }}">@csrf<button class="btn" type="submit">@include('mawkeb.partials.icon', ['name' => 'truck'])إضافة إلى قائمة الشحن</button></form>
                    <a class="btn ghost" href="{{ route('mawkeb.orders.shipment', ['id' => $order->id]) }}">@include('mawkeb.partials.icon', ['name' => 'download'])بيانات الشحنة</a>
                </div>
            @else
                <p class="sub" style="margin:0">الشحن متاح للطلبات الجديدة وقيد الانتظار وقيد التجهيز.</p>
            @endif
        </section>
    </div>

    <div class="stack">
        @if($risk)
            <section class="panel">
                <h2>التحقق من الطلب</h2>
                @php($items = collect($products)->map(fn ($p) => $p->name.' × '.rtrim(rtrim(number_format((float) $p->quantity, 2, '.', ''), '0'), '.'))->implode('، '))
                @php($confirmMsg = 'مرحباً '.($address->firstname ?? '').'، معك متجر '.$site->label.".\nنود تأكيد طلبك رقم ".$order->id.":\n".$items."\nالمجموع عند الاستلام: ".number_format((float) $order->price + (float) $order->costs, 2).' ₪'."\nالتوصيل إلى: ".($delivery->name ?? '').'، '.($address->city ?? '')."\nهل نؤكد الطلب؟")
                @if($risk['confirmed'])
                    <div class="risk-box none"><b>تم تأكيد الطلب مع الزبون.</b></div>
                @elseif($risk['level'] === 'none')
                    <div class="risk-box none">لا توجد مؤشرات خطر على هذا الطلب.</div>
                @else
                    <div class="risk-box {{ $risk['level'] }}"><b>{{ $risk['level'] === 'high' ? 'انتبه قبل الشحن' : 'راجع الطلب' }}</b><ul>@foreach($risk['reasons'] as $r)<li>{{ $r }}</li>@endforeach</ul></div>
                @endif
                @if($risk['others'])<p class="muted small" style="margin:0 0 12px">طلبات أخرى من نفس الرقم في متجرك: <b class="num">{{ $risk['others'] }}</b></p>@endif
                <div style="display:flex;gap:8px;flex-wrap:wrap">
                    @if($intl && !$risk['confirmed'])<a class="btn wa small" target="_blank" rel="noopener" href="https://wa.me/{{ $intl }}?text={{ rawurlencode($confirmMsg) }}">@include('mawkeb.partials.icon', ['name' => 'whatsapp'])تأكيد عبر واتساب</a>@endif
                    <form data-needs="orders.manage" method="post" action="{{ route('mawkeb.orders.confirm', ['id' => $order->id]) }}" style="margin:0">@csrf
                        @if($risk['confirmed'])<input type="hidden" name="undo" value="1"><button class="btn ghost small" type="submit">إلغاء التأكيد</button>
                        @else<button class="btn ghost small" type="submit">@include('mawkeb.partials.icon', ['name' => 'check'])تم التأكيد</button>@endif
                    </form>
                    @if($risk['phone'] && !$risk['blocked'])
                        <form data-needs="orders.manage" method="post" action="{{ route('mawkeb.orders.block', ['id' => $order->id]) }}" style="margin:0" onsubmit="return confirm('حظر الرقم {{ $risk['phone'] }}؟ لن يستطيع الطلب من متجرك.')">@csrf<button class="btn danger small" type="submit">حظر الرقم</button></form>
                    @endif
                </div>
            </section>
        @endif
        <section class="panel">
            <h2>الزبون</h2>
            @if($address)
                <p style="margin:8px 0 2px;font-size:17px;font-weight:800">{{ trim($address->firstname.' '.$address->lastname) }}</p>
                @if($phone)<p style="margin:0 0 12px"><a class="ltr num" href="tel:{{ $phone }}">{{ $phone }}</a></p>@endif
                <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px">
                    @if($phone)<a class="btn small ghost" href="tel:{{ $phone }}">اتصال</a>@endif
                    @if($intl)<a class="btn small ghost" target="_blank" rel="noopener" href="https://wa.me/{{ $intl }}?text={{ rawurlencode('مرحباً '.$address->firstname.'، بخصوص طلبك رقم '.$order->id.' من '.$site->label) }}">@include('mawkeb.partials.icon', ['name' => 'whatsapp'])واتساب</a>@endif
                </div>
                <dl class="kv">
                    <dt>المنطقة</dt><dd>{{ $delivery->name ?? (['mawkeb-westbank' => 'الضفة الغربية', 'mawkeb-jerusalem' => 'القدس', 'mawkeb-interior' => 'الداخل'][\App\Support\DeliveryRegion::code($address->countryid ?? null, $address->state ?? null)] ?? ($address->state ?: '—')) }}</dd>
                    <dt>المدينة</dt><dd>{{ $address->city ?: '—' }}</dd>
                    <dt>العنوان</dt><dd>{{ trim(implode('، ', array_filter([$address->address1, $address->address2, $address->address3]))) ?: '—' }}</dd>
                </dl>
            @else
                <p class="muted">لا يوجد عنوان مسجل لهذا الطلب.</p>
            @endif
        </section>
        @if(trim((string) $order->comment) !== '')
            <section class="panel">
                <h2>ملاحظة الزبون</h2>
                <div class="note-box" style="margin-top:10px">{{ $order->comment }}</div>
            </section>
        @endif
        <section class="panel">
            <h2>ملاحظات وسجل الطلب</h2>
            <form data-needs="orders.manage" method="post" action="{{ route('mawkeb.orders.notes', ['id' => $order->id]) }}" style="margin:12px 0 14px">@csrf
                <label class="sr" for="note-body">ملاحظة جديدة</label>
                <textarea id="note-body" name="body" maxlength="1000" rows="2" placeholder="ملاحظة داخلية، لا يراها الزبون" style="min-height:70px"></textarea>
                <button class="btn small dark" type="submit" style="margin-top:8px">إضافة ملاحظة</button>
            </form>
            @if(count($notes))
                <ul class="timeline">
                    @foreach($notes as $note)
                        <li><span class="num muted">{{ \Illuminate\Support\Carbon::parse($note->created_at)->format('m/d H:i') }}</span> @if($note->kind !== 'note')<b>{{ $note->body }}</b>@else{{ $note->body }}@endif</li>
                    @endforeach
                </ul>
            @else
                <p class="muted" style="margin:0;font-size:14px">لا توجد ملاحظات بعد.</p>
            @endif
        </section>
        <section class="panel">
            <h2>الدفع</h2>
            <dl class="kv" style="margin-top:10px">
                <dt>الطريقة</dt><dd>الدفع عند الاستلام</dd>
                <dt>الحالة</dt><dd>{{ \App\Support\OrderStatus::paymentLabel($p) }}</dd>
                @if($order->invoiceno)<dt>الفاتورة</dt><dd class="ltr">{{ $order->invoiceno }}</dd>@endif
            </dl>
        </section>
        @if(!$canceled && $d < 3 && \App\Support\OrderStatus::isOperational($d, $p))
            <details class="panel">
                <summary style="cursor:pointer;font-weight:800;color:var(--bad)">إلغاء الطلب</summary>
                <form data-needs="orders.manage" method="post" action="{{ route('mawkeb.orders.cancel', ['id' => $order->id]) }}" style="margin-top:12px">@csrf
                    <p class="sub">تُعاد الكميات إلى المخزون ويخرج الطلب من قائمة الشحن. لا يمكن التراجع.</p>
                    @error('cancel')<p class="error">{{ $message }}</p>@enderror
                    <label for="reason">سبب الإلغاء <span class="muted">(اختياري)</span></label>
                    <input id="reason" name="reason" maxlength="300" placeholder="مثلاً: الزبون لا يرد">
                    <button class="btn small" type="submit" style="margin-top:10px;background:var(--bad)">تأكيد الإلغاء</button>
                </form>
            </details>
        @endif
    </div>
</div>
@endsection
