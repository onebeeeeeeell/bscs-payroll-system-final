<?php

namespace Tests\Feature;

use App\Models\ContributionRate;
use App\Models\Deduction;
use App\Models\Employee;
use App\Models\Payroll;
use App\Models\User;
use App\Services\DeductionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeductionArchiveTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->actingAs(User::factory()->create());
    }

    private function deductionFor(Employee $employee, float $amount = 100, $processedAt = null): Deduction
    {
        $payroll = Payroll::factory()->create(['employee_id' => $employee->id]);

        return Deduction::factory()->create([
            'payroll_id' => $payroll->id,
            'contribution_rate_id' => ContributionRate::factory()->create()->id,
            'amount' => $amount,
            'created_at' => $processedAt ?? now(),
        ]);
    }

    public function test_archiving_an_employee_archives_their_deductions_only(): void
    {
        $employee = Employee::factory()->create();
        $other = Employee::factory()->create();

        $mine = $this->deductionFor($employee);
        $theirs = $this->deductionFor($other);

        $this->delete(route('employees.destroy', $employee))->assertRedirect();

        $this->assertNotNull($mine->fresh()->archived_at);
        $this->assertNull($theirs->fresh()->archived_at);
    }

    public function test_restoring_an_employee_restores_their_deductions(): void
    {
        $employee = Employee::factory()->create();
        $deduction = $this->deductionFor($employee);

        $this->delete(route('employees.destroy', $employee));
        $this->assertNotNull($deduction->fresh()->archived_at);

        $this->patch(route('employees.restore', $employee))->assertRedirect();

        $this->assertNull($deduction->fresh()->archived_at);
    }

    public function test_archived_deductions_leave_the_active_list_and_show_in_the_archived_list(): void
    {
        $employee = Employee::factory()->create();
        $this->deductionFor($employee, 100);
        $this->deductionFor($employee, 50, now()->subDay());
        $this->deductionFor(Employee::factory()->create(), 70);

        $this->delete(route('employees.destroy', $employee));

        $this->get(route('deductions.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('filters.status', 'active')
                ->has('deductions.data', 1)
                ->where('deductions.data.0.deductions_count', 1)
            );

        $this->get(route('deductions.index', ['status' => 'archived']))
            ->assertInertia(fn ($page) => $page
                ->where('filters.status', 'archived')
                ->has('deductions.data', 1)
                ->where('deductions.data.0.employee_id', $employee->id)
                ->where('deductions.data.0.deductions_count', 2)
                ->where('deductions.data.0.total_amount', fn ($value) => (float) $value === 150.0)
            );
    }

    public function test_employee_deductions_page_follows_the_status_filter(): void
    {
        $employee = Employee::factory()->create();
        $this->deductionFor($employee, 100);

        $this->delete(route('employees.destroy', $employee));

        $this->get(route('deductions.employee-records', $employee->id))
            ->assertInertia(fn ($page) => $page
                ->has('deductions.data', 0)
                ->where('stats.deductions', 0)
            );

        $this->get(route('deductions.employee-records', ['employee' => $employee->id, 'status' => 'archived']))
            ->assertInertia(fn ($page) => $page
                ->where('filters.status', 'archived')
                ->has('deductions.data', 1)
                ->where('stats.deductions', 1)
                ->where('stats.total_amount', fn ($value) => (float) $value === 100.0)
            );
    }

    public function test_the_list_actions_archive_and_restore_deductions_within_the_date_filter(): void
    {
        $employee = Employee::factory()->create();
        $today = $this->deductionFor($employee, 100, now());
        $older = $this->deductionFor($employee, 200, now()->subDays(3));

        $this->delete(route('deductions.employee-records.archive', $employee->id), ['date' => now()->toDateString()])
            ->assertRedirect()
            ->assertSessionHas('success', '1 deduction archived successfully.');

        $this->assertNotNull($today->fresh()->archived_at);
        $this->assertNull($older->fresh()->archived_at);

        $this->delete(route('deductions.employee-records.archive', $employee->id))
            ->assertSessionHas('success', '1 deduction archived successfully.');
        $this->assertNotNull($older->fresh()->archived_at);

        $this->patch(route('deductions.employee-records.restore', $employee->id))
            ->assertRedirect()
            ->assertSessionHas('success', '2 deductions restored successfully.');

        $this->assertNull($today->fresh()->archived_at);
        $this->assertNull($older->fresh()->archived_at);
    }

    public function test_archiving_deductions_does_not_touch_the_payroll_or_its_totals(): void
    {
        $employee = Employee::factory()->create();
        $deduction = $this->deductionFor($employee, 100);
        $payroll = $deduction->payroll;
        $totalDeductions = $payroll->total_deductions;

        $this->delete(route('deductions.employee-records.archive', $employee->id));

        $this->assertNull($payroll->fresh()->archived_at);
        $this->assertEquals($totalDeductions, $payroll->fresh()->total_deductions);
        $this->assertSame(1, $payroll->deductions()->count());
    }

    public function test_archive_actions_reject_bad_input_and_unknown_employees(): void
    {
        $employee = Employee::factory()->create();

        $this->delete(route('deductions.employee-records.archive', $employee->id), ['status' => 'deleted'])
            ->assertSessionHasErrors('status');
        $this->patch(route('deductions.employee-records.restore', $employee->id), ['date' => 'next monday'])
            ->assertSessionHasErrors('date');
        $this->get(route('deductions.index', ['status' => 'deleted']))
            ->assertSessionHasErrors('status');

        $this->delete(route('deductions.employee-records.archive', 999999))->assertNotFound();
        $this->patch(route('deductions.employee-records.restore', 999999))->assertNotFound();
    }

    public function test_archived_at_is_not_mass_assignable_on_deductions(): void
    {
        $deduction = new Deduction;
        $deduction->fill(['archived_at' => now()]);

        $this->assertNull($deduction->archived_at);
    }

    public function test_deduction_status_filter_is_sanitized_in_the_service(): void
    {
        $employee = Employee::factory()->create();
        $this->deductionFor($employee);

        $data = app(DeductionService::class)->employeeData($employee->id, ['status' => '<b>archived</b>', 'search' => '', 'date' => '']);

        $this->assertSame('active', $data['filters']['status']);
        $this->assertSame(1, $data['stats']['deductions']);
    }
}