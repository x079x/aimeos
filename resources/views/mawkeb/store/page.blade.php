@extends('layouts.store')
@section('title', $page->title)
@section('description', \Illuminate\Support\Str::limit(strip_tags((string) $page->body), 155))
@section('content')
<section class="section">
    <article class="wrap narrow page-body">
        <h1 class="page-title">{{ $page->title }}</h1>
        {!! \App\Support\PageText::render((string) $page->body) !!}
    </article>
</section>
@endsection
