@extends('layouts.merchant')
@section('title', 'سلات متروكة')
@section('content')
<div class="page-head"><div><h1>سلات متروكة</h1><p>زبائن كتبوا رقمهم في نموذج الطلب ولم يكملوه خلال آخر 14 يوماً. راسلهم على واتساب لإكمال الطلب.</p></div></div>
<section class="panel flush">
    @if($rows->count())
        <table class="table cards">
            <thead><tr><th style="padding-right:22px">الزبون</th><th>السلة</th><th class="end">القيمة</th><th class="end"></th></tr></thead>
            <tbody>
            @foreach($rows as $r)
                @php($intl = \App\Support\Phone::international($r->phone))
                @php($msg = 'مرحباً'.($r->name ? ' '.$r->name : '').'، معك متجر '.$site->label.".\nلاحظنا إنك ما كملت طلبك: ".$r->items.".\nبتحب نكمّله لك؟ التوصيل لباب البيت والدفع عند الاستلام.")
                <tr>
                    <td class="wide" style="padding-right:22px"><b>{{ $r->name ?: 'بدون اسم' }}</b> <span class="ltr muted">{{ $r->phone }}</span><span class="sku" style="text-align:right">{{ $r->zone ?: '' }} · {{ \Illuminate\Support\Carbon::parse($r->updated_at)->locale('ar')->diffForHumans() }}</span></td>
                    <td data-hide-sm>{{ \Illuminate\Support\Str::limit($r->items, 90) }}</td>
                    <td class="end num"><b>{{ number_format((float) $r->total, 2) }} ₪</b></td>
                    <td class="end">
                        <div style="display:flex;gap:6px;justify-content:flex-end;flex-wrap:wrap">
                            @if($intl)<a class="btn wa small" target="_blank" rel="noopener" href="https://wa.me/{{ $intl }}?text={{ rawurlencode($msg) }}">@include('mawkeb.partials.icon', ['name' => 'whatsapp'])راسله</a>@endif
                            @if($r->contacted_at)<span class="badge ok">تم التواصل</span>
                            @else<form method="post" action="{{ route('mawkeb.abandoned.contacted', $r->id) }}" style="margin:0">@csrf<button class="btn ghost small" type="submit">تم التواصل</button></form>@endif
                        </div>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
        @if($rows->hasPages())<div class="pager pad"><span class="num">{{ $rows->firstItem() }}–{{ $rows->lastItem() }} من {{ $rows->total() }}</span><span style="display:flex;gap:8px">@if($rows->previousPageUrl())<a class="btn small ghost" href="{{ $rows->previousPageUrl() }}">السابق</a>@endif @if($rows->nextPageUrl())<a class="btn small ghost" href="{{ $rows->nextPageUrl() }}">التالي</a>@endif</span></div>@endif
    @else
        <div class="empty">@include('mawkeb.partials.icon', ['name' => 'bag'])<b>لا توجد سلات متروكة</b><p>تظهر هنا بعد نصف ساعة من ترك الزبون لنموذج الطلب دون إكماله.</p></div>
    @endif
</section>
@if($recovered)<p class="muted small" style="margin-top:12px">طلبات اكتملت بعد تواصلك: <b class="num">{{ $recovered }}</b></p>@endif
@endsection
