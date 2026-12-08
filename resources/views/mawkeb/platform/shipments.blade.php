@extends('layouts.merchant')
@section('title', 'الشحنات')
@section('content')
@include('mawkeb.platform.nav', ['title' => 'الشحنات'])
<section class="panel">
    <nav class="tabs" aria-label="حالة الشحنة">
        <a href="{{ route('mawkeb.platform.shipments') }}" @if(!$state) aria-current="true" @endif>الكل<span class="n num">{{ $counts->sum() }}</span></a>
        @foreach(\App\Logistics\ShipmentState::LABELS as $key => $label)
            <a href="{{ route('mawkeb.platform.shipments', ['state' => $key]) }}" @if($state === $key) aria-current="true" @endif>{{ $label }}<span class="n num">{{ $counts[$key] ?? 0 }}</span></a>
        @endforeach
    </nav>
    @if(count($rows))
        <table class="table cards">
            <thead><tr><th>المرجع</th><th>التحصيل</th><th>المحاولات</th><th>الحالة</th><th>آخر خطأ</th></tr></thead>
            <tbody>@foreach($rows as $r)<tr>
                <td class="wide ltr">{{ $r->reference }}<div class="muted num" style="font-size:13px">{{ \Illuminate\Support\Carbon::parse($r->created_at)->format('Y/m/d H:i') }}</div></td>
                <td class="num">{{ $r->cod_amount !== null ? number_format((float) $r->cod_amount, 2).' ₪' : '—' }}</td>
                <td class="num">{{ $r->attempts }}</td>
                <td><span class="badge {{ $r->state === 'failed' ? 'bad' : ($r->state === 'submitted' ? 'ok' : 'info') }}">{{ \App\Logistics\ShipmentState::LABELS[$r->state] ?? $r->state }}</span></td>
                <td data-hide-sm class="muted" style="max-width:260px;white-space:normal">{{ $r->last_error }}</td>
            </tr>@endforeach</tbody>
        </table>
    @else<div class="empty"><b>لا توجد شحنات</b>عندما يضيف التجار طلبات إلى قائمة الشحن ستظهر هنا.</div>@endif
</section>
@endsection
