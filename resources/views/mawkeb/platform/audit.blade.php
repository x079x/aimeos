@extends('layouts.merchant')
@section('title', 'سجل العمليات')
@section('content')
@include('mawkeb.platform.nav', ['title' => 'سجل العمليات'])
<section class="panel">
    @if(count($rows))
        <table class="table cards">
            <thead><tr><th>الوقت</th><th>العملية</th><th>الهدف</th><th>المنفّذ</th></tr></thead>
            <tbody>@foreach($rows as $r)<tr>
                <td class="num muted">{{ \Illuminate\Support\Carbon::parse($r->created_at)->format('Y/m/d H:i') }}</td>
                <td><b>{{ ['store.suspend' => 'إيقاف متجر', 'store.activate' => 'تفعيل متجر', 'user.grant_platform_admin' => 'منح صلاحية إدارة المنصة'][$r->action] ?? $r->action }}</b>@if($d = json_decode((string) $r->data, true))<div class="muted" style="font-size:13px">{{ collect($d)->filter()->map(fn ($v, $k) => $k.': '.$v)->implode('، ') }}</div>@endif</td>
                <td class="ltr">{{ $r->target_type }} #{{ $r->target_id }}</td>
                <td class="ltr muted">{{ $r->actor_email }}</td>
            </tr>@endforeach</tbody>
        </table>
    @else<div class="empty"><b>لا توجد عمليات مسجلة</b></div>@endif
</section>
@endsection
