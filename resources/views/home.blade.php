<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/stage.js'])
    @include('partials.ui-strings')
</head>
{{-- stick-shake-animation spec (SHAKE-REQ-009): debug builds expose window.__oracle for screenshots. --}}
<body class="min-h-screen bg-[#1c0f0b] text-[#f7efe0]" @if (config('app.debug')) data-scene-debug @endif>
    {{-- scene-foundation spec (SCENE-REQ-003, SCENE-REQ-004): the 3D stage sits behind the page. --}}
    <div x-data="stage" class="fixed inset-0" data-test="stage">
        <canvas id="stage" x-ref="canvas" x-show="!failed" class="block h-full w-full" aria-hidden="true"></canvas>
        <p x-cloak x-show="failed" role="status" data-test="no-webgl" class="absolute inset-x-0 bottom-6 px-6 text-center text-sm text-[#cdb89f]">{{ __('ui.scene.no_webgl') }}</p>
    </div>
    <div class="relative flex min-h-screen flex-col items-center justify-center gap-8 p-6">
        <main class="max-w-xl text-center [text-shadow:0_2px_8px_#000]">
            <h1 class="text-4xl font-bold text-[#e0b252]">{{ __('ui.app.title') }}</h1>
            <p class="mt-4 leading-relaxed text-[#cdb89f]">{{ __('ui.app.tagline') }}</p>
        </main>
        @include('partials.locale-switch')
    </div>
</body>
</html>
