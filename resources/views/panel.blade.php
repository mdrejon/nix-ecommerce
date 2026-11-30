<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title inertia>{{ config('app.name', 'NIX eCommerce') }}</title>

        <link rel="stylesheet" href="{{ asset('themes/panel/datta-able/plugins/bootstrap-v5/css/bootstrap.min.css') }}">
        <link rel="stylesheet" href="{{ asset('themes/panel/datta-able/fonts/datta/datta-icon.min.css') }}">
        <link rel="stylesheet" href="{{ asset('themes/panel/datta-able/fonts/feather/css/feather.min.css') }}">
        <link rel="stylesheet" href="{{ asset('themes/panel/datta-able/fonts/flag/css/flag-icon.min.css') }}">
        <link rel="stylesheet" href="{{ asset('themes/panel/datta-able/fonts/fontawesome/css/fontawesome-all.min.css') }}">
        <link rel="stylesheet" href="{{ asset('themes/panel/datta-able/fonts/material/css/materialdesignicons.min.css') }}">
        <link rel="stylesheet" href="{{ asset('themes/panel/datta-able/plugins/animation/css/animate.min.css') }}">
        <link rel="stylesheet" href="{{ asset('themes/panel/datta-able/plugins/jquery-scrollbar/css/perfect-scrollbar.min.css') }}">
        <link rel="stylesheet" href="{{ asset('themes/panel/dist/plugins/Responsive-2.2.5/css/responsive.dataTables.min.css') }}">
        <link rel="stylesheet" href="{{ asset('themes/panel/datta-able/css/style.min.css') }}">
        <link rel="stylesheet" href="{{ asset('themes/panel/dist/css/admin-ui.min.css') }}">
        <link rel="stylesheet" href="{{ asset('themes/panel/dist/css/custom.min.css') }}">
        <link rel="stylesheet" href="{{ asset('themes/panel/dist/css/yajra-custom.min.css') }}">
        <link rel="stylesheet" href="{{ asset('themes/panel/dist/css/validation-error.min.css') }}">
        <link rel="stylesheet" href="{{ asset('themes/panel/modules/mediamanager/css/media-manager.min.css') }}">
        @if(request()->is('vendor*'))
            <link rel="stylesheet" href="{{ asset('themes/panel/dist/css/vendor-responsiveness.min.css') }}">
        @endif

        @routes
        @vite('resources/js/panel/app.js')
        @inertiaHead
    </head>
    <body>
        @inertia
    </body>
</html>
