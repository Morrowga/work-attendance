<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        \Log::info('=== SetLocale Middleware ===');
        \Log::info('Session ID: ' . $request->session()->getId());
        \Log::info('Session data: ' . json_encode($request->session()->all()));
        \Log::info('Session locale: ' . Session::get('locale', 'not set'));
        \Log::info('App locale before: ' . App::getLocale());

        if (Session::has('locale')) {
            $locale = Session::get('locale');
            \Log::info('Found locale in session: ' . $locale);

            $availableLocales = config('app.available_locales', ['en' => 'English', 'ja' => 'Japanese']);
            \Log::info('Available locales: ' . json_encode($availableLocales));

            if (in_array($locale, array_keys($availableLocales))) {
                App::setLocale($locale);
                \Log::info('✅ Set app locale to: ' . $locale);
            } else {
                \Log::warning('❌ Invalid locale in session: ' . $locale);
            }
        } else {
            \Log::info('No locale found in session, using default');
        }

        \Log::info('App locale after: ' . App::getLocale());

        return $next($request);
    }
}
