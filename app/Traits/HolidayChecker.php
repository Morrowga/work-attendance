<?php

namespace App\Traits;

use Carbon\Carbon;

trait HolidayChecker
{
    /**
     * Check if a given date is a weekend (Saturday or Sunday)
     */
    public function isWeekend(string $date): bool
    {
        $carbon = Carbon::parse($date);
        return $carbon->isWeekend();
    }

    /**
     * Check if a given date is a public holiday in Myanmar
     */
    public function isMyanmarHoliday(string $date): bool
    {
        $holidays = $this->getMyanmarHolidays();
        return in_array($date, $holidays);
    }

    /**
     * Check if a given date is a public holiday in Japan
     */
    public function isJapanHoliday(string $date): bool
    {
        $holidays = $this->getJapanHolidays();
        return in_array($date, $holidays);
    }

    /**
     * Check if a given date is a holiday (weekend or public holiday) for Myanmar
     */
    public function isMyanmarHolidayOrWeekend(string $date): bool
    {
        return $this->isWeekend($date) || $this->isMyanmarHoliday($date);
    }

    /**
     * Check if a given date is a holiday (weekend or public holiday) for Japan
     */
    public function isJapanHolidayOrWeekend(string $date): bool
    {
        return $this->isWeekend($date) || $this->isJapanHoliday($date);
    }

    /**
     * Get all Myanmar public holidays for 2025-2027
     */
    private function getMyanmarHolidays(): array
    {
        return array_merge(
            $this->getMyanmarHolidays2025(),
            $this->getMyanmarHolidays2026(),
            $this->getMyanmarHolidays2027()
        );
    }

    /**
     * Get all Japan public holidays for 2025-2027
     */
    private function getJapanHolidays(): array
    {
        return array_merge(
            $this->getJapanHolidays2025(),
            $this->getJapanHolidays2026(),
            $this->getJapanHolidays2027()
        );
    }

    /**
     * Myanmar public holidays for 2025
     */
    private function getMyanmarHolidays2025(): array
    {
        return [
            '2025-01-01', // New Year's Day
            '2025-01-04', // Independence Day
            '2025-02-12', // Union Day
            '2025-03-02', // Peasants' Day
            '2025-03-13', // Full Moon Day of Tabaung
            '2025-03-27', // Armed Forces Day
            '2025-04-13', // Thingyan Festival Day 1
            '2025-04-14', // Thingyan Festival Day 2
            '2025-04-15', // Thingyan Festival Day 3
            '2025-04-16', // Thingyan Festival Day 4
            '2025-04-17', // Myanmar New Year Day
            '2025-05-01', // Labour Day
            '2025-07-11', // Full Moon Day of Waso (Beginning of Buddhist Lent)
            '2025-07-19', // Martyrs' Day
            '2025-10-09', // Full Moon Day of Thadingyut (End of Buddhist Lent)
            '2025-11-08', // Full Moon Day of Tazaungmone
            '2025-12-07', // National Day
            '2025-12-25', // Christmas Day
        ];
    }

    /**
     * Myanmar public holidays for 2026
     */
    private function getMyanmarHolidays2026(): array
    {
        return [
            '2026-01-01', // New Year's Day
            '2026-01-04', // Independence Day
            '2026-02-12', // Union Day
            '2026-03-02', // Peasants' Day
            '2026-03-02', // Full Moon Day of Tabaung (coincides with Peasants' Day)
            '2026-03-27', // Armed Forces Day
            '2026-04-13', // Thingyan Festival Day 1
            '2026-04-14', // Thingyan Festival Day 2
            '2026-04-15', // Thingyan Festival Day 3
            '2026-04-16', // Thingyan Festival Day 4
            '2026-04-17', // Myanmar New Year Day
            '2026-05-01', // Labour Day
            '2026-07-30', // Full Moon Day of Waso (Beginning of Buddhist Lent)
            '2026-07-19', // Martyrs' Day
            '2026-10-28', // Full Moon Day of Thadingyut (End of Buddhist Lent)
            '2026-11-27', // Full Moon Day of Tazaungmone
            '2026-12-07', // National Day
            '2026-12-25', // Christmas Day
        ];
    }

    /**
     * Myanmar public holidays for 2027
     */
    private function getMyanmarHolidays2027(): array
    {
        return [
            '2027-01-01', // New Year's Day
            '2027-01-04', // Independence Day
            '2027-02-12', // Union Day
            '2027-03-02', // Peasants' Day
            '2027-03-21', // Full Moon Day of Tabaung
            '2027-03-27', // Armed Forces Day
            '2027-04-13', // Thingyan Festival Day 1
            '2027-04-14', // Thingyan Festival Day 2
            '2027-04-15', // Thingyan Festival Day 3
            '2027-04-16', // Thingyan Festival Day 4
            '2027-04-17', // Myanmar New Year Day
            '2027-05-01', // Labour Day
            '2027-07-19', // Martyrs' Day
            '2027-07-19', // Full Moon Day of Waso (Beginning of Buddhist Lent - coincides)
            '2027-10-17', // Full Moon Day of Thadingyut (End of Buddhist Lent)
            '2027-11-16', // Full Moon Day of Tazaungmone
            '2027-12-07', // National Day
            '2027-12-25', // Christmas Day
        ];
    }

