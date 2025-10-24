<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title inertia>{{ config('app.name', 'SDATIMS') }}</title>

        <!-- PWA Meta Tags -->
        <meta name="theme-color" content="#ffffff">
        <meta name="theme-color" media="(prefers-color-scheme: dark)" content="#1e1e1e">
        <link rel="manifest" href="/manifest.json">

        <!-- Favicon -->
        <link rel="icon" href="{{ ltrim(config('app.url'), '/') }}/favicon.ico" type="image/x-icon">
        <link rel="shortcut icon" href="{{ ltrim(config('app.url'), '/') }}/favicon.ico" type="image/x-icon">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com" crossorigin>
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">

        <!-- Scripts -->
        @routes
        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx'])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>
