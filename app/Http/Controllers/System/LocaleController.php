<?php

namespace App\Http\Controllers\System;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

class LocaleController extends Controller
{
    public function switch(Request $request)
    {
        $locale = $request->input('locale');
        $availableLocales = config('app.available_locales', ['en' => 'English', 'ja' => 'Japanese']);

        if (in_array($locale, array_keys($availableLocales))) {
            // Update session
            Session::put('locale', $locale);
            Session::save();

            // Update authenticated user's lang field
            if (Auth::check()) {
                $user = Auth::user();
                $user->lang = $locale;
                $user->save();

                \Log::info('User lang updated to: ' . $locale . ' for user: ' . $user->id);
            }

            App::setLocale($locale);
            \Log::info('Locale switched to: ' . $locale);
        } else {
            \Log::warning('Invalid locale requested: ' . $locale);
        }

        return back();
    }
}
