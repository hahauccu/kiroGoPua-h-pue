{{-- i18n spec (I18N-REQ-009): the current language's copy for the front end. @json escapes <, >, & and quotes. --}}
<script type="application/json" id="ui-strings">@json(['locale' => app()->getLocale(), 'strings' => trans('ui')])</script>
