<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Picks the page language from the locale cookie (I18N-REQ-001, I18N-REQ-004).
 * Anything outside the supported list falls back to English; Accept-Language is ignored on purpose (D-14).
 */
class SetLocale
{
    public const COOKIE = 'locale';

    public function handle(Request $request, Closure $next): Response
    {
        App::setLocale(self::resolve($request->cookie(self::COOKIE)));

        return $next($request);
    }

    public static function resolve(mixed $value): string
    {
        /** @var list<string> $supported */
        $supported = config('app.supported_locales');

        // The default is the first supported locale, not config('app.locale'): App::setLocale() rewrites
        // that key, so a long-lived process would carry one visitor's language over to the next.
        return is_string($value) && in_array($value, $supported, true)
            ? $value
            : $supported[0];
    }
}
