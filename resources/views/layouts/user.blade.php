<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="Bold Couture – handcrafted satin pyjamas, bonnets, crochet and Seshoeshoe accessories from Maseru, Lesotho.">

    <title>@yield('title', config('app.name', 'Bold Couture') . ' - Elegant Fashion')</title>
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/brand/favicon-32.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/brand/apple-touch-icon.png') }}">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=syne:600,700,800|bodoni-moda:400i,500i|figtree:300,400,500&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/site.js'])
</head>
<body class="site">
    <div class="site-header-bar" aria-hidden="true"></div>
    @include('partials.site-header')

    <main class="site-main">
        @yield('content')
    </main>

    @include('partials.site-footer')
</body>
</html>
