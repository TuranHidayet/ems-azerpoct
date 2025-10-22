<?php

namespace App\Http\Middleware;

use Closure;
use App\Models\Language;

class SetLocale
{
    public function handle($request, Closure $next)
    {
        $lang = $request->query('lang')
            ?? $request->header('Accept-Language')
            ?? session('locale')
            ?? config('app.locale');

        $language = Language::where('code', $lang)
            ->where('is_visible', true)
            ->first();

        if ($language) {
            app()->setLocale($language->code);
            session(['locale' => $language->code]);
        }

        return $next($request);
    }
}
