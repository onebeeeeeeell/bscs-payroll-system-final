<?php


use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AboutController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\ReviewManagementController;
use App\Http\Controllers\WelcomeController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\PayrollProcessController;
use App\Http\Controllers\PayslipController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\PositionController;
use App\Http\Controllers\DeductionController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\PayrollPeriodController;
use App\Http\Controllers\EmployeeOptionController;
use App\Http\Controllers\ContributionRateController;
use App\Http\Controllers\TimeClockController;


Route::get('/', WelcomeController::class)->name('home');

// Public: ang mga gumawa ng system (static, walang input)
Route::get('about', AboutController::class)->name('about');

Route::get('time-clock', [TimeClockController::class, 'index'])->name('time-clock.index');
Route::post('time-clock', [TimeClockController::class, 'store'])->middleware('throttle:60,1')->name('time-clock.store');

// Public: walang login. Naghihintay ng approval ng naka-login na user bago lumabas sa welcome page.
Route::get('reviews/create', [ReviewController::class, 'create'])->name('reviews.create');
Route::post('reviews', [ReviewController::class, 'store'])->middleware('throttle:5,1')->name('reviews.store');


Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');


    // View in the attendance actions: records of one employee (no single-record show page)
    Route::get('/attendance/employees/{employee}', [AttendanceController::class, 'employeeRecords'])
        ->whereNumber('employee')
        ->name('attendance.employee-records');

    // Archive / restore all records of one employee (from the actions of the attendance list)
    Route::delete('/attendance/employees/{employee}', [AttendanceController::class, 'archiveEmployee'])
        ->whereNumber('employee')
        ->name('attendance.employee-records.archive');
    Route::patch('/attendance/employees/{employee}/restore', [AttendanceController::class, 'restoreEmployee'])
        ->whereNumber('employee')
        ->name('attendance.employee-records.restore');

    Route::resource('attendance', AttendanceController::class)->except('show');


    Route::patch('/attendance/{attendance}/restore', [AttendanceController::class, 'restore'])
        ->name('attendance.restore');


    Route::resource('employees', EmployeeController::class);
    Route::patch('employees/{employee}/restore', [EmployeeController::class, 'restore'])
        ->name('employees.restore');


    Route::get('search', SearchController::class)->name('search');


    // Naka-login na users: i-approve, i-archive, at i-restore ang mga review (ang public form ay nasa taas)
    Route::get('reviews', [ReviewManagementController::class, 'index'])->name('reviews.index');
    Route::patch('reviews/{review}/approve', [ReviewManagementController::class, 'approve'])
        ->whereNumber('review')
        ->name('reviews.approve');
    Route::patch('reviews/{review}/archive', [ReviewManagementController::class, 'archive'])
        ->whereNumber('review')
        ->name('reviews.archive');
    Route::patch('reviews/{review}/restore', [ReviewManagementController::class, 'restore'])
        ->whereNumber('review')
        ->name('reviews.restore');


    Route::resource('contribution_rates', ContributionRateController::class)->except(['create', 'show']);
    Route::resource('departments', DepartmentController::class);
    Route::resource('positions', PositionController::class);
    // Dapat nasa taas ng payrolls resource para hindi mapagkamalang payrolls/{payroll}
    Route::get('payrolls/process', [PayrollProcessController::class, 'create'])->name('payrolls.process.create');
    Route::post('payrolls/process', [PayrollProcessController::class, 'store'])->name('payrolls.process.store');
    Route::resource('payrolls', PayrollController::class)->except(['create', 'store']);
    Route::patch('payrolls/{payroll}/restore', [PayrollController::class, 'restore'])->name('payrolls.restore');
    // Walang create/edit/update: ang deductions ay awtomatikong ginagawa ng payroll processing (archive / restore lang)
    // View in the deductions list: deductions of one employee (dapat nasa taas ng resource)
    Route::get('deductions/employees/{employee}', [DeductionController::class, 'employeeRecords'])
        ->whereNumber('employee')
        ->name('deductions.employee-records');
    // Archive / restore all deductions of one employee (from the actions of the deductions list)
    Route::delete('deductions/employees/{employee}', [DeductionController::class, 'archiveEmployee'])
        ->whereNumber('employee')
        ->name('deductions.employee-records.archive');
    Route::patch('deductions/employees/{employee}/restore', [DeductionController::class, 'restoreEmployee'])
        ->whereNumber('employee')
        ->name('deductions.employee-records.restore');
    Route::resource('deductions', DeductionController::class)->only(['index']);
    // View in the payslip list: payslips of one employee (dapat nasa taas ng resource)
    Route::get('payslips/employees/{employee}', [PayslipController::class, 'employeeRecords'])
        ->whereNumber('employee')
        ->name('payslips.employee-records');
    // Archive / restore all payslips of one employee (from the actions of the payslip list)
    Route::delete('payslips/employees/{employee}', [PayslipController::class, 'archiveEmployee'])
        ->whereNumber('employee')
        ->name('payslips.employee-records.archive');
    Route::patch('payslips/employees/{employee}/restore', [PayslipController::class, 'restoreEmployee'])
        ->whereNumber('employee')
        ->name('payslips.employee-records.restore');
    // Walang edit/update: ang payslip ay generate, view, at archive lang
    Route::resource('payslips', PayslipController::class)->except(['edit', 'update']);
    Route::patch('payslips/{payslip}/restore', [PayslipController::class, 'restore'])->name('payslips.restore');
    Route::resource('payroll_periods', PayrollPeriodController::class);
    Route::patch('payroll_periods/{payroll_period}/restore', [PayrollPeriodController::class, 'restore'])->name('payroll_periods.restore');
    Route::post('employee-options/departments', [EmployeeOptionController::class, 'storeDepartment'])->name('employee-options.departments.store');
    Route::patch('employee-options/departments/{department}', [EmployeeOptionController::class, 'updateDepartment'])->name('employee-options.departments.update');
    Route::delete('employee-options/departments/{department}', [EmployeeOptionController::class, 'destroyDepartment'])->name('employee-options.departments.destroy');
    Route::post('employee-options/positions', [EmployeeOptionController::class, 'storePosition'])->name('employee-options.positions.store');
    Route::patch('employee-options/positions/{position}', [EmployeeOptionController::class, 'updatePosition'])->name('employee-options.positions.update');
    Route::delete('employee-options/positions/{position}', [EmployeeOptionController::class, 'destroyPosition'])->name('employee-options.positions.destroy');
    Route::post('employee-options/statuses', [EmployeeOptionController::class, 'storeStatus'])->name('employee-options.statuses.store');
    Route::patch('employee-options/statuses/{status}', [EmployeeOptionController::class, 'updateStatus'])->name('employee-options.statuses.update');
    Route::delete('employee-options/statuses/{status}', [EmployeeOptionController::class, 'destroyStatus'])->name('employee-options.statuses.destroy');
});


require __DIR__ . '/settings.php';
require __DIR__ . '/auth.php';