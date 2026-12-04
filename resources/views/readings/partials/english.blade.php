<h2 class="mt-2 font-bold text-[#b3261e]">{{ __('ui.poem.translation') }}</h2>
<p lang="en">
    @foreach ($poem->translation ?? [] as $line)
        {{ $line }}<br>
    @endforeach
</p>
<h2 class="mt-3 font-bold text-[#b3261e]">{{ __('ui.poem.meaning') }}</h2>
<p lang="en">{{ $poem->explanationEn }}</p>
