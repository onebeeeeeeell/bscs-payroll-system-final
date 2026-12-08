<?php

namespace App\Services;

use App\Models\Deduction;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Services\Concerns\SanitizesText;
use App\Support\YearBounds;
use Illuminate\Pagination\LengthAwarePaginator;

/*
 * Read-only: ang deductions ay ginagawa lang ng PayrollProcessingService kasabay
 * ng payroll. Walang manual create/update/delete para hindi magkaiba ang
 * total_deductions ng payroll at ang kabuuan ng deductions nito.
 */
class DeductionService
{
    use SanitizesText;

    /**
     * One row per employee (the deductions of each employee are on the employee
     * deductions page).
     *
     * @param array<string, mixed> $filters search, date, department_id, position_id
     */
    public function paginate(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        return Deduction::query()
            ->forFilters($this->sanitizeFilters($filters))
            ->summaryPerEmployee()
            ->withEmployee()
            ->latestActivityFirst()
            ->paginate($perPage)
            ->withQueryString(); // keep the filters when changing pages
    }

    public function indexData(array $filters): array
    {
        return [
            'deductions' => $this->paginate($filters),
            'departments' => Department::options(),
            'positions' => Position::options(),
            'filters' => $filters,
            // closure: only computed when the page asks for it (not on filter reloads)
            'dateBounds' => fn () => $this->dateBounds(),
        ];
    }

    /*
     * LABEL: Employee deductions
     * Purpose: Data ng employee deductions page (View sa deductions list): ang
     * employee, ang mga deduction niya, at ang summary cards. Nililinis dito ang
     * filters, nasa Deduction scopes ang mga query. Ang "deductions_count" ng
     * aggregate query ay ginagamit din na total ng paginator.
     *
     * @param array{date?: string|null} $filters
     */
    public function employeeData(int $employeeId, array $filters): array
    {
        $employee = Employee::query()
            ->withListRelations()
            ->findOrFail($employeeId);

        $filters = ['date' => $this->sanitizeDate($filters['date'] ?? null)];

        $summary = Deduction::query()
            ->forEmployeeRecords($employee->id, $filters)
            ->totalsSummary()
            ->first();

        $count = (int) $summary->deductions_count;

        return [
            'employee' => $employee,
            'deductions' => Deduction::query()
                ->forEmployeeRecords($employee->id, $filters)
                ->withPayrollPeriod()
                ->latestFirst()
                ->paginate(10, total: $count)
                ->withQueryString(),
            'stats' => [
                'deductions' => $count,
                'total_amount' => (float) $summary->total_amount,
                'last_processed' => $summary->last_processed,
            ],
            'filters' => $filters,
            // closure: only computed when the page asks for it (not on filter reloads)
            'dateBounds' => fn () => $this->dateBounds($employee),
        ];
    }

    /*
     * Year range of the date filter: current year, plus any year that has a
     * deduction, so past deductions can always be found.
     * For one employee, only their own deductions count.
     *
     * @return array{min: string, max: string}
     */
    private function dateBounds(?Employee $employee = null): array
    {
        $dates = Deduction::query()
            ->when($employee, fn ($query) => $query->forEmployee($employee->id))
            ->dateBounds()
            ->first();

        return YearBounds::covering([$dates->first_date, $dates->last_date]);
    }
}