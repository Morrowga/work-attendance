<?php

namespace App\Providers;

use App\Repositories\RoleRepository;
use App\Repositories\ExpenseRepository;
use App\Repositories\ProjectRepository;
use Illuminate\Support\ServiceProvider;
use App\Repositories\EmployeeRepository;
use App\Repositories\AccountingRepository;
use App\Repositories\AttendanceRepository;
use App\Repositories\ComparisonRepository;
use App\Interfaces\RoleRepositoryInterface;
use App\Interfaces\ExpenseRepositoryInterface;
use App\Interfaces\ProjectRepositoryInterface;
use App\Interfaces\EmployeeRepositoryInterface;
use App\Repositories\OvertimeRequestRepository;
use App\Interfaces\AccountingRepositoryInterface;
use App\Interfaces\AttendanceRepositoryInterface;
use App\Interfaces\ComparisonRepositoryInterface;
use App\Repositories\EmployeeAttendanceRepository;
use App\Repositories\ScheduleRegistrationRepository;
use App\Interfaces\OvertimeRequestRepositoryInterface;
use App\Interfaces\EmployeeAttendanceRepositoryInterface;
use App\Interfaces\ScheduleRegistrationRepositoryInterface;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(EmployeeRepositoryInterface::class, EmployeeRepository::class);
        $this->app->bind(ProjectRepositoryInterface::class, ProjectRepository::class);
        $this->app->bind(ScheduleRegistrationRepositoryInterface::class, ScheduleRegistrationRepository::class);
        $this->app->bind(AttendanceRepositoryInterface::class, AttendanceRepository::class);
        $this->app->bind(EmployeeAttendanceRepositoryInterface::class, EmployeeAttendanceRepository::class);
        $this->app->bind(ComparisonRepositoryInterface::class, ComparisonRepository::class);
        $this->app->bind(ExpenseRepositoryInterface::class, ExpenseRepository::class);
        $this->app->bind(AccountingRepositoryInterface::class, AccountingRepository::class);
        $this->app->bind(OvertimeRequestRepositoryInterface::class, OvertimeRequestRepository::class);

        //Settings
        $this->app->bind(RoleRepositoryInterface::class, RoleRepository::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
