@if(count($stores))
<table class="table cards">
    <thead><tr><th>المتجر</th><th>التاجر</th><th>النشاط</th><th>الحالة</th></tr></thead>
    <tbody>
    @foreach($stores as $s)
        <tr>
            <td class="wide"><a class="link" href="{{ route('mawkeb.platform.store', ['id' => $s->id]) }}">{{ $s->label }}</a><span class="sku">/{{ $s->code }}</span></td>
            <td data-hide-sm>{{ $s->owner_name ?: '—' }}<span class="sku">{{ $s->owner_email }}</span></td>
            <td class="num">{{ $s->orders }} طلب<span class="sku" style="direction:rtl">{{ $s->products }} منتج</span></td>
            <td>
                @if((int) $s->status !== 1)<span class="badge bad">موقوف</span>
                @elseif(!$s->email_verified_at)<span class="badge pending">غير مؤكد</span>
                @else<span class="badge ok">نشط</span>@endif
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
@else
<div class="empty"><b>لا توجد متاجر</b></div>
@endif