    /**
     * Japan public holidays for 2025
     */
    private function getJapanHolidays2025(): array
    {
        return [
            '2025-01-01', // New Year's Day
            '2025-01-13', // Coming of Age Day (2nd Monday of January)
            '2025-02-11', // National Foundation Day
            '2025-02-23', // Emperor's Birthday
            '2025-03-20', // Vernal Equinox Day
            '2025-04-29', // Showa Day
            '2025-05-03', // Constitution Memorial Day
            '2025-05-04', // Greenery Day
            '2025-05-05', // Children's Day
            '2025-07-21', // Marine Day (3rd Monday of July)
            '2025-08-11', // Mountain Day
            '2025-09-15', // Respect for the Aged Day (3rd Monday of September)
            '2025-09-23', // Autumnal Equinox Day
            '2025-10-13', // Sports Day (2nd Monday of October)
            '2025-11-03', // Culture Day
            '2025-11-23', // Labour Thanksgiving Day
        ];
    }

    /**
     * Japan public holidays for 2026
     */
    private function getJapanHolidays2026(): array
    {
        return [
            '2026-01-01', // New Year's Day
            '2026-01-12', // Coming of Age Day (2nd Monday of January)
            '2026-02-11', // National Foundation Day
            '2026-02-23', // Emperor's Birthday
            '2026-03-20', // Vernal Equinox Day
            '2026-04-29', // Showa Day
            '2026-05-03', // Constitution Memorial Day
            '2026-05-04', // Greenery Day
            '2026-05-05', // Children's Day
            '2026-05-06', // Substitute Holiday (when May 5 falls on Tuesday)
            '2026-07-20', // Marine Day (3rd Monday of July)
            '2026-08-11', // Mountain Day
            '2026-09-21', // Respect for the Aged Day (3rd Monday of September)
            '2026-09-22', // Autumnal Equinox Day
            '2026-10-12', // Sports Day (2nd Monday of October)
            '2026-11-03', // Culture Day
            '2026-11-23', // Labour Thanksgiving Day
        ];
    }

    /**
     * Japan public holidays for 2027
     */
    private function getJapanHolidays2027(): array
    {
        return [
            '2027-01-01', // New Year's Day
            '2027-01-11', // Coming of Age Day (2nd Monday of January)
            '2027-02-11', // National Foundation Day
            '2027-02-23', // Emperor's Birthday
            '2027-03-21', // Vernal Equinox Day
            '2027-04-29', // Showa Day
            '2027-05-03', // Constitution Memorial Day
            '2027-05-04', // Greenery Day
            '2027-05-05', // Children's Day
            '2027-07-19', // Marine Day (3rd Monday of July)
            '2027-08-11', // Mountain Day
            '2027-09-20', // Respect for the Aged Day (3rd Monday of September)
            '2027-09-23', // Autumnal Equinox Day
            '2027-10-11', // Sports Day (2nd Monday of October)
            '2027-11-03', // Culture Day
            '2027-11-23', // Labour Thanksgiving Day
        ];
    }

    /**
     * Get holiday name for a given date and country
     */
    public function getHolidayName(string $date, string $country = 'japan'): ?string
    {
        if ($this->isWeekend($date)) {
            $carbon = Carbon::parse($date);
            return $carbon->format('l'); // Returns "Saturday" or "Sunday"
        }

        $holidays = $country === 'myanmar' ? $this->getMyanmarHolidayNames() : $this->getJapanHolidayNames();

        return $holidays[$date] ?? null;
    }

