@extends('layouts.merchant')
@section('title', 'الرئيسية')
@section('content')
@php
    $c = $counts;
    $steps = [
        ['verified', 'تأكيد حسابك', 'لحماية متجرك وطلبات زبائنك.', $verifyUrl, 'تأكيد الحساب'],
        ['delivery', 'تفعيل الدفع عند الاستلام ومناطق التوصيل', 'حدّد المناطق التي تخدمها ورسوم كل منطقة.', route('mawkeb.settings'), 'إعداد التوصيل'],
        ['product', 'إضافة أول منتج', 'اسم وسعر وصورة وكمية، وهذا يكفي للبدء.', route('mawkeb.products.create'), 'إضافة منتج'],
        ['published', 'نشر منتج في المتجر', 'المنتج الجديد يُحفظ مسودة حتى تنشره.', route('mawkeb.products'), 'المنتجات'],
        ['order', 'استقبال أول طلب', 'شارك رابط متجرك في صفحاتك وإعلاناتك.', $storeUrl, 'عرض المتجر'],
    ];
    $doneSteps = collect($steps)->filter(fn ($s) => $s[0] === 'delivery' ? ($setup['delivery'] && $setup['cod']) : $setup[$s[0]])->count();
    $stops = [
        ['new', 'طلب جديد', $c['new'] ?? null],
        ['1', 'قيد الانتظار', $c['pending'] ?? null],
        ['2', 'قيد التجهيز', $c['progress'] ?? null],
        ['3', 'تم الإرسال', $c['dispatched'] ?? null],
        ['4', 'تم التسليم', $c['delivered'] ?? null],
    ];
    $badge = fn ($d, $p) => \App\Support\OrderStatus::badge($d, $p);
    $can = fn ($perm) => \App\Support\TeamRoles::can($user, $perm);
    $isStaff = (bool) $user->mawkeb_role;
@endphp

<div class="page-head">
    <div>
        <h1>أهلاً، {{ $user->name }}</h1>
        <p>{{ $siteLabel }}@if($isStaff) · {{ \App\Support\TeamRoles::label($user) }}@endif</p>
    </div>
    @if($verified && $hasSite)
        <div style="display:flex;gap:8px;flex-wrap:wrap">
            @if($can('products.manage'))<a class="btn" href="{{ route('mawkeb.products.create') }}">@include('mawkeb.partials.icon', ['name' => 'plus'])إضافة منتج</a>@endif
            @if($can('orders.view'))<a class="btn ghost" href="{{ route('mawkeb.orders') }}">كل الطلبات</a>@endif
        </div>
    @endif
</div>

@if(request('verified'))
    <div class="notice ok" role="status"><span><b>تم تأكيد حسابك.</b>صار بإمكانك إدارة منتجاتك وطلباتك.</span></div>
@endif

@if(!empty($suspended))
    <div class="notice bad"><span><b>متجرك موقوف مؤقتاً.</b>لا يستقبل المتجر زواراً أو طلبات حالياً. تواصل مع فريق موكب لمعرفة التفاصيل.</span></div>
@elseif(!$hasSite && !$user->superuser)
    <div class="notice bad"><span><b>لا يوجد متجر مرتبط بهذا الحساب.</b>تواصل مع فريق موكب لربط حسابك بمتجر.</span></div>
@elseif(!$hasSite && $user->superuser)
    <div class="notice ok"><span><b>حساب إدارة المنصة.</b>تابع المتاجر والطلبات والشحنات من إدارة المنصة.</span><a class="btn small" href="{{ route('mawkeb.platform') }}">إدارة المنصة</a></div>
@elseif(!$verified)
    <div class="notice warn">
        <span><b>خطوة واحدة قبل البدء: تأكيد الحساب</b>إدارة المنتجات والطلبات تفتح بعد تأكيد بريدك الإلكتروني.</span>
        <a class="btn small" href="{{ $verifyUrl }}">تأكيد الحساب</a>
    </div>
@endif

