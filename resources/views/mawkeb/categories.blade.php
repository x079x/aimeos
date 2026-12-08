@extends('layouts.merchant')
@section('title', 'الأقسام')
@section('content')
<a class="back" href="{{ route('mawkeb.products') }}">المنتجات</a>
<div class="page-head"><div><h1>الأقسام</h1><p>رتّب منتجاتك في أقسام تظهر لزبائنك في الصفحة الرئيسية.</p></div></div>
@if($errors->any())<div class="notice bad" role="alert"><span>{{ $errors->first() }}</span></div>@endif
<div class="grid-2">
    <section class="panel">
        <h2>أقسام المتجر</h2>
        @forelse($rows as $row)
            <form data-needs="products.manage" class="cat-row" method="post" action="{{ route('mawkeb.categories.update', ['id' => $row->id]) }}">@csrf @method('PATCH')
                <input name="label" value="{{ $row->label }}" maxlength="60" aria-label="اسم القسم">
                <label class="switch" style="font-weight:500"><input type="hidden" name="status" value="0"><input type="checkbox" name="status" value="1" @checked((int) $row->status === 1)><span class="muted" style="font-size:13px">ظاهر</span></label>
                <span class="muted num" style="font-size:13px">{{ $row->products }} منتج</span>
                <span style="display:flex;gap:6px"><button class="btn small dark" type="submit">حفظ</button><button class="btn small ghost" type="submit" form="del-{{ $row->id }}" style="color:var(--bad)">حذف</button></span>
            </form>
            <form id="del-{{ $row->id }}" method="post" action="{{ route('mawkeb.categories.destroy', ['id' => $row->id]) }}" onsubmit="return confirm('حذف القسم «{{ $row->label }}»؟')">@csrf @method('DELETE')</form>
        @empty
            <div class="empty">@include('mawkeb.partials.icon', ['name' => 'box'])<b>لا توجد أقسام بعد</b>مثال: رجالي، نسائي، أطفال، عروض.</div>
        @endforelse
    </section>
    <form data-needs="products.manage" class="panel" method="post" action="{{ route('mawkeb.categories.store') }}">@csrf
        <h2>قسم جديد</h2>
        <div class="field" style="margin-top:12px"><label for="new-label">اسم القسم</label><input id="new-label" name="label" maxlength="60" required placeholder="مثال: أحذية رياضية"></div>
        <button class="btn" type="submit">إضافة القسم</button>
        <p class="help" style="margin-top:10px">بعد الإضافة اختر القسم من صفحة كل منتج.</p>
    </form>
</div>
@endsection
