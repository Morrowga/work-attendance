<?php

namespace App\Repositories;

use Carbon\Carbon;
use App\Models\User;
use App\Mail\UploadFileMail;
use Illuminate\Http\Request;
use App\Models\System\Employee;
use Illuminate\Support\Facades\DB;
use App\Models\System\EmployeeSlip;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use App\Interfaces\AccountingRepositoryInterface;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class AccountingRepository implements AccountingRepositoryInterface
{
    public function index(Request $request)
    {
        try {
            $employeeId = $request->get('employee');
            $authUser = Auth::user();

            // Build the query with explicit column selection
            $query = Employee::with(['user', 'slips.media'])
                ->join('users', 'employees.user_id', '=', 'users.id')
                ->select('employees.*');

            // Role-based access control using Spatie
            if ($authUser->hasRole('employee')) {
                // Employees can only see their own slips
                $query->where('employees.user_id', $authUser->id);
            } else {
                // Admin/Manager can see all or filter by specific employee
                if ($employeeId && $employeeId !== 'all') {
                    $query->where('employees.id', $employeeId);
                }
            }

            $employees = $query->get();

            // Transform the data to match Vue.js component structure
            $result = [
                'success' => true,
                'data' => $employees->map(function ($employee) {
                    return [
                        'employee' => [
                            'id' => $employee->id,
                            'employee_id' => $employee->employee_id,
                            'name' => $employee->user->name,
                            'email' => $employee->user->email,
                            'position' => $employee->position,
                            'department' => $employee->department,
                        ],
                        'years' => $this->organizeSlipsByYears($employee)
                    ];
                })
            ];

            return $result;

        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    public function uploadSlip(Request $request)
    {
        try {
            DB::beginTransaction();

            $employeeId = $request->input('employee_id');
            $year = $request->input('year');
            $month = $request->input('month');
            $slipType = $request->input('slip_type', 'file');
            $file = $request->file('file');

            // Validate inputs
            if (!$file || !$employeeId || !$year || !$month) {
                throw new \Exception('Missing required parameters');
            }

            // Find employee
            $employee = Employee::with('user')->findOrFail($employeeId);

            // Create slip record
            $slip = EmployeeSlip::create([
                'employee_id' => $employeeId,
                'year' => $year,
                'month' => $month,
                'slip_type' => $slipType,
                'file_name' => $file->getClientOriginalName(),
                'file_size' => $this->formatFileSize($file->getSize()),
            ]);

            // Custom path: employee_id/year/month/
            $customPath = "employee_slips/{$employeeId}/{$year}/" . str_pad($month, 2, '0', STR_PAD_LEFT);

            // Add file to media library with custom path
            $media = $slip->addMediaFromRequest('file')
                ->setName($file->getClientOriginalName())
                ->setFileName($this->generateUniqueFileName($file, $slip))
                ->toMediaCollection('slip_files', 'public', $customPath);

            DB::commit();

            $result = [
                'success' => true,
                'message' => 'File uploaded successfully',
                'data' => [
                    'slip_id' => $slip->id,
                    'file_url' => $media->getUrl(),
                    'file_name' => $media->name,
                    'file_size' => $slip->file_size,
                    'uploaded_at' => $slip->created_at->format('Y-m-d'),
                ]
            ];

            // Send email notification to employee
            Mail::to($employee->user->email)
                ->send(new UploadFileMail($employee, $slip, $media));

            return $result;

        } catch (\Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Organize employee slips by years and months
     */
    private function organizeSlipsByYears(Employee $employee): array
    {
        // Get all years that have slips (last 5 years)
        $currentYear = Carbon::now()->year;
        $years = range($currentYear, $currentYear - 4); // 2025, 2024, 2023, 2022, 2021

        return collect($years)->map(function ($year) use ($employee) {
            return [
                'year' => $year,
                'months' => $this->organizeSlipsByMonths($employee, $year)
            ];
        })->toArray();
    }

    /**
     * Organize slips by months for a specific year
     */
    private function organizeSlipsByMonths(Employee $employee, int $year): array
    {
        $months = [];

        for ($month = 1; $month <= 12; $month++) {
            $monthName = Carbon::create($year, $month, 1)->format('F');

            // Get slips for this specific month and year
            $slips = $employee->slips()
                ->where('year', $year)
                ->where('month', $month)
                ->with('media')
                ->get();

            $files = $slips->map(function ($slip) {
                $media = $slip->getFirstMedia('slip_files');

                return [
                    'id' => $slip->id,
                    'name' => $slip->file_name,
                    'url' => $media ? $media->getUrl() : '#',
                    'size' => $slip->file_size,
                    'uploadedAt' => $slip->created_at->format('Y-m-d'),
                ];
            })->toArray();

            $months[] = [
                'month' => $month,
                'monthName' => $monthName,
                'files' => $files
            ];
        }

        return $months;
    }

    /**
     * Format file size in human readable format
     */
    private function formatFileSize(int $size): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $unitIndex = 0;

        while ($size >= 1024 && $unitIndex < count($units) - 1) {
            $size /= 1024;
            $unitIndex++;
        }

        return round($size, 1) . ' ' . $units[$unitIndex];
    }

    /**
     * Generate unique filename to avoid conflicts
     */
    private function generateUniqueFileName($file, EmployeeSlip $slip): string
    {
        $extension = $file->getClientOriginalExtension();
        $baseName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);

        return $slip->employee->employee_id . '_' .
               $slip->year . '_' .
               str_pad($slip->month, 2, '0', STR_PAD_LEFT) . '_' .
               $slip->slip_type . '_' .
               time() . '.' . $extension;
    }

    /**
     * Get all employees for dropdown
     */
   public function getAllEmployees(): array
    {
        try {
            $authUser = Auth::user();

            $query = Employee::with('user')
                ->join('users', 'employees.user_id', '=', 'users.id')
                ->select('employees.*');

            // Role-based filtering using Spatie
            if ($authUser->hasRole('employee')) {
                // If current user has employee role, only return their own record
                $query->where('employees.user_id', $authUser->id);
            }
            // If not employee (admin/manager), return all employees (no additional filter)

            $employees = $query->get();

            return [
                'success' => true,
                'data' => $employees->map(function ($employee) {
                    return [
                        'id' => $employee->id,
                        'employee_id' => $employee->employee_id,
                        'name' => $employee->user->name,
                        'email' => $employee->user->email,
                        'position' => $employee->position,
                        'department' => $employee->department,
                    ];
                })
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
}
