<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use App\Http\Requests\UpdateLocaleRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

/** i18n spec: remembers the visitor's language for a year (I18N-REQ-002). */
class LocaleController extends Controller
{
    private const ONE_YEAR_IN_MINUTES = 60 * 24 * 365;

    public function update(UpdateLocaleRequest $request): JsonResponse|RedirectResponse
    {
        $locale = $request->locale();
        $response = $request->expectsJson()
            ? response()->json(['locale' => $locale])
            : back();

        return $response->cookie(SetLocale::COOKIE, $locale, self::ONE_YEAR_IN_MINUTES);
    }
}
