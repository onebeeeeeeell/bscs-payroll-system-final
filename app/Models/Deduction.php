<?php

namespace App\Models;

use App\Models\Concerns\Archivable;
use App\Models\Concerns\FiltersListsByEmployeeAndDay;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

#[Fillable([
    'payroll_id',
    'contribution_rate_id',
    'amount',
])]

class Deduction extends Model
{
    use HasFactory, Archivable, FiltersListsByEmployeeAndDay;

    /*
     * LABEL: Filters scope
     * Purpose: status ('active' / 'archived'), date (eksaktong araw ng
     * created_at; kasabay ito ng date_processed ng payroll kasi sabay silang
     * ginagawa ng PayrollProcessingService), at search / department / position
     * sa employee ng payroll.
     *
     * @param array<string, mixed> $filters
     */
    public function scopeForFilters(Builder $query, array $filters): void
    {
        $query
            ->withArchiveStatus($filters['status'] ?? null)
            ->onDay('deductions.created_at', $filters['date'] ?? null)
            ->forEmployeeFilters('payroll.employee', $filters);
    }

    /*
     * LABEL: Date bounds scope
     * Purpose: Pinakauna at pinakahuling created_at (kasama ang archived), para
     * sa year range ng date filter. ISANG query lang.
     */
    public function scopeDateBounds(Builder $query): void
    {
        $query->selectRaw('MIN(deductions.created_at) AS first_date, MAX(deductions.created_at) AS last_date');
    }

    /*
     * LABEL: Join payroll scope
     * Purpose: Para sa aggregates na kailangan ang employee_id ng payroll.
     * Ginagamit lang kasama ang select ng aggregates (hindi sa listahan ng
     * mga row), kaya walang banggaan ng column names.
     */
    public function scopeJoinPayroll(Builder $query): void
    {
        $query->join('payrolls', 'payrolls.id', '=', 'deductions.payroll_id');
    }

    /*
     * LABEL: Totals summary scope
     * Purpose: Aggregates ng mga deduction na tumutugma sa filters, ISANG query
     * lang: deductions_count, total_amount, last_processed. COALESCE para 0 ang
     * lumabas, hindi null, kapag walang deduction.
     */
    public function scopeTotalsSummary(Builder $query): void
    {
        $query
            ->selectRaw('COUNT(*) AS deductions_count')
            ->selectRaw('COALESCE(SUM(deductions.amount), 0) AS total_amount')
            ->selectRaw('MAX(deductions.created_at) AS last_processed');
    }

    /*
     * LABEL: Summary per employee scope
     * Purpose: Isang row bawat employee para sa deductions list (GROUP BY
     * employee_id ng payroll). Ang lahat ng deduction ng employee ay nasa
     * employee deductions page (View). Sinusundan ang forFilters().
     */
    public function scopeSummaryPerEmployee(Builder $query): void
    {
        $query
            ->joinPayroll()
            ->totalsSummary()
            ->addSelect('payrolls.employee_id')
            ->groupBy('payrolls.employee_id');
    }

    /*
     * LABEL: Latest activity first scope
     * Purpose: Sorting ng summaryPerEmployee(): pinakabagong last_processed
     * muna. employee_id ang tie-breaker para stable ang pages.
     */
    public function scopeLatestActivityFirst(Builder $query): void
    {
        $query->orderByDesc('last_processed')->orderBy('employee_id');
    }

    /*
     * LABEL: Eager load employee
     * Purpose: Para sa per-employee list: ang employee_id ay galing sa
     * summaryPerEmployee() (walang payroll_id ang grouped row). Piling columns lang.
     */
    public function scopeWithEmployee(Builder $query): void
    {
        $query->with('employee:id,first_name,last_name,suffix');
    }

    /*
     * LABEL: Eager load payroll period and contribution
     * Purpose: Para sa employee deductions page: ang payroll period at ang
     * uri ng contribution (iwas N+1 problem). Piling columns lang.
     */
    public function scopeWithPayrollPeriod(Builder $query): void
    {
        $query->with([
            'payroll:id,employee_id,payroll_period_id',
            'payroll.payrollPeriod:id,start_date,end_date',
            'contributionRate:id,contribution_type',
        ]);
    }

    public function scopeLatestFirst(Builder $query): void
    {
        $query->latest()->latest('id');
    }

    /*
     * LABEL: Employee scope
     * Purpose: Mga deduction ng isang employee (sa pamamagitan ng payroll nito).
     * Tinatawag bilang ->forEmployee($id).
     */
    public function scopeForEmployee(Builder $query, int $employeeId): void
    {
        $query->whereHas('payroll', fn (Builder $payroll) => $payroll->where('employee_id', $employeeId));
    }

    /*
     * LABEL: Employee deductions filters scope
     * Purpose: Filter ng employee deductions page: status (active/archived),
     * search (uri ng contribution) at date. Walang department/position kasi
     * isang employee lang ang tinitingnan.
     *
     * @param array{status?: 'active'|'archived'|null, search?: string|null, date?: string|null} $filters
     */
    public function scopeForEmployeeRecords(Builder $query, int $employeeId, array $filters): void
    {
        $query
            ->forEmployee($employeeId)
            ->withArchiveStatus($filters['status'] ?? null)
            ->matchingContribution($filters['search'] ?? null)
            ->onDay('deductions.created_at', $filters['date'] ?? null);
    }

    /*
     * LABEL: Matching contribution scope
     * Purpose: Mga deduction na ang uri ng contribution (SSS, PhilHealth,
     * Pag-IBIG) ay tumutugma sa search. Ginagamit ang search scope ng
     * ContributionRate, kaya naka-escape na ang % at _. Walang search = walang filter.
     */
    public function scopeMatchingContribution(Builder $query, ?string $search): void
    {
        if (blank($search)) {
            return;
        }

        $query->whereHas('contributionRate', fn (Builder $rate) => $rate->search($search));
    }

    public function payroll(): BelongsTo
    {
        return $this->belongsTo(Payroll::class, 'payroll_id', 'id');
    }

    public function contributionRate(): BelongsTo
    {
        return $this->belongsTo(ContributionRate::class, 'contribution_rate_id', 'id');
    }

    // Para lang sa scopeSummaryPerEmployee(): ang grouped row ay may employee_id (galing sa payroll)
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id', 'id');
    }
}