@extends('layouts.merchant')
@section('title', 'الأقسام')
@section('content')
<div class="page-head"><div><h1>الأقسام</h1><p>رتّب منتجاتك في أقسام تظهر لزبائنك في الصفحة الرئيسية وفي القائمة. أضف صورة لكل قسم لتظهر بشكل أجمل.</p></div></div>
@if($errors->any())<div class="notice bad" role="alert"><span>{{ $errors->first() }}</span></div>@endif
<div class="grid-2">
    <section class="panel flush">
        <div class="panel-head pad"><h3>أقسام المتجر <span class="muted num">({{ count($rows) }})</span></h3></div>
        @forelse($rows as $row)
            <form data-needs="products.manage" class="cat-card" method="post" action="{{ route('mawkeb.categories.update', ['id' => $row->id]) }}" enctype="multipart/form-data">@csrf @method('PATCH')
                <label class="cat-thumb" title="تغيير صورة القسم">
                    @if($row->image)<img src="{{ \App\Support\StoreBrand::mediaUrl($row->image) }}" alt="">@else<span>@include('mawkeb.partials.icon', ['name' => 'image'])</span>@endif
                    <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="sr" onchange="this.form.requestSubmit()">
                </label>
                <div class="cat-main">
                    <input name="label" value="{{ $row->label }}" maxlength="60" aria-label="اسم القسم">
                    <div class="cat-meta">
                        <span class="muted num">{{ $row->products }} منتج</span>
                        <label class="switch compact-inline"><input type="hidden" name="status" value="0"><input type="checkbox" name="status" value="1" @checked((int) $row->status === 1)><span>ظاهر</span></label>
                        @if($row->image)<label class="muted small" style="font-weight:500;margin:0;display:flex;gap:4px;align-items:center"><input type="checkbox" name="remove_image" value="1">إزالة الصورة</label>@endif
                    </div>
                </div>
                <span class="cat-actions"><button class="btn small dark" type="submit">حفظ</button><button class="icon-btn danger" type="submit" form="del-{{ $row->id }}" aria-label="حذف {{ $row->label }}">@include('mawkeb.partials.icon', ['name' => 'trash'])</button></span>
            </form>
            <form id="del-{{ $row->id }}" method="post" action="{{ route('mawkeb.categories.destroy', ['id' => $row->id]) }}" onsubmit="return confirm('حذف القسم «{{ $row->label }}»؟')">@csrf @method('DELETE')</form>
        @empty
            <div class="empty">@include('mawkeb.partials.icon', ['name' => 'grid'])<b>لا توجد أقسام بعد</b>مثال: رجالي، نسائي، أطفال، عروض.</div>
        @endforelse
    </section>
    <form data-needs="products.manage" class="panel" method="post" action="{{ route('mawkeb.categories.store') }}">@csrf
        <h3>قسم جديد</h3>
        <div class="field" style="margin-top:12px"><label for="new-label">اسم القسم</label><input id="new-label" name="label" maxlength="60" required placeholder="مثال: أحذية رياضية"></div>
        <button class="btn" type="submit">إضافة القسم</button>
        <p class="help" style="margin-top:10px">بعد الإضافة اختر القسم من صفحة كل منتج، واضغط على المربع بجانب القسم لرفع صورته. أفضل مقاس: صورة طولية 3:4.</p>
    </form>
</div>
@endsection
