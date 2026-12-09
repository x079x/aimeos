@extends('layouts.merchant')
@section('title', 'الحماية من الطلبات الوهمية')
@section('settings')
<div class="stack">
    <div class="section-head"><h2>الحماية من الطلبات الوهمية</h2><p>كل طلب وهمي يكلّفك مشوار مندوب ورجعة. هذه الأدوات تقلّلها.</p></div>
    @if($errors->any())<div class="notice bad" role="alert"><span>{{ $errors->first() }}</span></div>@endif

    <section class="panel">
        <h3>ما يفعله متجرك تلقائياً</h3>
        <ul class="checks">
            <li>@include('mawkeb.partials.icon', ['name' => 'check'])يقبل أرقام الجوال الصحيحة فقط (059 / 056 / 05x أو +970 / +972) ويرفض الأرقام الوهمية مثل 0500000000.</li>
            <li>@include('mawkeb.partials.icon', ['name' => 'check'])يرفض الطلب من الأرقام المحظورة أدناه.</li>
            <li>@include('mawkeb.partials.icon', ['name' => 'check'])يعلّم الطلبات المشبوهة في قائمة الطلبات: رقم طلب أكثر من مرة خلال 24 ساعة، أو له طلبات سابقة ملغاة أو مرتجعة.</li>
            <li>@include('mawkeb.partials.icon', ['name' => 'check'])في صفحة كل طلب: زر «تأكيد عبر واتساب» برسالة جاهزة فيها تفاصيل الطلب، ثم «تم التأكيد».</li>
        </ul>
    </section>

    <form class="panel" method="post" action="{{ route('mawkeb.protection.update') }}" novalidate>@csrf
        <input type="hidden" name="action" value="limit">
        <h3>حد الطلبات من نفس الرقم</h3>
        <p class="sub">أقصى عدد طلبات يقبلها المتجر من نفس الرقم خلال ساعة. اكتب 0 لإلغاء الحد.</p>
        <div style="display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap">
            <div class="field @error('max_per_hour') has-err @enderror" style="margin:0;width:140px"><label for="max">طلبات في الساعة</label><input id="max" name="max_per_hour" type="number" min="0" max="50" value="{{ old('max_per_hour', $maxPerHour) }}"></div>
            <button class="btn" type="submit">حفظ</button>
        </div>
        @error('max_per_hour')<p class="error">{{ $message }}</p>@enderror
    </form>

    <section class="panel flush">
        <div class="panel-head pad"><div><h3>الأرقام المحظورة <span class="muted num">({{ count($blocked) }})</span></h3><p class="sub" style="margin:0">لا تستطيع هذه الأرقام الطلب من متجرك. يمكنك حظر رقم من صفحة الطلب مباشرة.</p></div></div>
        <form method="post" action="{{ route('mawkeb.protection.update') }}" class="pad block-form" novalidate>@csrf
            <input type="hidden" name="action" value="block">
            <div class="field @error('phone') has-err @enderror" style="margin:0"><label for="bp">رقم الجوال</label><input id="bp" name="phone" type="tel" dir="ltr" maxlength="20" value="{{ old('phone') }}" placeholder="05XXXXXXXX">@error('phone')<p class="error">{{ $message }}</p>@enderror</div>
            <div class="field" style="margin:0;flex:1"><label for="br">السبب <span class="muted">(اختياري)</span></label><input id="br" name="reason" maxlength="200" value="{{ old('reason') }}" placeholder="مثال: رفض الاستلام مرتين"></div>
            <button class="btn dark" type="submit">حظر الرقم</button>
        </form>
        @if(count($blocked))
            <ul class="members">
                @foreach($blocked as $b)
                    <li class="member">
                        <span class="avatar lg muted-ava">@include('mawkeb.partials.icon', ['name' => 'lock'])</span>
                        <div class="member-info"><b class="ltr num">{{ $b->phone }}</b><small>{{ $b->reason ?: '—' }} · {{ \Illuminate\Support\Carbon::parse($b->created_at)->locale('ar')->diffForHumans() }}</small></div>
                        <form method="post" action="{{ route('mawkeb.protection.update') }}">@csrf<input type="hidden" name="action" value="unblock"><input type="hidden" name="id" value="{{ $b->id }}"><button class="btn ghost small" type="submit">إلغاء الحظر</button></form>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
@endsection
