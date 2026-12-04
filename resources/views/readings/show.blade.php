{{-- share-link spec: public page for a shared reading (SHARE-REQ-007, SHARE-REQ-009). Everything is escaped with {{ }}. --}}
{{-- i18n spec (I18N-REQ-010): copy from lang/*/ui.php; in Chinese the 解籤 comes first and English folds into <details>. --}}
@php
    $stick = new \App\Domain\Ritual\Stick($poem->number);
    $zh = app()->isLocale('zh_TW');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $reading->name ? __('ui.share.page_title', ['name' => $reading->name]) : __('ui.share.page_title_anonymous') }} · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.ui-strings')
</head>
<body class="min-h-screen bg-[#1c0f0b] text-[#f7efe0] p-6">
    <main class="mx-auto max-w-xl">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <p class="text-sm text-[#cdb89f]">
                <span data-test="name">{{ __('ui.share.drew', ['name' => $reading->name ?? __('ui.share.someone')]) }}</span>
                · <time data-test="time" datetime="{{ $reading->confirmed_at->toIso8601String() }}">{{ $reading->confirmed_at->format('Y-m-d H:i') }} UTC</time>
            </p>
            @include('partials.locale-switch')
        </div>
        <article class="mt-4 rounded bg-[#f7efe0] p-6 text-[#2b1a12]">
            <header class="flex justify-between border-b-2 border-[#b3261e] pb-2">
                <h1 class="font-bold text-[#b3261e]">
                    @unless ($zh){{ __('ui.ritual.stick', ['number' => $poem->number]) }} · @endunless<span lang="zh-Hant">{{ $stick->label() }} · {{ $poem->ganzhi }}</span>
                </h1>
                @if ($poem->grade)
                    <p>
                        @unless ($zh){{ $poem->grade->english() }} · @endunless<span lang="zh-Hant">{{ $poem->grade->value }}</span>
                        <span class="rounded bg-[#b3261e] px-2 text-[#f7efe0]">@unless ($zh){{ $poem->verdict()?->en() }} @endunless<span lang="zh-Hant">{{ $poem->verdict()?->zh() }}</span></span>
                    </p>
                @endif
            </header>
            <p class="mt-4 text-center text-xl leading-loose tracking-widest" lang="zh-Hant" data-test="lines">
                @foreach ($poem->lines ?? [] as $line)
                    {{ $line }}<br>
                @endforeach
            </p>
            <section class="mt-4 border-t border-dashed border-[#b9a582] pt-3">
                @if ($zh)
                    <h2 class="font-bold text-[#b3261e]">{{ __('ui.poem.reading') }}</h2>
                    <p lang="zh-Hant">{{ $poem->explanationZh }}</p>
                    <details class="mt-3" data-test="english">
                        <summary class="cursor-pointer text-[#b3261e]">{{ __('ui.poem.show_english') }}</summary>
                        @include('readings.partials.english', ['poem' => $poem])
                    </details>
                @else
                    @include('readings.partials.english', ['poem' => $poem])
                    <h2 class="mt-3 font-bold text-[#b3261e]" lang="zh-Hant">{{ __('ui.poem.reading') }}</h2>
                    <p lang="zh-Hant">{{ $poem->explanationZh }}</p>
                @endif
            </section>
        </article>
        <p class="mt-6 text-center"><a class="text-[#e0b252] underline" href="{{ route('home') }}">{{ __('ui.share.draw_your_own') }}</a></p>
    </main>
</body>
</html>
