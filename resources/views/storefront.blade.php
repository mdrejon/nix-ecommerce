<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <link rel="canonical" href="{{ url()->current() }}" inertia="canonical">

        <title inertia>{{ config('app.name', 'NIX eCommerce') }}</title>

        <link rel="stylesheet" href="{{ asset('themes/storefront/datta-able/fonts/fontawesome/css/fontawesome-all.min.css') }}">
        <link rel="stylesheet" href="{{ asset('themes/storefront/assets/css/ionicon.min.css') }}">
        <link rel="stylesheet" href="{{ asset('themes/storefront/assets/css/google-font-roboto.min.css') }}">
        <link rel="stylesheet" href="{{ asset('themes/storefront/assets/css/animate.min.css') }}">
        <link rel="stylesheet" href="{{ asset('themes/storefront/dist/css/intl-tel-input/intlTelInput.min.css') }}">
        <link rel="stylesheet" href="{{ asset('themes/storefront/css/app.min.css') }}">
        <link rel="stylesheet" href="{{ asset('themes/storefront/css/tailwind-custom.min.css') }}">
        <link rel="stylesheet" href="{{ asset('themes/storefront/dist/css/site_custom.min.css') }}">
        <link rel="stylesheet" href="{{ asset('themes/storefront/modules/cms/assets/css/user-custom.css') }}">
        <style>:root { --color-primary: {{ setting('theme.primary_color', '#fcca19') }}; }</style>

        @routes
        @vite('resources/js/storefront/app.js')
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>
