@php
    $cfg = json_decode((string) ($siteRow->config ?? ''), true) ?: [];
    $brandCfg = (array) ($cfg['mawkeb'] ?? []);
    $logo = $siteRow->logo ?? null;
    $phone = $address ? ($address->mobile ?: $address->telephone) : '';
    $sub = 0.0;
    foreach ($products as $p) { $sub += (float) $p->price * (float) $p->quantity; }
    $q = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
@endphp
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>طلب رقم {{ $order->id }} | {{ $site->label }}</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;600;700&display=swap">
<style>
*{box-sizing:border-box}
body{margin:0;background:#f2f1ee;color:#1b1a18;font:400 13.5px/1.6 'IBM Plex Sans Arabic',Tajawal,system-ui,sans-serif}
.sheet{width:190mm;min-height:130mm;margin:16px auto;background:#fff;padding:14mm 12mm;box-shadow:0 4px 20px rgba(0,0,0,.08)}
.top{display:flex;justify-content:space-between;align-items:flex-start;gap:20px;border-bottom:2px solid #1b1a18;padding-bottom:12px}
.brand{display:flex;align-items:center;gap:12px}
.brand img{height:46px;max-width:150px;object-fit:contain}
.brand b{font-size:20px}
.meta{text-align:left;line-height:1.5}
.meta b{display:block;font-size:22px}
.cols{display:grid;grid-template-columns:1.3fr 1fr;gap:16px;margin:16px 0}
.box{border:1px solid #d9d6d0;border-radius:6px;padding:10px 12px}
.box h3{margin:0 0 6px;font-size:12px;color:#6b665f;font-weight:600}
.box p{margin:0}
.cod{background:#1b1a18;color:#fff;border-color:#1b1a18;text-align:center;display:flex;flex-direction:column;justify-content:center}
.cod h3{color:#d9d6d0}
.cod b{font-size:28px;font-weight:700}
table{width:100%;border-collapse:collapse;margin-top:6px}
th{text-align:right;font-size:12px;color:#6b665f;font-weight:600;border-bottom:1px solid #1b1a18;padding:6px 4px}
td{padding:8px 4px;border-bottom:1px solid #e6e4df;vertical-align:top}
td small{display:block;color:#6b665f}
.end{text-align:left}
.totals{width:60%;margin-inline-start:auto;margin-top:10px}
.totals div{display:flex;justify-content:space-between;padding:3px 0}
.totals .grand{font-size:16px;font-weight:700;border-top:1px solid #1b1a18;margin-top:4px;padding-top:6px}
.foot{margin-top:18px;font-size:12px;color:#6b665f;display:flex;justify-content:space-between;gap:10px}
.actions{text-align:center;margin:12px}
.actions button{font:600 14px 'IBM Plex Sans Arabic',sans-serif;background:#e8701a;color:#fff;border:0;border-radius:8px;padding:10px 22px;cursor:pointer}
@media print{body{background:#fff}.sheet{margin:0;box-shadow:none;width:auto}.actions{display:none}@page{size:A5 landscape;margin:8mm}}
</style>
</head>
<body>
<div class="actions"><button type="button" onclick="window.print()">طباعة</button></div>
<div class="sheet">
    <div class="top">
        <div class="brand">@if($logo)<img src="{{ \App\Support\StoreBrand::mediaUrl($logo) }}" alt="">@endif<b>{{ $site->label }}</b></div>
        <div class="meta"><b>#{{ $order->id }}</b>{{ \Illuminate\Support\Carbon::parse($order->ctime)->format('Y/m/d H:i') }}</div>
    </div>
    <div class="cols">
        <div class="box">
            <h3>المستلم</h3>
            <p><b>{{ $address ? trim($address->firstname.' '.$address->lastname) : '—' }}</b></p>
            <p dir="ltr" style="text-align:right">{{ $phone }}</p>
            <p>{{ $delivery->name ?? '' }}@if($address && $address->city) · {{ $address->city }}@endif</p>
            <p>{{ $address ? trim(implode('، ', array_filter([$address->address1, $address->address2]))) : '' }}</p>
            @if(trim((string) $order->comment) !== '')<p style="margin-top:6px"><b>ملاحظة:</b> {{ $order->comment }}</p>@endif
        </div>
        <div class="box cod"><h3>المبلغ المطلوب عند الاستلام</h3><b>{{ $cod !== null ? $cod : number_format((float) $order->price + (float) $order->costs, 2) }} ₪</b></div>
    </div>
    <table>
        <thead><tr><th>المنتج</th><th>الكمية</th><th class="end">السعر</th><th class="end">المجموع</th></tr></thead>
        <tbody>
        @foreach($products as $p)
            <tr>
                <td>{{ $p->name }}@if(count($p->options))<small>{{ implode(' · ', $p->options) }}</small>@endif @if($p->prodcode !== \App\Support\Coupons::REBATE_CODE)<small dir="ltr" style="text-align:right">{{ $p->prodcode }}</small>@endif</td>
                <td>{{ $q($p->quantity) }}</td>
                <td class="end">{{ number_format((float) $p->price, 2) }} ₪</td>
                <td class="end">{{ number_format((float) $p->price * (float) $p->quantity, 2) }} ₪</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <div class="totals">
        <div><span>المنتجات</span><span>{{ number_format($sub, 2) }} ₪</span></div>
        <div><span>التوصيل</span><span>{{ number_format((float) $order->costs, 2) }} ₪</span></div>
        <div class="grand"><span>الإجمالي</span><span>{{ number_format((float) $order->price + (float) $order->costs, 2) }} ₪</span></div>
    </div>
    <div class="foot">
        <span>الدفع نقداً عند الاستلام · التوصيل عبر موكب</span>
        <span dir="ltr">{{ $brandCfg['whatsapp'] ?? '' }}</span>
    </div>
</div>
</body>
</html>
