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
<body class="min-h-screen overflow-hidden bg-[#1c0f0b] text-[#f7efe0]" @if (config('app.debug')) data-scene-debug @endif>
    {{-- scene-foundation spec (SCENE-REQ-003, SCENE-REQ-004): the 3D stage sits behind the page. --}}
    <div x-data="stage" class="fixed inset-0" data-test="stage">
        <canvas id="stage" x-ref="canvas" x-show="!failed" class="block h-full w-full" aria-hidden="true"></canvas>
        <p x-cloak x-show="failed" role="status" data-test="no-webgl" class="absolute inset-x-0 bottom-6 px-6 text-center text-sm text-[#cdb89f]">{{ __('ui.scene.no_webgl') }}</p>
    </div>

    {{-- ritual-ui-flow spec: screens on top of the stage; every result comes from the server. --}}
    <div x-data="ritual" class="pointer-events-none relative flex min-h-screen flex-col items-center justify-between p-6 [text-shadow:0_2px_8px_#000]">
        <header class="pointer-events-auto flex w-full items-center justify-between">
            <span class="font-bold tracking-widest text-[#e0b252]" x-show="screen !== 'home'" x-cloak>{{ __('ui.app.title') }}</span>
            <span x-show="screen === 'home'"></span>
            <span class="text-sm text-[#cdb89f]" x-show="state && state.phase !== 'idle' && screen !== 'home'" x-cloak x-text="attempt()"></span>
        </header>

        {{-- Home --}}
        <div x-show="screen === 'home'" class="pointer-events-auto flex flex-col items-center gap-8">
            <main class="max-w-xl text-center">
                <h1 class="text-4xl font-bold text-[#e0b252]">{{ __('ui.app.title') }}</h1>
                <p class="mt-4 leading-relaxed text-[#cdb89f]">{{ __('ui.app.tagline') }}</p>
            </main>
            <button type="button" @click="begin()" :disabled="busy" class="rounded bg-[#b3261e] px-8 py-3 text-lg font-bold text-[#f7efe0] shadow-lg hover:bg-[#cf3b31]">{{ __('ui.ritual.start') }}</button>
            @include('partials.locale-switch')
        </div>

        {{-- Meditating --}}
        <div x-show="screen === 'meditating'" x-cloak class="pointer-events-auto max-w-xl rounded bg-black/55 p-6 text-center">
            <h2 class="text-2xl font-bold text-[#e0b252]">{{ __('ui.ritual.meditate_title') }}</h2>
            <p class="mt-3 text-[#cdb89f]">{{ __('ui.ritual.meditate_body') }}</p>
            <p class="mt-4 text-5xl font-bold text-[#f7efe0]" x-text="remaining"></p>
            <button type="button" @click="ready()" :disabled="busy" class="mt-4 rounded bg-[#b3261e] px-6 py-2 font-bold">{{ __('ui.ritual.ready') }}</button>
        </div>

        {{-- Drawing / throwing / finding: status line only --}}
        <p x-show="screen === 'drawing'" x-cloak class="mt-auto mb-10 text-lg text-[#cdb89f]">{{ __('ui.ritual.drawing') }}</p>
        <p x-show="screen === 'finding'" x-cloak class="mt-auto mb-10 text-lg text-[#cdb89f]" x-text="fortune ? t('ritual.finding', { number: fortune.number }) : ''"></p>

        {{-- Drawn: tap to throw --}}
        <div x-show="screen === 'drawn'" x-cloak class="pointer-events-auto mt-auto mb-6 rounded bg-black/55 p-5 text-center">
            <p class="text-xl font-bold text-[#e0b252]" x-text="stick ? t('ritual.drawn', { number: stick.number }) + ' · ' + stick.label + ' · ' + stick.ganzhi : ''"></p>
            <button type="button" @click="throwBlocks()" :disabled="busy" class="mt-3 rounded bg-[#b3261e] px-6 py-2 font-bold">{{ __('ui.ritual.throw_hint') }}</button>
        </div>

        {{-- Result of a throw --}}
        <div x-show="screen === 'result'" x-cloak class="pointer-events-auto mt-auto mb-6 max-w-lg rounded bg-black/60 p-5 text-center">
            <p class="text-2xl font-bold text-[#e0b252]" x-text="outcome ? t('outcome.' + outcome + '.title') : ''"></p>
            <p class="mt-2 text-[#cdb89f]" x-text="outcome ? t('outcome.' + outcome + '.body') : ''"></p>
            <div class="mt-4 flex justify-center gap-3">
                <button type="button" x-show="state && state.phase === 'confirmed'" @click="getSlip()" :disabled="busy" class="rounded bg-[#b3261e] px-6 py-2 font-bold">{{ __('ui.ritual.read') }}</button>
                <button type="button" x-show="state && state.phase === 'awaiting_throw'" @click="throwBlocks()" :disabled="busy" class="rounded bg-[#b3261e] px-6 py-2 font-bold">{{ __('ui.ritual.throw_again') }}</button>
                <button type="button" x-show="state && state.phase === 'failed' && state.can_draw" @click="drawStick()" :disabled="busy" class="rounded bg-[#b3261e] px-6 py-2 font-bold">{{ __('ui.ritual.redraw') }}</button>
                <button type="button" x-show="state && state.phase === 'failed'" @click="leave()" :disabled="busy" class="rounded border border-[#cdb89f] px-6 py-2">{{ __('ui.ritual.leave') }}</button>
            </div>
        </div>

        {{-- Exhausted: only retry --}}
        <div x-show="screen === 'exhausted'" x-cloak class="pointer-events-auto my-auto max-w-lg rounded bg-black/70 p-6 text-center">
            <p class="text-2xl font-bold text-[#e0b252]" x-text="outcome ? t('outcome.' + outcome + '.title') : ''"></p>
            <h2 class="mt-4 text-3xl font-bold text-[#f7efe0]">{{ __('ui.exhausted.title') }}</h2>
            <p class="mt-3 text-[#cdb89f]">{{ __('ui.exhausted.body') }}</p>
            <button type="button" @click="leave()" :disabled="busy" class="mt-5 rounded bg-[#b3261e] px-8 py-2 font-bold">{{ __('ui.exhausted.retry') }}</button>
        </div>

        {{-- Fortune --}}
        <div x-show="screen === 'fortune'" x-cloak class="pointer-events-auto fixed inset-y-4 right-4 w-[min(26rem,calc(100%-2rem))] overflow-y-auto rounded bg-[#f7efe0] p-5 text-[#2b1a12] [text-shadow:none]">
            <template x-if="fortune">
                <div>
                    <div class="flex items-baseline justify-between border-b-2 border-[#b3261e] pb-2">
                        <h2 class="font-bold text-[#b3261e]" x-text="(locale === 'en' ? t('ritual.stick', { number: fortune.number }) + ' · ' : '') + fortune.label + ' · ' + fortune.ganzhi"></h2>
                        <p x-show="fortune.grade">
                            <span x-show="locale === 'en'" x-text="fortune.grade ? fortune.grade.en + ' · ' : ''"></span><span x-text="fortune.grade ? fortune.grade.zh : ''"></span>
                            <span class="ml-1 rounded bg-[#b3261e] px-2 text-[#f7efe0]" x-text="fortune.verdict ? (locale === 'en' ? fortune.verdict.en + ' ' : '') + fortune.verdict.zh : ''"></span>
                        </p>
                    </div>
                    <p class="mt-4 text-center text-xl leading-loose tracking-widest" lang="zh-Hant">
                        <template x-for="line in fortune.lines || []"><span class="block" x-text="line"></span></template>
                    </p>
                    <div x-show="locale !== 'en'" class="mt-3 border-t border-dashed border-[#b9a582] pt-3">
                        <h3 class="font-bold text-[#b3261e]">{{ __('ui.poem.reading') }}</h3>
                        <p lang="zh-Hant" x-text="fortune.explanation ? fortune.explanation.zh : ''"></p>
                    </div>
                    <button type="button" @click="showEnglish = !showEnglish" class="mt-3 text-sm text-[#b3261e] underline" x-text="showEnglish ? t('poem.hide_english') : t('poem.show_english')"></button>
                    <div x-show="showEnglish" class="mt-2" lang="en">
                        <h3 class="font-bold text-[#b3261e]">{{ __('ui.poem.translation') }}</h3>
                        <template x-for="line in fortune.translation || []"><span class="block" x-text="line"></span></template>
                        <h3 class="mt-2 font-bold text-[#b3261e]">{{ __('ui.poem.meaning') }}</h3>
                        <p x-text="fortune.explanation ? fortune.explanation.en : ''"></p>
                    </div>
                    <div class="mt-4 border-t border-[#b9a582] pt-3">
                        <h3 class="font-bold text-[#b3261e]">{{ __('ui.share.title') }}</h3>
                        <form @submit.prevent="share()" class="mt-2 flex gap-2" x-show="!shareUrl">
                            <input type="text" maxlength="40" x-model="shareName" placeholder="{{ __('ui.share.name_placeholder') }}" class="min-w-0 flex-1 rounded border border-[#b9a582] bg-white px-2 py-1">
                            <button type="submit" :disabled="busy" class="rounded bg-[#b3261e] px-3 py-1 text-[#f7efe0]">{{ __('ui.share.create_link') }}</button>
                        </form>
                        <p x-show="shareUrl" class="mt-2 break-all text-sm">{{ __('ui.share.link_ready') }} <a :href="shareUrl" class="text-[#b3261e] underline" x-text="shareUrl" target="_blank" rel="noopener"></a></p>
                    </div>
                    <button type="button" @click="leave()" :disabled="busy" class="mt-4 w-full rounded border border-[#b3261e] py-2 text-[#b3261e]">{{ __('ui.share.home') }}</button>
                </div>
            </template>
        </div>

        <p x-show="error" x-cloak class="pointer-events-auto fixed bottom-2 left-1/2 -translate-x-1/2 rounded bg-black/70 px-3 py-1 text-sm text-[#f7efe0]" x-text="error"></p>
    </div>
</body>
</html>
