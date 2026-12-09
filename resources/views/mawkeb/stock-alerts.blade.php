@extends('layouts.merchant')
@section('title', 'بلغني عند التوفر')
@section('content')
<div class="page-head"><div><h1>بلغني عند التوفر</h1><p>زبائن طلبوا إبلاغهم عندما يتوفر منتج نفد. المنتجات التي رجعت للمخزون تظهر أولاً: راسلهم بضغطة.</p></div></div>
<section class="panel flush">
    @if($rows->count())
        <table class="table cards">
            <thead><tr><th style="padding-right:22px">الزبون</th><th>المنتج</th><th>المخزون الآن</th><th class="end"></th></tr></thead>
            <tbody>
            @foreach($rows as $r)
                @php($left = $r->variant_qty !== null ? (int) $r->variant_qty : ($r->stocklevel === null ? null : (int) $r->stocklevel))
                @php($what = $r->label.(trim($r->size.' '.$r->color) !== '' ? ' ('.trim($r->size.' '.$r->color).')' : ''))
                @php($intl = \App\Support\Phone::international($r->phone))
                @php($url = route('mawkeb.store.product', ['locale' => 'ar', 'site' => $site->code, 'id' => $r->prodid, 'slug' => \App\Support\Storefront::slug($r->label) ?: 'p']))
                <tr>
                    <td style="padding-right:22px"><b>{{ $r->name ?: 'بدون اسم' }}</b> <span class="ltr muted">{{ $r->phone }}</span><div class="muted small">{{ \Illuminate\Support\Carbon::parse($r->created_at)->locale('ar')->diffForHumans() }}</div></td>
                    <td>{{ $what }}</td>
                    <td>@if($left === null || $left > 0)<span class="badge ok">متوفر{{ $left ? ' ('.$left.')' : '' }}</span>@else<span class="badge bad">ما زال نافداً</span>@endif</td>
                    <td class="end">
                        <div style="display:flex;gap:6px;justify-content:flex-end;flex-wrap:wrap">
                            @if($intl && ($left === null || $left > 0))<a class="btn wa small" target="_blank" rel="noopener" href="https://wa.me/{{ $intl }}?text={{ rawurlencode('مرحباً'.($r->name ? ' '.$r->name : '').'، معك متجر '.$site->label.". «".$what."» رجع متوفراً 🎉\n".$url) }}">@include('mawkeb.partials.icon', ['name' => 'whatsapp'])بلّغه</a>@endif
                            <form method="post" action="{{ route('mawkeb.stock-alerts.done', $r->id) }}" style="margin:0">@csrf<button class="btn ghost small" type="submit">تم الإبلاغ</button></form>
                        </div>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
        @if($rows->hasPages())<div class="pager pad"><span class="num">{{ $rows->firstItem() }}–{{ $rows->lastItem() }} من {{ $rows->total() }}</span><span style="display:flex;gap:8px">@if($rows->previousPageUrl())<a class="btn small ghost" href="{{ $rows->previousPageUrl() }}">السابق</a>@endif @if($rows->nextPageUrl())<a class="btn small ghost" href="{{ $rows->nextPageUrl() }}">التالي</a>@endif</span></div>@endif
    @else
        <div class="empty">@include('mawkeb.partials.icon', ['name' => 'bell'])<b>لا توجد طلبات حالياً</b>عندما ينفد منتج يظهر للزبائن زر «بلغني عندما يتوفر».</div>
    @endif
</section>
@if($done)<p class="muted small" style="margin-top:12px">تم إبلاغ <b class="num">{{ $done }}</b> زبون سابقاً.</p>@endif
@endsection
