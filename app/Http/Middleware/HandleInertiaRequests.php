<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Inertia\Middleware;
use Tighten\Ziggy\Ziggy;
use App\Traits\HolidayChecker;
use Illuminate\Http\Request;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Auth;

class HandleInertiaRequests extends Middleware
{
    use HolidayChecker;

    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        // Get available locales
        $availableLocales = config('app.available_locales', ['en' => 'English', 'ja' => 'Japanese']);
        $availableLocaleKeys = array_keys($availableLocales);

        // Determine the locale priority: user lang -> session locale -> app default
        $targetLocale = null;

        // 1. Check authenticated user's language preference first
        $user = Auth::user();
        if ($user && isset($user->lang) && in_array($user->lang, $availableLocaleKeys)) {
            $targetLocale = $user->lang;
        }

        // 2. Fall back to session locale if user doesn't have lang preference
        if (!$targetLocale && $request->session()->has('locale')) {
            $sessionLocale = $request->session()->get('locale');
            if (in_array($sessionLocale, $availableLocaleKeys)) {
                $targetLocale = $sessionLocale;
            }
        }

        // 3. Fall back to app default
        if (!$targetLocale) {
            $targetLocale = config('app.locale', 'en');
        }

        // Set the application locale
        app()->setLocale($targetLocale);

        [$message, $author] = str(Inspiring::quotes()->random())->explode('-');

        $currentLocale = app()->getLocale();

        // Check if today is a holiday based on user's preference
        $holidayInfo = $this->getCurrentHolidayInfo($user);

        return [
            ...parent::share($request),
            'locale' => $currentLocale,
            'availableLocales' => $availableLocales,
            'translations' => $this->getTranslations(),
            'name' => config('app.name'),
            'quote' => ['message' => trim($message), 'author' => trim($author)],
            'auth' => [
                'user' => $user,
                'permissions' => $user ? $user->getAllPermissions()->pluck('name')->toArray() : [],
                'role' => $user ? $user->getRoleNames()->first() : null,
            ],
            'holiday' => $holidayInfo,
            'ziggy' => [
                ...(new Ziggy)->toArray(),
                'location' => $request->url(),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            // Add flash messages
            'flash' => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
                'warning' => $request->session()->get('warning'),
                'info' => $request->session()->get('info'),
            ],
        ];
    }

    private function getTranslations(): array
    {
        $locale = app()->getLocale();
        $path = lang_path("{$locale}.json");

        if (file_exists($path)) {
            $translations = json_decode(file_get_contents($path), true) ?? [];
            return $translations;
        }

        return [];
    }

    /**
     * Get current holiday information based on user's preference
     */
    private function getCurrentHolidayInfo($user): array
    {
        // Get today's date in Japan timezone (or your preferred timezone)
        $today = Carbon::now('Asia/Tokyo')->toDateString();

        // Default holiday info
        $holidayInfo = [
            'isHoliday' => false,
            'isWeekend' => $this->isWeekend($today),
            'holidayName' => null,
            'holidayPreference' => 'ja', // Default
            'date' => $today,
        ];

        if (!$user) {
            return $holidayInfo;
        }

        // Get user's holiday preference
        $userHolidayPreference = $this->getUserHolidayPreference($user);
        $holidayInfo['holidayPreference'] = $userHolidayPreference;

        // Check if today is a holiday based on user's preference
        $isHoliday = $this->isUserHolidayOrWeekend($today, $userHolidayPreference);
        $holidayInfo['isHoliday'] = $isHoliday;

        // Get holiday name if it's a holiday
        if ($isHoliday) {
            $holidayName = $this->getUserHolidayName($today, $userHolidayPreference);
            $holidayInfo['holidayName'] = $holidayName;
        }

        return $holidayInfo;
    }

    /**
     * Get user's holiday preference from employee record
     */
    private function getUserHolidayPreference($user): string
    {
        // First check if user has an employee record with holiday preference
        if ($user->employee && isset($user->employee->holiday)) {
            return $user->employee->holiday;
        }

        // If no employee record or no holiday preference, check user directly
        if (isset($user->holiday)) {
            return $user->holiday;
        }

        // Default to Japan if no preference found
        return 'ja';
    }

    /**
     * Check if date is holiday or weekend based on user's preference
     */
    private function isUserHolidayOrWeekend(string $date, string $userPreference): bool
    {
        return match(strtolower($userPreference)) {
            'mm', 'myanmar' => $this->isMyanmarHolidayOrWeekend($date),
            'ja', 'japan' => $this->isJapanHolidayOrWeekend($date),
            default => $this->isJapanHolidayOrWeekend($date), // Default to Japan
        };
    }

    /**
     * Get holiday name based on user's preference
     */
    private function getUserHolidayName(string $date, string $userPreference): ?string
    {
        $country = match(strtolower($userPreference)) {
            'mm', 'myanmar' => 'myanmar',
            'ja', 'japan' => 'japan',
            default => 'japan', // Default to Japan
        };

        return $this->getHolidayName($date, $country);
    }
}
