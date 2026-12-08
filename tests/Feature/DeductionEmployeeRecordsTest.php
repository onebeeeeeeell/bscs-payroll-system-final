<?php

namespace Tests\Feature;

use App\Http\Requests\Deduction\DeductionEmployeeRecordsRequest;
use App\Models\ContributionRate;
use App\Models\Deduction;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Payroll;
use App\Models\Position;
use App\Models\User;
use App\Services\DeductionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class DeductionEmployeeRecordsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Hindi kailangan ng built assets (npm run build) para sa mga page test dito
        $this->withoutVite();

        $this->actingAs(User::factory()->create());
    }

    private function deductionFor(Employee $employee, float $amount, $processedAt = null): Deduction
    {
        $payroll = Payroll::factory()->create(['employee_id' => $employee->id]);

        return Deduction::factory()->create([
            'payroll_id' => $payroll->id,
            'contribution_rate_id' => ContributionRate::factory()->create()->id,
            'amount' => $amount,
            'created_at' => $processedAt ?? now(),
        ]);
    }

    public function test_deduction_index_shows_one_row_per_employee_with_totals(): void
    {
        $employee = Employee::factory()->create();
        $otherEmployee = Employee::factory()->create();

        $this->deductionFor($employee, 100);
        $this->deductionFor($employee, 250.50, now()->subDay());
        $this->deductionFor($otherEmployee, 70, now()->subDays(2));

        $this->get(route('deductions.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('deduction/index')
                ->has('deductions.data', 2)
                ->where('deductions.total', 2)
                ->where('deductions.data.0.employee_id', $employee->id)
                ->where('deductions.data.0.employee.id', $employee->id)
                ->where('deductions.data.0.deductions_count', 2)
                ->where('deductions.data.0.total_amount', fn ($value) => (float) $value === 350.5)
                ->where('deductions.data.1.employee_id', $otherEmployee->id)
                ->has('departments')
                ->has('positions')
                ->has('dateBounds.min')
                ->has('dateBounds.max')
            );
    }

    public function test_deduction_index_filters_by_date_processed(): void
    {
        $employee = Employee::factory()->create();
        $otherEmployee = Employee::factory()->create();

        $this->deductionFor($employee, 100, now());
        $this->deductionFor($employee, 200, now()->subDays(3));
        $this->deductionFor($otherEmployee, 300, now()->subDays(3));

        $this->get(route('deductions.index', ['date' => now()->toDateString()]))
            ->assertInertia(fn ($page) => $page
                ->has('deductions.data', 1)
                ->where('deductions.data.0.employee_id', $employee->id)
                ->where('deductions.data.0.deductions_count', 1)
            );
    }

    public function test_deduction_index_filters_by_search_department_and_position(): void
    {
        $department = Department::factory()->create();
        $position = Position::factory()->create();

        $maria = Employee::factory()->create([
            'first_name' => 'Maria',
            'department_id' => $department->id,
            'position_id' => $position->id,
        ]);
        $other = Employee::factory()->create(['first_name' => 'Pedro']);

        $this->deductionFor($maria, 100);
        $this->deductionFor($other, 100);

        $this->get(route('deductions.index', ['search' => 'Maria']))
            ->assertInertia(fn ($page) => $page
                ->has('deductions.data', 1)
                ->where('deductions.data.0.employee_id', $maria->id)
            );

        $this->get(route('deductions.index', ['department_id' => $department->id]))
            ->assertInertia(fn ($page) => $page
                ->has('deductions.data', 1)
                ->where('deductions.data.0.employee_id', $maria->id)
            );

        $this->get(route('deductions.index', ['position_id' => $position->id]))
            ->assertInertia(fn ($page) => $page
                ->has('deductions.data', 1)
                ->where('deductions.data.0.employee_id', $maria->id)
            );
    }

    public function test_employee_deductions_page_only_lists_that_employees_deductions(): void
    {
        $employee = Employee::factory()->create();
        $this->deductionFor($employee, 100);
        $this->deductionFor($employee, 250.50, now()->subDay());
        $this->deductionFor(Employee::factory()->create(), 9999);

        $this->get(route('deductions.employee-records', $employee->id))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('deduction/employee-records')
                ->where('employee.id', $employee->id)
                ->has('deductions.data', 2)
                ->where('deductions.data.0.payroll.employee_id', $employee->id)
                ->has('deductions.data.0.payroll.payroll_period')
                ->has('deductions.data.0.contribution_rate.contribution_type')
                ->where('stats.deductions', 2)
                ->where('stats.total_amount', fn ($value) => (float) $value === 350.5)
                ->has('dateBounds.min')
            );
    }

    public function test_employee_deductions_page_filters_by_date(): void
    {
        $employee = Employee::factory()->create();
        $today = $this->deductionFor($employee, 100);
        $this->deductionFor($employee, 200, now()->subDays(3));

        $this->get(route('deductions.employee-records', ['employee' => $employee->id, 'date' => now()->toDateString()]))
            ->assertInertia(fn ($page) => $page
                ->has('deductions.data', 1)
                ->where('deductions.data.0.id', $today->id)
                ->where('stats.deductions', 1)
                ->where('stats.total_amount', fn ($value) => (float) $value === 100.0)
                ->where('filters.date', now()->toDateString())
            );
    }

    public function test_employee_deductions_page_searches_by_contribution_type(): void
    {
        $employee = Employee::factory()->create();
        $sss = $this->deductionFor($employee, 100);
        $sss->contributionRate->update(['contribution_type' => 'SSS']);
        $philhealth = $this->deductionFor($employee, 200);
        $philhealth->contributionRate->update(['contribution_type' => 'PhilHealth']);

        $this->get(route('deductions.employee-records', ['employee' => $employee->id, 'search' => 'phil']))
            ->assertInertia(fn ($page) => $page
                ->has('deductions.data', 1)
                ->where('deductions.data.0.id', $philhealth->id)
                ->where('stats.deductions', 1)
                ->where('stats.total_amount', fn ($value) => (float) $value === 200.0)
                ->where('filters.search', 'phil')
            );
    }

    public function test_employee_deductions_search_only_allows_letters_and_numbers(): void
    {
        $employee = Employee::factory()->create();
        $this->deductionFor($employee, 100);

        foreach (['sss!', 'sss-1', '<b>sss</b>', '100%', str_repeat('a', 31)] as $search) {
            $this->get(route('deductions.employee-records', ['employee' => $employee->id, 'search' => $search]))
                ->assertSessionHasErrors('search');
        }

        $this->get(route('deductions.employee-records', ['employee' => $employee->id, 'search' => 'sss 1']))
            ->assertSessionHasNoErrors();
        $this->get(route('deductions.employee-records', ['employee' => $employee->id, 'search' => ['sss']]))
            ->assertSessionHasErrors('search');
    }

    // Sa HTTP, tinatanggal ng TrimStrings ang trailing newline bago mag-validate,
    // kaya ang rule mismo ang sinusubok dito.
    public function test_employee_deductions_search_rule_rejects_a_trailing_newline(): void
    {
        $rules = (new DeductionEmployeeRecordsRequest)->rules();

        $this->assertTrue(Validator::make(['search' => 'sss 1'], $rules)->passes());
        $this->assertFalse(Validator::make(['search' => "sss\n"], $rules)->passes());
    }

    public function test_employee_deductions_page_with_no_deductions_shows_zero_totals(): void
    {
        $employee = Employee::factory()->create();

        $this->get(route('deductions.employee-records', $employee->id))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('deductions.data', 0)
                ->where('stats.deductions', 0)
                ->where('stats.total_amount', fn ($value) => (float) $value === 0.0)
                ->where('stats.last_processed', null)
            );
    }

    public function test_deduction_pages_reject_bad_input_and_unknown_employees(): void
    {
        $employee = Employee::factory()->create();

        $this->get(route('deductions.employee-records', ['employee' => $employee->id, 'date' => 'next monday']))
            ->assertSessionHasErrors('date');
        $this->get(route('deductions.index', ['date' => 'next monday']))
            ->assertSessionHasErrors('date');
        $this->get(route('deductions.index', ['department_id' => 999999]))
            ->assertSessionHasErrors('department_id');
        $this->get(route('deductions.employee-records', 999999))->assertNotFound();
    }

    public function test_deductions_stay_read_only(): void
    {
        $deduction = $this->deductionFor(Employee::factory()->create(), 100);

        $this->delete("/deductions/{$deduction->id}")->assertNotFound();
        $this->post('/deductions')->assertStatus(405);
        $this->assertDatabaseCount('deductions', 1);
    }

    public function test_deduction_filters_are_sanitized_in_the_service(): void
    {
        $maria = Employee::factory()->create(['first_name' => 'Maria']);
        $this->deductionFor($maria, 100);
        $this->deductionFor(Employee::factory()->create(['first_name' => 'Pedro']), 100);

        $service = app(DeductionService::class);

        // tags are stripped from the search and a fake date is blanked
        $page = $service->paginate(['search' => '<b>Maria</b>', 'date' => '2026-13-45']);

        $this->assertSame(1, $page->total());
        $this->assertSame($maria->id, $page->items()[0]->employee_id);

        $data = $service->employeeData($maria->id, ['search' => '<b>SSS</b>', 'date' => '2026-13-45']);

        $this->assertSame(['search' => 'SSS', 'date' => ''], $data['filters']);
    }
}