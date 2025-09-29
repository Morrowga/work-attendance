<?php

/**
 * General Helper Functions
 *
 * This file contains utility functions that can be used throughout the application.
 * Make sure to autoload this file in composer.json or bootstrap/app.php
 */

if (!function_exists('timeToMinutes')) {
    /**
     * Convert time format (H:MM or HH:MM) to total minutes
     *
     * @param string $timeString Time in format "H:MM" or "HH:MM"
     * @return int Total minutes
     *
     * @example
     * timeToMinutes("1:30")  // Returns 90
     * timeToMinutes("0:15")  // Returns 15
     * timeToMinutes("8:00")  // Returns 480
     * timeToMinutes("12:45") // Returns 765
     */
    function timeToMinutes($timeString)
    {
        if (empty($timeString) || !is_string($timeString)) {
            return 0;
        }

        // Validate time format (H:MM or HH:MM)
        if (!preg_match('/^([0-9]|[01][0-9]|2[0-3]):([0-5][0-9])$/', $timeString)) {
            return 0;
        }

        list($hours, $minutes) = explode(':', $timeString);

        return (int)$hours * 60 + (int)$minutes;
    }
}

if (!function_exists('minutesToTime')) {
    /**
     * Convert minutes back to time format (HH:MM)
     *
     * @param int $minutes Total minutes
     * @return string Time in format "HH:MM"
     *
     * @example
     * minutesToTime(90)   // Returns "01:30"
     * minutesToTime(15)   // Returns "00:15"
     * minutesToTime(480)  // Returns "08:00"
     * minutesToTime(765)  // Returns "12:45"
     */
    function minutesToTime($minutes)
    {
        if ($minutes <= 0) {
            return '00:00';
        }

        $hours = floor($minutes / 60);
        $mins = $minutes % 60;

        return sprintf('%02d:%02d', $hours, $mins);
    }
}

if (!function_exists('addTimeStrings')) {
    /**
     * Add multiple time strings together
     *
     * @param array $timeStrings Array of time strings in "H:MM" format
     * @return string Total time in "HH:MM" format
     *
     * @example
     * addTimeStrings(["1:30", "2:15", "0:45"]) // Returns "04:30"
     */
    function addTimeStrings(array $timeStrings)
    {
        $totalMinutes = 0;

        foreach ($timeStrings as $timeString) {
            $totalMinutes += timeToMinutes($timeString);
        }

        return minutesToTime($totalMinutes);
    }
}

if (!function_exists('subtractTimeStrings')) {
    /**
     * Subtract time string from another time string
     *
     * @param string $time1 First time string (larger)
     * @param string $time2 Second time string (to subtract)
     * @return string Difference in "HH:MM" format
     *
     * @example
     * subtractTimeStrings("8:00", "1:30") // Returns "06:30"
     */
    function subtractTimeStrings($time1, $time2)
    {
        $minutes1 = timeToMinutes($time1);
        $minutes2 = timeToMinutes($time2);

        $difference = max(0, $minutes1 - $minutes2);

        return minutesToTime($difference);
    }
}

if (!function_exists('compareTimeStrings')) {
    /**
     * Compare two time strings
     *
     * @param string $time1 First time string
     * @param string $time2 Second time string
     * @return int Returns -1 if time1 < time2, 0 if equal, 1 if time1 > time2
     *
     * @example
     * compareTimeStrings("1:30", "2:00")  // Returns -1
     * compareTimeStrings("2:00", "2:00")  // Returns 0
     * compareTimeStrings("2:30", "2:00")  // Returns 1
     */
    function compareTimeStrings($time1, $time2)
    {
        $minutes1 = timeToMinutes($time1);
        $minutes2 = timeToMinutes($time2);

        if ($minutes1 < $minutes2) {
            return -1;
        } elseif ($minutes1 > $minutes2) {
            return 1;
        } else {
            return 0;
        }
    }
}

