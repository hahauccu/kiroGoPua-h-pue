{{-- i18n spec (I18N-REQ-010): works without JavaScript; the current language is marked with aria-current. --}}
<form method="POST" action="{{ route('locale.update') }}" class="flex items-center gap-2 text-sm" data-test="locale-switch">
    @csrf
    <span class="text-[#cdb89f]">{{ __('ui.locale.label') }}</span>
    @foreach (config('app.supported_locales') as $locale)
        <button type="submit" name="locale" value="{{ $locale }}"
            @if (app()->isLocale($locale)) aria-current="true" class="rounded border border-[#e0b252] px-2 text-[#e0b252]" @else class="rounded px-2 text-[#cdb89f] underline" @endif
            lang="{{ $locale === 'zh_TW' ? 'zh-Hant' : 'en' }}">{{ __('ui.locale.'.$locale) }}</button>
    @endforeach
</form>