    /**
     * Get Myanmar holiday names mapped to dates
     */
    private function getMyanmarHolidayNames(): array
    {
        return [
            // 2025
            '2025-01-01' => 'New Year\'s Day',
            '2025-01-04' => 'Independence Day',
            '2025-02-12' => 'Union Day',
            '2025-03-02' => 'Peasants\' Day',
            '2025-03-13' => 'Full Moon Day of Tabaung',
            '2025-03-27' => 'Armed Forces Day',
            '2025-04-13' => 'Thingyan Festival Day 1',
            '2025-04-14' => 'Thingyan Festival Day 2',
            '2025-04-15' => 'Thingyan Festival Day 3',
            '2025-04-16' => 'Thingyan Festival Day 4',
            '2025-04-17' => 'Myanmar New Year Day',
            '2025-05-01' => 'Labour Day',
            '2025-07-11' => 'Full Moon Day of Waso',
            '2025-07-19' => 'Martyrs\' Day',
            '2025-10-09' => 'Full Moon Day of Thadingyut',
            '2025-11-08' => 'Full Moon Day of Tazaungmone',
            '2025-12-07' => 'National Day',
            '2025-12-25' => 'Christmas Day',

            // 2026
            '2026-01-01' => 'New Year\'s Day',
            '2026-01-04' => 'Independence Day',
            '2026-02-12' => 'Union Day',
            '2026-03-02' => 'Peasants\' Day / Full Moon Day of Tabaung',
            '2026-03-27' => 'Armed Forces Day',
            '2026-04-13' => 'Thingyan Festival Day 1',
            '2026-04-14' => 'Thingyan Festival Day 2',
            '2026-04-15' => 'Thingyan Festival Day 3',
            '2026-04-16' => 'Thingyan Festival Day 4',
            '2026-04-17' => 'Myanmar New Year Day',
            '2026-05-01' => 'Labour Day',
            '2026-07-19' => 'Martyrs\' Day',
            '2026-07-30' => 'Full Moon Day of Waso',
            '2026-10-28' => 'Full Moon Day of Thadingyut',
            '2026-11-27' => 'Full Moon Day of Tazaungmone',
            '2026-12-07' => 'National Day',
            '2026-12-25' => 'Christmas Day',

            // 2027
            '2027-01-01' => 'New Year\'s Day',
            '2027-01-04' => 'Independence Day',
            '2027-02-12' => 'Union Day',
            '2027-03-02' => 'Peasants\' Day',
            '2027-03-21' => 'Full Moon Day of Tabaung',
            '2027-03-27' => 'Armed Forces Day',
            '2027-04-13' => 'Thingyan Festival Day 1',
            '2027-04-14' => 'Thingyan Festival Day 2',
            '2027-04-15' => 'Thingyan Festival Day 3',
            '2027-04-16' => 'Thingyan Festival Day 4',
            '2027-04-17' => 'Myanmar New Year Day',
            '2027-05-01' => 'Labour Day',
            '2027-07-19' => 'Martyrs\' Day / Full Moon Day of Waso',
            '2027-10-17' => 'Full Moon Day of Thadingyut',
            '2027-11-16' => 'Full Moon Day of Tazaungmone',
            '2027-12-07' => 'National Day',
            '2027-12-25' => 'Christmas Day',
        ];
    }

    /**
     * Get Japan holiday names mapped to dates
     */
    private function getJapanHolidayNames(): array
    {
        return [
            // 2025
            '2025-01-01' => 'New Year\'s Day',
            '2025-01-13' => 'Coming of Age Day',
            '2025-02-11' => 'National Foundation Day',
            '2025-02-23' => 'Emperor\'s Birthday',
            '2025-03-20' => 'Vernal Equinox Day',
            '2025-04-29' => 'Showa Day',
            '2025-05-03' => 'Constitution Memorial Day',
            '2025-05-04' => 'Greenery Day',
            '2025-05-05' => 'Children\'s Day',
            '2025-07-21' => 'Marine Day',
            '2025-08-11' => 'Mountain Day',
            '2025-09-15' => 'Respect for the Aged Day',
            '2025-09-23' => 'Autumnal Equinox Day',
            '2025-10-13' => 'Sports Day',
            '2025-11-03' => 'Culture Day',
            '2025-11-23' => 'Labour Thanksgiving Day',

            // 2026
            '2026-01-01' => 'New Year\'s Day',
            '2026-01-12' => 'Coming of Age Day',
            '2026-02-11' => 'National Foundation Day',
            '2026-02-23' => 'Emperor\'s Birthday',
            '2026-03-20' => 'Vernal Equinox Day',
            '2026-04-29' => 'Showa Day',
            '2026-05-03' => 'Constitution Memorial Day',
            '2026-05-04' => 'Greenery Day',
            '2026-05-05' => 'Children\'s Day',
            '2026-05-06' => 'Substitute Holiday',
            '2026-07-20' => 'Marine Day',
            '2026-08-11' => 'Mountain Day',
            '2026-09-21' => 'Respect for the Aged Day',
            '2026-09-22' => 'Autumnal Equinox Day',
            '2026-10-12' => 'Sports Day',
            '2026-11-03' => 'Culture Day',
            '2026-11-23' => 'Labour Thanksgiving Day',

            // 2027
            '2027-01-01' => 'New Year\'s Day',
            '2027-01-11' => 'Coming of Age Day',
            '2027-02-11' => 'National Foundation Day',
            '2027-02-23' => 'Emperor\'s Birthday',
            '2027-03-21' => 'Vernal Equinox Day',
            '2027-04-29' => 'Showa Day',
            '2027-05-03' => 'Constitution Memorial Day',
            '2027-05-04' => 'Greenery Day',
            '2027-05-05' => 'Children\'s Day',
            '2027-07-19' => 'Marine Day',
            '2027-08-11' => 'Mountain Day',
            '2027-09-20' => 'Respect for the Aged Day',
            '2027-09-23' => 'Autumnal Equinox Day',
            '2027-10-11' => 'Sports Day',
            '2027-11-03' => 'Culture Day',
            '2027-11-23' => 'Labour Thanksgiving Day',
        ];
    }
}
