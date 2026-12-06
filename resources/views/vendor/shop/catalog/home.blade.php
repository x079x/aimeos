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
    @if($aimeossite->getCode() === 'default')
        <section class="mw-feature" aria-labelledby="mw-feature-title">
            <img src="{{ asset('mawkeb-demo/headphones.jpg') }}" alt="سماعات رأس سوداء على خلفية صفراء" fetchpriority="high">
            <div class="mw-feature-copy">
                <h1 id="mw-feature-title">متجر موكب</h1>
                <p>تصفّح التشكيلة التجريبية بالشيكل.</p>
                <a href="#mw-products">تسوّق المنتجات <span aria-hidden="true">←</span></a>
            </div>
        </section>
    @endif
    <section class="mw-catalog" id="mw-products" dir="rtl">
        @if($aimeossite->getCode() !== 'default')<h1>{{ $aimeossite->getLabel() }}</h1>@endif
        <h2>المنتجات</h2>
        <?= $aibody['catalog/lists'] ?? '' ?>
    </section>
	<?= $aibody['catalog/home'] ?? '' ?>
	<?= $aibody['cms/page'] ?? '' ?>
@stop
