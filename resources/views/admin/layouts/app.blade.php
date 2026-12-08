@extends('shared.layouts.base')

@section('header')
    @include('admin.partials.header-' . $lang)
@endsection

@section('footer')
    @unless(request()->is('admin/slides'))
        @include('admin.partials.footer-' . $lang)
    @endunless
@endsection
