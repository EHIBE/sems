<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#0B5D33" media="(prefers-color-scheme: light)" data-light="#0B5D33" data-dark="#0E3F26">
        <meta name="theme-color" content="#0E3F26" media="(prefers-color-scheme: dark)" data-light="#0B5D33" data-dark="#0E3F26">
        <script src="/theme-init.js?v=3"></script>

        <link rel="icon" href="/favicon.svg?v=3" type="image/svg+xml">
        <link rel="icon" href="/favicon.ico?v=3" sizes="48x48">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png?v=3">

        @vite(['resources/css/app.css', 'resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])
        <x-inertia::head>
            <title>{{ config('app.name', 'Scoring and Event Monitoring System') }}</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
    </body>
</html>
