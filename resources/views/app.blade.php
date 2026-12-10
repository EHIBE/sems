<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#2A0D63" media="(prefers-color-scheme: light)" data-light="#F3ECFF" data-dark="#2A0D63">
        <meta name="theme-color" content="#2A0D63" media="(prefers-color-scheme: dark)" data-light="#F3ECFF" data-dark="#2A0D63">
        <script src="/theme-init.js?v=3"></script>

        <link rel="icon" href="/images/brand/sems-public-icon.svg?v=1" type="image/svg+xml">
        <link rel="icon" href="/images/brand/sems-public-icon.ico?v=1" sizes="48x48">
        <link rel="apple-touch-icon" href="/images/brand/sems-public-apple-touch.png?v=1">
        <link rel="preload" href="{{ Vite::asset('resources/fonts/tinos-latin-700.woff2') }}" as="font" type="font/woff2" crossorigin>
        <link rel="preload" href="{{ Vite::asset('resources/fonts/big-shoulders-display-latin-wght.woff2') }}" as="font" type="font/woff2" crossorigin>
        <link rel="preload" href="{{ Vite::asset('resources/fonts/dm-sans-latin-wght.woff2') }}" as="font" type="font/woff2" crossorigin>

        @vite(['resources/css/app.css', 'resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])
        <x-inertia::head>
            <title>{{ config('app.name', 'Scoring and Event Monitoring System') }}</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
    </body>
</html>
