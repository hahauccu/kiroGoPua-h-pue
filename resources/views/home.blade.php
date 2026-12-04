<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#1c0f0b] text-[#f7efe0] flex items-center justify-center p-6">
    <main class="max-w-xl text-center">
        <h1 class="text-4xl font-bold text-[#e0b252]">{{ config('app.name') }}</h1>
        <p class="mt-4 leading-relaxed text-[#cdb89f]">
            A 3,000-year-old random number generator from Taiwan’s temples, coming soon.
        </p>
    </main>
</body>
</html>
