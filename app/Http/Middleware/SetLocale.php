<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

/**
 * Picks the site language: the visitor's choice (cookie), else the browser language
 * (Croatian for hr/bs/sr/sh browsers), else APP_LOCALE.
 */
class SetLocale
{
    public const LOCALES = ['en' => 'English', 'hr' => 'Hrvatski'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->cookie('locale');
        if (! isset(self::LOCALES[$locale])) {
            $locale = $this->fromBrowser($request) ?? config('app.locale');
        }
        if (isset(self::LOCALES[$locale])) {
            app()->setLocale($locale);
            Carbon::setLocale($locale);
        }

        return $next($request);
    }

    private function fromBrowser(Request $request): ?string
    {
        foreach ($request->getLanguages() as $language) {
            $code = strtolower(substr($language, 0, 2));
            if (in_array($code, ['hr', 'bs', 'sr', 'sh'], true)) {
                return 'hr';
            }
            if ($code === 'en') {
                return 'en';
            }
        }

        return null;
    }
}
