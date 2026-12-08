<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#0B7A6E" media="(prefers-color-scheme: light)" data-light="#D6F7E6" data-dark="#0B7A6E">
        <meta name="theme-color" content="#0B7A6E" media="(prefers-color-scheme: dark)" data-light="#D6F7E6" data-dark="#0B7A6E">
        <script src="/theme-init.js?v=3"></script>

        <link rel="icon" href="/favicon.svg?v=3" type="image/svg+xml">
        <link rel="icon" href="/favicon.ico?v=3" sizes="48x48">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png?v=3">
        <link rel="preload" href="{{ Vite::asset('resources/fonts/tinos-latin-700-italic.woff2') }}" as="font" type="font/woff2" crossorigin>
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
