<?php

namespace App\Traits;

use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

trait CsvExportable
{
    /**
     * Export data to CSV format
     *
     * @param Collection $data
     * @param array $headers
     * @param string $filename
     * @return StreamedResponse
     */
    public function exportToCsv(Collection $data, array $headers, string $filename = null): StreamedResponse
    {
        $filename = $filename ?: 'export_' . date('Y-m-d_H-i-s') . '.csv';

        $callback = function() use ($data, $headers) {
            $file = fopen('php://output', 'w');

            // Add BOM for proper UTF-8 encoding in Excel
            fwrite($file, "\xEF\xBB\xBF");

            // Write headers
            fputcsv($file, array_values($headers));

            // Write data rows
            foreach ($data as $row) {
                $csvRow = [];
                foreach (array_keys($headers) as $key) {
                    $csvRow[] = $this->formatCsvValue($row, $key);
                }
                fputcsv($file, $csvRow);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    /**
     * Format value for CSV output
     *
     * @param mixed $row
     * @param string $key
     * @return string
     */
    private function formatCsvValue($row, string $key): string
    {
        // Handle nested object properties (e.g., 'user.name')
        $value = data_get($row, $key);

        if (is_null($value)) {
            return '';
        }

        // Handle datetime formatting
        if ($this->isDateTimeField($key) && $value) {
            return $this->formatDateTime($value);
        }

        // Handle boolean values
        if (is_bool($value)) {
            return $value ? 'Yes' : 'No';
        }

        // Convert to string and clean up
        return (string) $value;
    }

    /**
     * Check if field is a datetime field
     *
     * @param string $key
     * @return bool
     */
    private function isDateTimeField(string $key): bool
    {
        $dateTimeFields = [
            'clock_in_time',
            'clock_out_time',
            'break_start',
            'break_end',
            'created_at',
            'updated_at'
        ];

        return in_array($key, $dateTimeFields) || str_contains($key, '_time') || str_contains($key, '_at');
    }

    /**
     * Format datetime for CSV
     *
     * @param mixed $datetime
     * @return string
     */
    private function formatDateTime($datetime): string
    {
        try {
            if (is_string($datetime)) {
                // Handle time-only format (HH:MM:SS)
                if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $datetime)) {
                    return \Carbon\Carbon::createFromFormat('H:i:s', $datetime)->format('h:i A');
                }
                $datetime = \Carbon\Carbon::parse($datetime);
            }

            if ($datetime instanceof \Carbon\Carbon) {
                // If it's a time field, format as time only
                if (str_contains($datetime->toDateTimeString(), '1970-01-01') ||
                    str_contains($datetime->format('Y-m-d'), '1970-01-01')) {
                    return $datetime->format('h:i A');
                }

                return $datetime->format('Y-m-d h:i A');
            }

            return (string) $datetime;
        } catch (\Exception $e) {
            return (string) $datetime;
        }
    }
}
