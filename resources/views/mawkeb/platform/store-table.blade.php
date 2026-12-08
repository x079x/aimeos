@if(count($stores))
<table class="table cards">
    <thead><tr><th>المتجر</th><th>التاجر</th><th>النشاط</th><th>الحالة</th><th class="end"></th></tr></thead>
    <tbody>
    @foreach($stores as $s)
        <tr>
            <td class="wide"><a class="link" href="{{ route('mawkeb.platform.store', ['id' => $s->id]) }}">{{ $s->label }}</a><span class="sku">/{{ $s->code }}</span></td>
            <td data-hide-sm>{{ $s->owner_name ?: '—' }}<span class="sku">{{ $s->owner_email }}</span></td>
            <td class="num">{{ $s->orders }} طلب<span class="sku" style="direction:rtl">{{ $s->products }} منتج</span></td>
            <td>
                @if((int) $s->status !== 1)<span class="badge bad">موقوف</span>
                @else<span class="badge ok">نشط</span>@endif
                @if($s->code === config('mawkeb.default_store'))<span class="badge info">افتراضي</span>@endif
            </td>
            <td class="end"><form method="post" action="{{ route('mawkeb.platform.store.manage', ['id' => $s->id]) }}" style="margin:0">@csrf<button class="btn ghost small" type="submit">إدارة المتجر</button></form></td>
        </tr>
    @endforeach
    </tbody>
</table>
@else
<div class="empty"><b>لا توجد متاجر</b></div>
@endif