@if(session('denied'))<div class="notice warn" role="alert"><span>{{ session('denied') }}</span></div>@endif
@if($hasSite && $doneSteps < count($steps) && $can('settings'))
    <section class="panel" aria-labelledby="setup-title">
        <div class="panel-head">
            <div>
                <h2 id="setup-title">تجهيز متجرك</h2>
                <p class="sub" style="margin:0">{{ $doneSteps }} من {{ count($steps) }} خطوات مكتملة</p>
            </div>
        </div>
        <div class="meter" role="progressbar" aria-valuemin="0" aria-valuemax="{{ count($steps) }}" aria-valuenow="{{ $doneSteps }}"><i style="width:{{ round($doneSteps / count($steps) * 100) }}%"></i></div>
        <ol class="checklist">
            @foreach($steps as [$key, $title, $text, $href, $cta])
                @php($isDone = $key === 'delivery' ? ($setup['delivery'] && $setup['cod']) : $setup[$key])
                <li class="{{ $isDone ? 'done' : '' }}">
                    <span class="check">@if($isDone)@include('mawkeb.partials.icon', ['name' => 'check'])@endif</span>
                    <span class="txt"><b>{{ $title }}</b><span>{{ $text }}</span></span>
                    @if(!$isDone && ($verified || $key === 'verified'))
                        <a class="btn small ghost" href="{{ $href }}" @if($key === 'order') target="_blank" rel="noopener" @endif>{{ $cta }}</a>
                    @endif
                </li>
            @endforeach
        </ol>
    </section>
@endif

