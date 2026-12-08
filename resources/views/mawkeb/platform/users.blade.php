@extends('layouts.merchant')
@section('title', 'الحسابات')
@section('content')
@include('mawkeb.platform.nav', ['title' => 'الحسابات', 'subtitle' => 'أصحاب المتاجر وفرقهم ومديرو المنصة. أنشئ كلمة مرور جديدة أو أوقف أي حساب.'])
<div class="stack" style="margin-bottom:16px">@include('mawkeb.partials.credentials')</div>
<section class="panel">
    <form class="toolbar" method="get">
        <div class="search">@include('mawkeb.partials.icon', ['name' => 'search'])<input type="search" name="q" value="{{ $q }}" maxlength="100" placeholder="الاسم أو البريد أو الهاتف أو اسم المتجر" aria-label="بحث"></div>
        <button class="btn dark" type="submit">بحث</button>
    </form>
    @if(count($rows))
        <table class="table cards">
            <thead><tr><th>الحساب</th><th>المتجر</th><th>الدور</th><th>الحالة</th><th class="end"></th></tr></thead>
            <tbody>
            @foreach($rows as $u)
                <tr>
                    <td class="wide"><b>{{ $u->name }}</b><span class="sku">{{ $u->email }}</span></td>
                    <td data-hide-sm>@if($u->superuser)<span class="muted">—</span>@elseif($u->store_id)<a class="link" href="{{ route('mawkeb.platform.store', ['id' => $u->store_id]) }}">{{ $u->store }}</a>@endif</td>
                    <td>@if($u->superuser)<span class="badge new">مدير المنصة</span>@else<span class="badge {{ $u->mawkeb_role ? 'info' : 'ok' }}">{{ \App\Support\TeamRoles::ROLES[$u->mawkeb_role ?: 'owner'][0] ?? $u->mawkeb_role }}</span>@endif</td>
                    <td>@if($u->mawkeb_disabled_at)<span class="badge bad">موقوف</span>@else<span class="badge ok">فعّال</span>@endif</td>
                    <td class="end">
                        <div style="display:flex;gap:6px;justify-content:flex-end;flex-wrap:wrap">
                            <form method="post" action="{{ route('mawkeb.platform.users.update', ['id' => $u->id]) }}" style="margin:0" onsubmit="return confirm('إنشاء كلمة مرور جديدة لـ {{ $u->name }}؟')">@csrf<input type="hidden" name="action" value="password"><button class="btn ghost small" type="submit">كلمة مرور جديدة</button></form>
                            @if((int) $u->id !== (int) auth()->id())
                                <form method="post" action="{{ route('mawkeb.platform.users.update', ['id' => $u->id]) }}" style="margin:0">@csrf<input type="hidden" name="action" value="{{ $u->mawkeb_disabled_at ? 'enable' : 'disable' }}"><button class="btn ghost small" type="submit">{{ $u->mawkeb_disabled_at ? 'تفعيل' : 'إيقاف' }}</button></form>
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
        @if($rows->hasPages())<div class="pager"><span class="num">{{ $rows->firstItem() }}–{{ $rows->lastItem() }} من {{ $rows->total() }}</span><span style="display:flex;gap:8px">@if($rows->previousPageUrl())<a class="btn small ghost" href="{{ $rows->previousPageUrl() }}">السابق</a>@endif @if($rows->nextPageUrl())<a class="btn small ghost" href="{{ $rows->nextPageUrl() }}">التالي</a>@endif</span></div>@endif
    @else
        <div class="empty"><b>لا توجد حسابات مطابقة</b></div>
    @endif
</section>
@endsection
