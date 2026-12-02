<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetAdminLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = collect([$request->query('locale'), $request->session()->get('locale'), $request->cookie('filament_language_switch_locale'), config('app.locale')])->first(fn ($locale): bool => in_array($locale, ['ar', 'en'], true)) ?? 'ar';
        $request->session()->put('locale', $locale);
        app()->setLocale($locale);

        return $next($request);
    }
}
