<!doctype html>
<html lang="ar" dir="rtl"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>إدارة موكب</title>
<style>body{font:16px system-ui;background:#f6f7f9;color:#252525;margin:auto;max-width:1000px;padding:24px}section{background:white;padding:20px;border-radius:12px;overflow:auto}table{width:100%;border-collapse:collapse;text-align:right}td,th{padding:12px;border-bottom:1px solid #ddd}a{color:#923f12}</style>
<main><a href="{{ route('mawkeb.dashboard') }}">لوحة التحكم</a><h1>متاجر موكب</h1><section><table><thead><tr><th>المتجر</th><th>الحالة</th><th>المنتجات</th><th>الطلبات</th></tr></thead><tbody>
@forelse($stores as $store)<tr><td><a href="{{ route('aimeos_home', ['locale'=>'ar','site'=>$store->code]) }}">{{ $store->label }}</a></td><td>{{ $store->status > 0 ? 'نشط' : 'غير نشط' }}</td><td>{{ $store->products }}</td><td>{{ $store->orders }}</td></tr>@empty<tr><td colspan="4">لا توجد متاجر.</td></tr>@endforelse
</tbody></table>{{ $stores->links() }}</section></main></html>
