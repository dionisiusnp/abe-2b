@extends('layouts.landing')

@section('title', __('legal.sla.title'))

@section('content')
    @include('landing.legal.partials.document', ['group' => 'sla'])
@endsection
