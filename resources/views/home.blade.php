<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.ui-strings')
</head>
<body class="min-h-screen bg-[#1c0f0b] text-[#f7efe0] flex flex-col items-center justify-center gap-8 p-6">
    <main class="max-w-xl text-center">
        <h1 class="text-4xl font-bold text-[#e0b252]">{{ __('ui.app.title') }}</h1>
        <p class="mt-4 leading-relaxed text-[#cdb89f]">{{ __('ui.app.tagline') }}</p>
    </main>
    @include('partials.locale-switch')
</body>
</html>
