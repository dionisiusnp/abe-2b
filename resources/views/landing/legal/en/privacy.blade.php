@extends('layouts.landing')

@section('title', __('legal.privacy.title'))

@section('content')
    @include('landing.legal.partials.document', ['group' => 'privacy'])
@endsection
