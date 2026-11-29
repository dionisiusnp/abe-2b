@extends('layouts.panel')

@php
    $settingsHeading = View::yieldContent('heading');
@endphp

@section('breadcrumb', $settingsHeading)

@section('content')
    <x-panel.page-header :title="$settingsHeading" />

    <div class="settings-layout">
        @include('settings.partials.tabs')

        <div class="stack">
            @yield('settings-content')
        </div>
    </div>
@endsection
