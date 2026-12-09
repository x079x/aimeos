@extends('layouts.merchant')
@section('title', 'التقييمات')
@section('content')
<div class="page-head"><div><h1>تقييمات الزبائن</h1><p>كل تقييم من زبون طلب المنتج فعلاً (برقم الطلب والهاتف). لا يظهر في متجرك حتى تنشره.</p></div></div>
<section class="panel">
    <nav class="tabs" aria-label="حالة التقييم">
        <a href="{{ route('mawkeb.reviews') }}" @if($status === 0) aria-current="true" @endif>بانتظار المراجعة<span class="n num">{{ $counts[0] ?? 0 }}</span></a>
        <a href="{{ route('mawkeb.reviews', ['status' => 'published']) }}" @if($status === 1) aria-current="true" @endif>منشورة<span class="n num">{{ $counts[1] ?? 0 }}</span></a>
    </nav>
    @forelse($rows as $r)
        <article style="padding:16px 0;border-bottom:1px solid var(--line-2)">
            <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap">
                <div><b>{{ $r->name }}</b> <span style="color:#f59e0b">{{ str_repeat('★', (int) $r->rating) }}<span style="color:#d6d3cf">{{ str_repeat('★', 5 - (int) $r->rating) }}</span></span>
                    <div class="muted" style="font-size:13px">{{ $r->product ?: 'منتج محذوف' }}، طلب رقم {{ str_replace('order-', '', $r->customerid) }}، {{ \Illuminate\Support\Carbon::parse($r->ctime)->format('Y/m/d') }}</div></div>
                <div style="display:flex;gap:6px">
                    @foreach(($r->status ? ['hide' => 'إخفاء'] : ['publish' => 'نشر']) + ['delete' => 'حذف'] as $action => $label)
                        <form data-needs="products.manage" method="post" action="{{ route('mawkeb.reviews.update', ['id' => $r->id]) }}" @if($action === 'delete') onsubmit="return confirm('حذف التقييم؟')" @endif>@csrf<input type="hidden" name="action" value="{{ $action }}"><button class="btn small {{ $action === 'publish' ? '' : 'ghost' }}" type="submit" @if($action === 'delete') style="color:var(--bad)" @endif>{{ $label }}</button></form>
                    @endforeach
                </div>
            </div>
            @if($r->comment)<p style="margin:10px 0 0">{{ $r->comment }}</p>@endif
            @if(!empty($photos[$r->id]))<div style="display:flex;gap:8px;margin-top:10px;flex-wrap:wrap">@foreach($photos[$r->id] as $ph)<a href="{{ $ph }}" target="_blank" rel="noopener"><img src="{{ $ph }}" alt="صورة من الزبون" style="width:72px;height:72px;object-fit:cover;border-radius:8px"></a>@endforeach</div>@endif
            <form data-needs="products.manage" method="post" action="{{ route('mawkeb.reviews.update', ['id' => $r->id]) }}" style="display:flex;gap:8px;margin-top:10px">@csrf<input type="hidden" name="action" value="reply">
                <input name="response" maxlength="500" value="{{ $r->response }}" placeholder="ردّك على الزبون (يظهر تحت التقييم)" aria-label="الرد">
                <button class="btn small dark" type="submit">حفظ الرد</button>
            </form>
        </article>
    @empty
        <div class="empty">@include('mawkeb.partials.icon', ['name' => 'chat'])<b>{{ $status ? 'لا توجد تقييمات منشورة' : 'لا توجد تقييمات بانتظار المراجعة' }}</b>يستطيع زبائنك التقييم من صفحة المنتج برقم طلبهم.</div>
    @endforelse
    @if($rows->hasPages())<div class="pager"><span></span><span style="display:flex;gap:8px">@if($rows->previousPageUrl())<a class="btn small ghost" href="{{ $rows->previousPageUrl() }}">السابق</a>@endif @if($rows->nextPageUrl())<a class="btn small ghost" href="{{ $rows->nextPageUrl() }}">التالي</a>@endif</span></div>@endif
</section>
@endsection
