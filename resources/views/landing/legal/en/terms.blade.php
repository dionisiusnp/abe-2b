@extends('layouts.landing')

@section('title', __('legal.terms.title'))

@section('content')
    @include('landing.legal.partials.document', ['group' => 'terms'])
@endsection
