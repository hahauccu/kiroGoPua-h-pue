{{-- share-link spec: public page for a shared reading (SHARE-REQ-007, SHARE-REQ-009). Everything is escaped with {{ }}. --}}
@php($stick = new \App\Domain\Ritual\Stick($poem->number))
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $reading->name ? $reading->name.'’s fortune' : 'A fortune' }} · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#1c0f0b] text-[#f7efe0] p-6">
    <main class="mx-auto max-w-xl">
        <p class="text-sm text-[#cdb89f]">
            @if ($reading->name)
                <span data-test="name">{{ $reading->name }}</span> drew
            @else
                Someone drew
            @endif
            <time data-test="time" datetime="{{ $reading->confirmed_at->toIso8601String() }}">{{ $reading->confirmed_at->format('Y-m-d H:i') }} UTC</time>
        </p>

        <article class="mt-4 rounded bg-[#f7efe0] p-6 text-[#2b1a12]">
            <header class="flex justify-between border-b-2 border-[#b3261e] pb-2">
                <h1 class="font-bold text-[#b3261e]">Stick No. {{ $poem->number }} · {{ $stick->label() }} · {{ $poem->ganzhi }}</h1>
                @if ($poem->grade)
                    <p>{{ $poem->grade->english() }} · {{ $poem->grade->value }} <span class="rounded bg-[#b3261e] px-2 text-[#f7efe0]">{{ $poem->verdict()?->en() }} {{ $poem->verdict()?->zh() }}</span></p>
                @endif
            </header>

            <p class="mt-4 text-center text-xl leading-loose tracking-widest" lang="zh-Hant">
                @foreach ($poem->lines ?? [] as $line)
                    {{ $line }}<br>
                @endforeach
            </p>

            <section class="mt-4 border-t border-dashed border-[#b9a582] pt-3">
                <h2 class="font-bold text-[#b3261e]">Translation</h2>
                <p>
                    @foreach ($poem->translation ?? [] as $line)
                        {{ $line }}<br>
                    @endforeach
                </p>
                <h2 class="mt-3 font-bold text-[#b3261e]">Meaning</h2>
                <p>{{ $poem->explanationEn }}</p>
                <h2 class="mt-3 font-bold text-[#b3261e]" lang="zh-Hant">解籤</h2>
                <p lang="zh-Hant">{{ $poem->explanationZh }}</p>
            </section>
        </article>

        <p class="mt-6 text-center"><a class="text-[#e0b252] underline" href="{{ route('home') }}">Draw your own stick</a></p>
    </main>
</body>
</html>
