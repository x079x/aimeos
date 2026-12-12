@extends('layouts.merchant')
@section('title', $store->label)
@section('content')
<a class="back" href="{{ route('mawkeb.platform.stores') }}">المتاجر</a>
<div class="page-head">
    <div><h1>{{ $store->label }}</h1><p class="ltr muted">/{{ $store->code }}</p></div>
    <div style="display:flex;gap:8px;align-items:center">
        @if((int) $store->status === 1)<span class="badge ok">نشط</span>@else<span class="badge bad">موقوف</span>@endif
        <a class="btn ghost small" target="_blank" rel="noopener" href="{{ route('aimeos_home', ['locale' => 'ar', 'site' => $store->code]) }}">@include('mawkeb.partials.icon', ['name' => 'external'])فتح المتجر</a>
        <a class="btn ghost small" href="{{ route('mawkeb.platform.store.export', ['id' => $store->id]) }}">@include('mawkeb.partials.icon', ['name' => 'download'])تصدير البيانات</a>
        <form method="post" action="{{ route('mawkeb.platform.store.manage', ['id' => $store->id]) }}" style="margin:0">@csrf<button class="btn small" type="submit">@include('mawkeb.partials.icon', ['name' => 'gear'])إدارة المتجر</button></form>
    </div>
</div>
@if($errors->any())<div class="notice bad" role="alert"><span>{{ $errors->first() }}</span></div>@endif
<div class="stack" style="margin-bottom:16px">@include('mawkeb.partials.credentials')</div>
<div class="figures">
    <div class="figure"><div class="label">الطلبات</div><div class="value num">{{ $metrics['orders'] }}</div><div class="hint">ملغية {{ $metrics['canceled'] }}</div></div>
    <div class="figure"><div class="label">آخر 7 أيام</div><div class="value num">{{ $metrics['week'] }}</div></div>
    <div class="figure"><div class="label">قيمة الطلبات</div><div class="value num">{{ number_format((float) $metrics['sales'], 2) }} <small>₪</small></div></div>
    <div class="figure"><div class="label">المنتجات</div><div class="value num">{{ $metrics['products'] }}</div><div class="hint">{{ $metrics['active'] }} منشور</div></div>