if (!function_exists('isValidTimeFormat')) {
    /**
     * Validate if string is in valid time format (H:MM or HH:MM)
     *
     * @param string $timeString Time string to validate
     * @return bool True if valid, false otherwise
     *
     * @example
     * isValidTimeFormat("1:30")   // Returns true
     * isValidTimeFormat("25:00")  // Returns false
     * isValidTimeFormat("1:65")   // Returns false
     * isValidTimeFormat("abc")    // Returns false
     */
    function isValidTimeFormat($timeString)
    {
        if (empty($timeString) || !is_string($timeString)) {
            return false;
        }

        return preg_match('/^([0-9]|[01][0-9]|2[0-3]):([0-5][0-9])$/', $timeString) === 1;
    }
}

if (!function_exists('decimalHoursToTime')) {
    /**
     * Convert decimal hours to time format (HH:MM)
     *
     * @param float $decimalHours Decimal hours (e.g., 1.5, 8.25)
     * @return string Time in format "HH:MM"
     *
     * @example
     * decimalHoursToTime(1.5)   // Returns "01:30"
     * decimalHoursToTime(8.25)  // Returns "08:15"
     * decimalHoursToTime(0.75)  // Returns "00:45"
     */
    function decimalHoursToTime($decimalHours)
    {
        if ($decimalHours <= 0) {
            return '00:00';
        }

        $hours = floor($decimalHours);
        $minutes = round(($decimalHours - $hours) * 60);

        // Handle edge case where rounding gives 60 minutes
        if ($minutes >= 60) {
            $hours += 1;
            $minutes = 0;
        }

        return sprintf('%02d:%02d', $hours, $minutes);
    }
}

if (!function_exists('timeToDecimalHours')) {
    /**
     * Convert time format (H:MM or HH:MM) to decimal hours
     *
     * @param string $timeString Time in format "H:MM" or "HH:MM"
     * @return float Decimal hours
     *
     * @example
     * timeToDecimalHours("1:30")  // Returns 1.5
     * timeToDecimalHours("8:15")  // Returns 8.25
     * timeToDecimalHours("0:45")  // Returns 0.75
     */
    function timeToDecimalHours($timeString)
    {
        $minutes = timeToMinutes($timeString);
        return round($minutes / 60, 2);
    }
}

if (!function_exists('formatTimeForDisplay')) {
    /**
     * Format time for human-readable display
     *
     * @param string|int $time Time string or minutes
     * @param bool $showHours Whether to show "hours" text
     * @return string Formatted time for display
     *
     * @example
     * formatTimeForDisplay("1:30")        // Returns "1:30"
     * formatTimeForDisplay(90)            // Returns "1:30"
     * formatTimeForDisplay("1:30", true)  // Returns "1:30 hours"
     */
    function formatTimeForDisplay($time, $showHours = false)
    {
        if (is_numeric($time)) {
            $timeString = minutesToTime($time);
        } else {
            $timeString = $time;
        }

        if (!isValidTimeFormat($timeString)) {
            return '00:00';
        }

        // Remove leading zero from hours for display
        $parts = explode(':', $timeString);
        $hours = (int)$parts[0];
        $minutes = $parts[1];

        $formatted = $hours . ':' . $minutes;

        return $showHours ? $formatted . ' hours' : $formatted;
    }
}

if (!function_exists('calculateWorkingHours')) {
    /**
     * Calculate working hours between two time strings
     *
     * @param string $clockIn Clock in time "HH:MM"
     * @param string $clockOut Clock out time "HH:MM"
     * @param string $breakTime Break time "HH:MM" (optional)
     * @return string Working hours in "HH:MM" format
     *
     * @example
     * calculateWorkingHours("09:00", "17:00")           // Returns "08:00"
     * calculateWorkingHours("09:00", "17:00", "1:00")   // Returns "07:00"
     */
    function calculateWorkingHours($clockIn, $clockOut, $breakTime = '00:00')
    {
        $clockInMinutes = timeToMinutes($clockIn);
        $clockOutMinutes = timeToMinutes($clockOut);
        $breakMinutes = timeToMinutes($breakTime);

        // Handle next day clock out
        if ($clockOutMinutes < $clockInMinutes) {
            $clockOutMinutes += 24 * 60; // Add 24 hours
        }

        $workingMinutes = $clockOutMinutes - $clockInMinutes - $breakMinutes;
        $workingMinutes = max(0, $workingMinutes); // Ensure non-negative

        return minutesToTime($workingMinutes);
    }
}
