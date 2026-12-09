@extends('layouts.merchant')
@section('title', 'إشعارات الطلبات')
@section('settings')
<section class="panel">
    <h2>داخل لوحة التحكم</h2>
    <p class="sub">طالما لوحة التحكم مفتوحة، يظهر تنبيه مع صوت قصير لكل طلب جديد، ويظهر عدد الطلبات التي تنتظر بجانب «الطلبات». لا يحتاج أي إعداد.</p>
    <div class="notice ok" style="margin:0"><span>مفعّل لكل من يملك صلاحية عرض الطلبات.</span></div>
</section>
<section class="panel">
    <h2>على تلغرام</h2>
    <p class="sub">رسالة فورية على جوالك بكل طلب جديد: اسم الزبون ورقمه والمنتجات والمبلغ، حتى لو لوحة التحكم مغلقة. مجاني.</p>
    @if(!$enabled)
        <div class="notice warn" style="margin:0"><span>غير متاح بعد: تفعّله إدارة موكب قريباً.</span></div>
    @else
        <ol class="steps-list">
            <li>اضغط الزر بالأسفل من جوالك أو كمبيوترك.</li>
            <li>يفتح تلغرام على بوت موكب، اضغط <b>Start</b>.</li>
            <li>تصلك رسالة تأكيد، ومن بعدها كل طلب جديد.</li>
        </ol>
        <a class="btn" href="{{ $linkUrl }}" target="_blank" rel="noopener">ربط تلغرام</a>
        <p class="muted small" style="margin-top:8px">الرابط شخصي لك ولمتجرك، لا ترسله لغيرك.</p>
    @endif
    @if($links->count())
        <h3 style="margin:20px 0 8px;font-size:15px">الحسابات المربوطة</h3>
        <table class="table">
            <tbody>
            @foreach($links as $l)
                <tr>
                    <td><b>{{ $l->chat_name ?: 'حساب تلغرام' }}</b><div class="muted small">ربطه {{ $l->user_name }} · {{ \Illuminate\Support\Carbon::parse($l->linked_at)->locale('ar')->diffForHumans() }}</div></td>
                    <td class="end">
                        @if((int) $l->user_id === (int) auth()->id() || \App\Support\TeamRoles::can(auth()->user(), 'team'))
                            <form method="post" action="{{ route('mawkeb.notifications.unlink', $l->id) }}" style="margin:0">@csrf @method('DELETE')<button class="btn ghost small" type="submit">إلغاء الربط</button></form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
</section>
@endsection