</div>
<div class="grid-2">
    <div class="stack">
        <section class="panel">
            <h2>التاجر</h2>
            <dl class="kv" style="margin-top:12px">
                <dt>الاسم</dt><dd>{{ $store->owner_name ?: '—' }}</dd>
                <dt>البريد</dt><dd class="ltr">{{ $store->owner_email ?: '—' }}</dd>
                <dt>الهاتف</dt><dd class="ltr">{{ $store->owner_mobile ?: '—' }}</dd>
                <dt>تاريخ الإنشاء</dt><dd class="num">{{ \Illuminate\Support\Carbon::parse($store->ctime)->format('Y/m/d') }}</dd>
                <dt>آخر طلب</dt><dd class="num">{{ $store->last_order ? \Illuminate\Support\Carbon::parse($store->last_order)->format('Y/m/d H:i') : '—' }}</dd>
            </dl>
        </section>
        <section class="panel">
            <h2>الإعداد</h2>
            <dl class="kv" style="margin-top:12px">
                <dt>الدفع عند الاستلام</dt><dd>{{ in_array('mawkeb-cod', $services) ? 'مفعّل' : 'غير مفعّل' }}</dd>
                <dt>مناطق التوصيل</dt><dd>{{ implode('، ', $zones) ?: 'لا يوجد' }}</dd>
            </dl>
        </section>
        <section class="panel">
            <h2>آخر الشحنات</h2>
            @forelse($shipments as $sh)
                <div style="display:flex;justify-content:space-between;gap:8px;padding:6px 0;border-bottom:1px solid var(--line-2)"><span class="ltr">{{ $sh->reference }}</span><span class="badge {{ $sh->state === 'failed' ? 'bad' : 'info' }}">{{ \App\Logistics\ShipmentState::LABELS[$sh->state] ?? $sh->state }}</span></div>
            @empty<p class="muted" style="margin:0">لا توجد شحنات.</p>@endforelse
        </section>
    </div>
    <div class="stack">
        <section class="panel">
            <h2>{{ (int) $store->status === 1 ? 'إيقاف المتجر' : 'تفعيل المتجر' }}</h2>
            <form method="post" action="{{ route('mawkeb.platform.store.status', ['id' => $store->id]) }}">@csrf
                <input type="hidden" name="status" value="{{ (int) $store->status === 1 ? 0 : 1 }}">
                @if((int) $store->status === 1)
                    <p class="sub">يتوقف المتجر عن استقبال الزبائن والطلبات فوراً، وتبقى بياناته محفوظة.</p>
                    <label for="reason">السبب</label>
                    <input id="reason" name="reason" maxlength="300" required>
                    <button class="btn small" type="submit" style="margin-top:10px;background:var(--bad)">إيقاف المتجر</button>
                @else
                    <p class="sub">يعود المتجر للعمل ويستقبل الطلبات.</p>
                    <button class="btn small" type="submit">تفعيل المتجر</button>
                @endif
            </form>
        </section>
        <section class="panel">
            <h2>حساب التاجر</h2>
            <p class="sub">أنشئ كلمة مرور جديدة وأرسلها للتاجر. يُسجَّل خروجه من كل الأجهزة.</p>
            @if($store->owner_id)
                <form method="post" action="{{ route('mawkeb.platform.users.update', ['id' => $store->owner_id]) }}">@csrf
                    <input type="hidden" name="action" value="password">
                    <button class="btn dark small" type="submit">@include('mawkeb.partials.icon', ['name' => 'lock'])كلمة مرور جديدة للتاجر</button>
                </form>
            @endif
        </section>
        <section class="panel">
            <h2>سجل العمليات</h2>
            @forelse($audit as $a)
                <p style="margin:0 0 8px;font-size:14px"><span class="muted num">{{ \Illuminate\Support\Carbon::parse($a->created_at)->format('Y/m/d H:i') }}</span> {{ ['store.suspend' => 'إيقاف', 'store.activate' => 'تفعيل', 'store.create' => 'إنشاء', 'store.manage' => 'دخول للإدارة', 'store.export' => 'تصدير البيانات'][$a->action] ?? $a->action }} <span class="muted">بواسطة {{ $a->actor_email }}</span>@if($d = json_decode((string) $a->data, true))@if(!empty($d['reason'])): {{ $d['reason'] }}@endif @endif</p>
            @empty<p class="muted" style="margin:0">لا توجد عمليات.</p>@endforelse
        </section>
    </div>
</div>
@if($store->code !== config('mawkeb.default_store'))
    <section class="panel danger-zone" style="margin-top:16px">
        <h3>حذف المتجر نهائياً</h3>
        <p class="sub">يُحذف المتجر مع منتجاته وطلباته وحسابات فريقه، ولا يمكن التراجع. إذا أردت إيقافه مؤقتاً استخدم «إيقاف المتجر».</p>
        <form method="post" action="{{ route('mawkeb.platform.store.destroy', ['id' => $store->id]) }}" class="sessions-form" style="border:0;padding:0" novalidate>@csrf @method('DELETE')
            <div class="field @error('confirm') has-err @enderror" style="margin:0;flex:1">
                <label for="confirm">للتأكيد اكتب رابط المتجر: <span class="ltr">{{ $store->code }}</span></label>
                <input id="confirm" name="confirm" dir="ltr" autocomplete="off">
                @error('confirm')<p class="error">{{ $message }}</p>@enderror
            </div>
            <button class="btn danger" type="submit">@include('mawkeb.partials.icon', ['name' => 'trash'])حذف المتجر</button>
        </form>
    </section>
@endif
@endsection