@if($verified && $hasSite && $can('orders.view'))
    <section class="panel" aria-labelledby="route-title" style="margin-top:18px">
        <div class="panel-head">
            <h2 id="route-title">مسار الطلبات</h2>
            <a class="link" href="{{ route('mawkeb.orders') }}">إدارة الطلبات</a>
        </div>
        <div class="route" style="--stops:5">
            @foreach($stops as $i => [$filter, $label, $value])
                <a class="stop {{ $value && $i < 2 ? 'hot' : '' }}" href="{{ route('mawkeb.orders', ['delivery' => $filter]) }}">
                    <span class="dot">{{ $i + 1 }}</span>
                    <span class="count num">{{ $value ?? 0 }}</span>
                    <span class="name">{{ $label }}</span>
                </a>
            @endforeach
        </div>
        <div class="route-foot">
            <span>مرفوض <b class="num">{{ $c['refused'] ?? 0 }}</b></span>
            <span>مرتجع <b class="num">{{ $c['returned'] ?? 0 }}</b></span>
            <span>كل الطلبات <b class="num">{{ $c['orders'] ?? 0 }}</b></span>
        </div>
    </section>

    <div class="figures" style="margin-top:18px">
        <div class="figure"><div class="label">طلبات اليوم</div><div class="value num">{{ $c['today'] }}</div></div>
        <div class="figure"><div class="label">آخر ٧ أيام</div><div class="value num">{{ $c['week'] }}</div></div>
        <div class="figure"><div class="label">هذا الشهر</div><div class="value num">{{ $c['month'] }}</div></div>
        @if($can('reports'))<div class="figure"><div class="label">قيمة الطلبات</div><div class="value num">{{ number_format((float) $c['sales'], 2) }} <small>₪</small></div><div class="hint">بدون المرفوض والمرتجع. المسلَّم منها {{ number_format((float) $c['delivered_value'], 2) }} ₪</div></div>@else<div class="figure"><div class="label">كل الطلبات</div><div class="value num">{{ $c['orders'] }}</div></div>@endif
    </div>

    @php($maxDay = max(1, max(array_column($c['daily'], 'orders'))))
    <section class="panel" aria-labelledby="chart-title" style="margin-bottom:18px">
        <div class="panel-head"><h2 id="chart-title">الطلبات في آخر 14 يوماً</h2><span class="muted num">{{ array_sum(array_column($c['daily'], 'orders')) }} طلب@if($can('reports'))، {{ number_format(array_sum(array_column($c['daily'], 'value')), 2) }} ₪@endif</span></div>
        <div class="chart" role="img" aria-label="عدد الطلبات يومياً خلال آخر 14 يوماً">
            @foreach($c['daily'] as $d)
                <div class="bar" title="{{ $d['label'] }}: {{ $d['orders'] }} طلب@if($can('reports'))، {{ number_format($d['value'], 2) }} ₪@endif">
                    <span class="n num">{{ $d['orders'] ?: '' }}</span>
                    <i style="height:{{ max(3, round($d['orders'] / $maxDay * 100)) }}%" class="{{ $d['orders'] ? '' : 'zero' }}"></i>
                    <small class="num">{{ $d['label'] }}</small>
                </div>
            @endforeach
        </div>
    </section>

    <div class="grid-2">
        <section class="panel" aria-labelledby="recent-title">
            <div class="panel-head"><h2 id="recent-title">أحدث الطلبات</h2></div>
            @if(count($c['recent']))
                <table class="table cards">
                    <thead><tr><th>الطلب</th><th>التاريخ</th><th>الحالة</th><th class="end">المبلغ</th></tr></thead>
                    <tbody>
                    @foreach($c['recent'] as $o)
                        <tr>
                            <td><a class="link" href="{{ route('mawkeb.orders.show', ['id' => $o->id]) }}">#{{ $o->id }}</a></td>
                            <td data-hide-sm class="muted num">{{ \Illuminate\Support\Carbon::parse($o->ctime)->format('Y/m/d H:i') }}</td>
                            <td><span class="badge {{ $badge((int) $o->statusdelivery, (int) $o->statuspayment) }}">{{ \App\Support\OrderStatus::deliveryLabel((int) $o->statusdelivery, (int) $o->statuspayment) }}</span></td>
                            <td class="end num"><b>{{ number_format((float) $o->price + (float) $o->costs, 2) }} ₪</b></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            @else
                <div class="empty">@include('mawkeb.partials.icon', ['name' => 'cart'])<b>لا توجد طلبات بعد</b>عندما يطلب زبون من متجرك سيظهر طلبه هنا مباشرة.</div>
            @endif
        </section>

        <div class="stack">
            <section class="panel" aria-labelledby="share-title">
                <h2 id="share-title">رابط متجرك</h2>
                <p class="sub">انسخه وضعه في صفحتك على فيسبوك وإنستغرام وفي إعلاناتك.</p>
                <div class="share">
                    <input id="store-url" type="text" readonly value="{{ $storeUrl }}" aria-label="رابط المتجر">
                    <button class="btn dark" type="button" data-copy="#store-url">@include('mawkeb.partials.icon', ['name' => 'copy'])<span>نسخ</span></button>
                </div>
                <p style="margin:12px 0 0;display:flex;gap:16px;flex-wrap:wrap">
                    <a class="link" href="{{ $storeUrl }}" target="_blank" rel="noopener">فتح المتجر</a>
                    <a class="link" href="https://wa.me/?text={{ rawurlencode('تسوّق من متجرنا: '.$storeUrl) }}" target="_blank" rel="noopener">مشاركة عبر واتساب</a>
                </p>
            </section>
            @if($can('products.view'))
            <section class="panel" aria-labelledby="stock-title">
                <div class="panel-head"><h2 id="stock-title">مخزون منخفض</h2><span class="muted num">{{ $c['active'] }} منشور من {{ $c['products'] }}</span></div>
                @forelse($c['low_stock'] as $low)
                    <div style="display:flex;justify-content:space-between;gap:10px;padding:8px 0;border-bottom:1px solid var(--line-2)">
                        <a class="link" href="{{ route('mawkeb.products.edit', ['id' => $low->id]) }}">{{ $low->label }}</a>
                        <span class="badge {{ (int) $low->stocklevel === 0 ? 'bad' : 'pending' }}">{{ (int) $low->stocklevel === 0 ? 'نفد' : (int) $low->stocklevel.' متبقية' }}</span>
                    </div>
                @empty
                    <p class="muted" style="margin:0">كل المنتجات المنشورة فيها أكثر من {{ \App\Support\MerchantMetrics::LOW_STOCK_THRESHOLD }} قطع.</p>
                @endforelse
            </section>
            @endif
        </div>
    </div>
@endif

@if($verified && $hasSite && !$can('orders.view') && $can('products.view'))
    <section class="panel" style="margin-top:18px">
        <div class="panel-head"><h2>المنتجات</h2><a class="link" href="{{ route('mawkeb.products') }}">إدارة المنتجات</a></div>
        <div class="figures" style="margin:0"><div class="figure"><div class="label">كل المنتجات</div><div class="value num">{{ $c['products'] }}</div></div><div class="figure"><div class="label">منشور</div><div class="value num">{{ $c['active'] }}</div></div></div>
    </section>
@endif
@endsection
