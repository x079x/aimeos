@extends('shop::base')

@section('aimeos_header')
	<?= $aiheader['locale/select'] ?? '' ?>
	<?= $aiheader['basket/mini'] ?? '' ?>
	<?= $aiheader['catalog/search'] ?? '' ?>
	<?= $aiheader['catalog/tree'] ?? '' ?>
	<?= $aiheader['catalog/lists'] ?? '' ?>
	<?= $aiheader['catalog/home'] ?? '' ?>
	<?= $aiheader['cms/page'] ?? '' ?>
@stop

@section('aimeos_head_basket')
	<?= $aibody['basket/mini'] ?? '' ?>
@stop

@section('aimeos_head_nav')
	<?= $aibody['catalog/tree'] ?? '' ?>
@stop

@section('aimeos_head_locale')
	<?= $aibody['locale/select'] ?? '' ?>
@stop

@section('aimeos_head_search')
	<?= $aibody['catalog/search'] ?? '' ?>
@stop

@section('aimeos_body')
    <section class="container py-4" dir="rtl">
        <h1>{{ $aimeossite->getCode() === 'default' ? 'متجر موكب التجريبي' : $aimeossite->getLabel() }}</h1>
        @if($aimeossite->getCode() === 'default')<p>منتجات تجريبية لمعاينة المتجر والأسعار بالشيكل.</p>@endif
        <h2 class="h4 mt-4">المنتجات</h2>
        <?= $aibody['catalog/lists'] ?? '' ?>
    </section>
	<?= $aibody['catalog/home'] ?? '' ?>
	<?= $aibody['cms/page'] ?? '' ?>
@stop
