<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\User;
use App\Services\EmployeeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeNameValidationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // naka-auth na ang employees routes, kaya naka-login na ang user sa lahat ng tests dito
        $this->actingAs(User::factory()->create());
    }

    public function test_employee_names_cannot_contain_numbers_or_special_characters(): void
    {
        $position = Position::factory()->create();
        $department = Department::factory()->create();

        $response = $this->from(route('employees.create'))->post(route('employees.store'), [
            'first_name' => 'Alex1',
            'last_name' => 'Santos@',
            'position_id' => $position->id,
            'department_id' => $department->id,
            'date_hired' => today()->toDateString(),
            'daily_rate' => 500,
            'status' => 'Regular',
        ]);

        $response->assertRedirect(route('employees.create'));
        $response->assertSessionHasErrors([
            'first_name' => 'The first name may only contain letters, spaces, hyphens, apostrophes, and periods.',
            'last_name' => 'The last name may only contain letters, spaces, hyphens, apostrophes, and periods.',
        ]);
        $this->assertDatabaseCount('employees', 0);
    }

    public function test_employee_names_allow_accented_letters_and_spaces(): void
    {
        $position = Position::factory()->create();
        $department = Department::factory()->create();

        $response = $this->post(route('employees.store'), [
            'first_name' => 'José',
            'last_name' => 'De la Cruz',
            'position_id' => $position->id,
            'department_id' => $department->id,
            'date_hired' => today()->toDateString(),
            'daily_rate' => 500,
            'status' => 'Regular',
            'pin' => '123456',
        ]);

        $response->assertRedirect(route('employees.index'));
        $this->assertDatabaseHas('employees', [
            'first_name' => 'José',
            'last_name' => 'De la Cruz',
        ]);
    }

    public function test_suffix_only_allows_jr_sr_or_iii_when_creating_or_editing(): void
    {
        $position = Position::factory()->create();
        $department = Department::factory()->create();
        $employee = Employee::factory()->create([
            'position_id' => $position->id,
            'department_id' => $department->id,
            'suffix' => null,
        ]);

        foreach (['Jr.2', 'III!', 'Jr.', 'IV', 'abc'] as $suffix) {
            $createResponse = $this->from(route('employees.create'))->post(route('employees.store'), [
                'first_name' => 'Alex',
                'last_name' => 'Santos',
                'suffix' => $suffix,
                'position_id' => $position->id,
                'department_id' => $department->id,
                'date_hired' => today()->toDateString(),
                'daily_rate' => 500,
                'status' => 'Regular',
            ]);

            $createResponse->assertRedirect(route('employees.create'))
                ->assertSessionHasErrors([
                    'suffix' => 'The suffix must be Jr, Sr, or III.',
                ]);

            $this->patch(route('employees.update', $employee), ['suffix' => $suffix])
                ->assertSessionHasErrors([
                    'suffix' => 'The suffix must be Jr, Sr, or III.',
                ]);
        }

        $this->assertDatabaseCount('employees', 1);
        $this->assertDatabaseHas('employees', ['id' => $employee->id, 'suffix' => null]);
    }

    public function test_suffix_accepts_jr_sr_and_iii(): void
    {
        $position = Position::factory()->create();
        $department = Department::factory()->create();

        $response = $this->post(route('employees.store'), [
            'first_name' => 'Alex',
            'last_name' => 'Santos',
            'suffix' => 'Jr',
            'position_id' => $position->id,
            'department_id' => $department->id,
            'date_hired' => today()->toDateString(),
            'daily_rate' => 500,
            'status' => 'Regular',
            'pin' => '123456',
        ]);

        $response->assertRedirect(route('employees.index'));
        $this->assertDatabaseHas('employees', ['suffix' => 'Jr']);
    }

    public function test_identification_numbers_must_follow_their_format_when_creating_or_editing(): void
    {
        $employee = Employee::factory()->create();
        // valid na format kada field (SSS 00-0000000-0, PhilHealth 00-000000000-0, Pag-IBIG 0000-0000-0000, TIN 9-12 digits)
        $validNumbers = [
            'sss_no' => '12-3456789-0',
            'philhealth_no' => '12-345678901-2',
            'pagibig_no' => '1234-5678-9012',
            'tin_no' => '123456789',
        ];

        foreach ($validNumbers as $field => $validNumber) {
            // letters, symbols, at hyphens ay dapat reject na (sa service na ang cleanup ng text, hindi ng IDs)
            foreach (['123ABC!', '123-456'] as $invalidNumber) {
                $this->from(route('employees.create'))
                    ->post(route('employees.store'), [
                        'first_name' => 'Alex',
                        'last_name' => 'Santos',
                        'position_id' => $employee->position_id,
                        'department_id' => $employee->department_id,
                        'date_hired' => today()->toDateString(),
                        'daily_rate' => 500,
                        'status' => 'Regular',
                        $field => $invalidNumber,
                    ])
                    ->assertRedirect(route('employees.create'))
                    ->assertSessionHasErrors($field);

                $this->patch(route('employees.update', $employee), [$field => $invalidNumber])
                    ->assertSessionHasErrors($field);
            }

            $this->patch(route('employees.update', $employee), [$field => $validNumber])
                ->assertSessionHasNoErrors();
        }
    }

    public function test_sss_philhealth_and_pagibig_numbers_reject_wrong_dash_placement(): void
    {
        $employee = Employee::factory()->create();
        $invalidNumbers = [
            'sss_no' => ['1234567890', '123-456789-0', '12-3456789-01', '12-3456789-'],
            'philhealth_no' => ['123456789012', '12-34567890-12', '1-2345678901-2'],
            'pagibig_no' => ['123456789012', '123-4567-89012', '1234-5678-901', '1234-5678-9012-'],
        ];

        foreach ($invalidNumbers as $field => $numbers) {
            foreach ($numbers as $number) {
                $this->patch(route('employees.update', $employee), [$field => $number])
                    ->assertSessionHasErrors($field);
            }
        }
    }

    public function test_identification_numbers_enforce_their_maximum_lengths(): void
    {
        $employee = Employee::factory()->create();
        $maximumLengths = [
            'sss_no' => 10,
            'philhealth_no' => 12,
            'pagibig_no' => 12,
            'tin_no' => 12,
        ];

        foreach ($maximumLengths as $field => $maximumLength) {
            $this->patch(route('employees.update', $employee), [
                $field => str_repeat('1', $maximumLength + 1),
            ])->assertSessionHasErrors($field);
        }
    }

    public function test_employee_service_normalizes_names_and_only_updates_editable_fields(): void
    {
        $employee = Employee::factory()->create([
            'first_name' => 'Alex',
            'suffix' => 'Jr',
        ]);

        app(EmployeeService::class)->update($employee, [
            'first_name' => "  <strong>Alex</strong>   Marie \t",
            'suffix' => '   ',
            'archived_at' => now(),
        ]);

        $this->assertDatabaseHas('employees', [
            'id' => $employee->id,
            'first_name' => 'Alex Marie',
            'suffix' => null,
            'archived_at' => null,
        ]);
    }

    public function test_employee_service_normalizes_names_without_dropping_other_create_fields(): void
    {
        $position = Position::factory()->create();
        $department = Department::factory()->create();

        $employee = app(EmployeeService::class)->create([
            'first_name' => "  Alex   Marie \t",
            'last_name' => ' Santos ',
            'suffix' => ' Jr ',
            'position_id' => $position->id,
            'department_id' => $department->id,
            'date_hired' => today()->toDateString(),
            'daily_rate' => 500,
            'sss_no' => '1234567890',
            'status' => 'Regular',
        ]);

        $this->assertDatabaseHas('employees', [
            'id' => $employee->id,
            'first_name' => 'Alex Marie',
            'last_name' => 'Santos',
            'suffix' => 'Jr',
            'date_hired' => today()->toDateString(),
            'daily_rate' => 500,
            'sss_no' => '1234567890',
        ]);
    }

    public function test_hire_date_must_be_within_the_current_year_when_creating_or_editing(): void
    {
        $position = Position::factory()->create();
        $department = Department::factory()->create();
        $employee = Employee::factory()->create([
            'position_id' => $position->id,
            'department_id' => $department->id,
            'date_hired' => today()->toDateString(),
        ]);
        $nextYearDate = now()->addYear()->startOfYear()->toDateString();
        $employeeData = [
            'first_name' => 'Alex',
            'last_name' => 'Santos',
            'position_id' => $position->id,
            'department_id' => $department->id,
            'date_hired' => $nextYearDate,
            'daily_rate' => 500,
            'status' => 'Regular',
        ];

        $this->from(route('employees.create'))
            ->post(route('employees.store'), $employeeData)
            ->assertRedirect(route('employees.create'))
            ->assertSessionHasErrors([
                'date_hired' => 'The hire date must be within the current year.',
            ]);

        $this->patch(route('employees.update', $employee), ['date_hired' => $nextYearDate])
            ->assertSessionHasErrors([
                'date_hired' => 'The hire date must be within the current year.',
            ]);

        $this->assertDatabaseCount('employees', 1);
        $this->assertDatabaseHas('employees', [
            'id' => $employee->id,
            'date_hired' => today()->toDateString(),
        ]);
    }

    public function test_name_and_suffix_length_limits_are_enforced_on_create_and_edit(): void
    {
        $position = Position::factory()->create();
        $department = Department::factory()->create();
        $employee = Employee::factory()->create([
            'position_id' => $position->id,
            'department_id' => $department->id,
        ]);
        $overLimitValues = [
            'first_name' => str_repeat('A', 51),
            'last_name' => str_repeat('B', 51),
            'suffix' => 'IIIIII',
        ];

        foreach ($overLimitValues as $field => $value) {
            $createData = [
                'first_name' => 'Alex',
                'last_name' => 'Santos',
                'position_id' => $position->id,
                'department_id' => $department->id,
                'date_hired' => today()->toDateString(),
                'daily_rate' => 500,
                'status' => 'Regular',
                $field => $value,
            ];

            $this->from(route('employees.create'))
                ->post(route('employees.store'), $createData)
                ->assertRedirect(route('employees.create'))
                ->assertSessionHasErrors($field);

            $this->patch(route('employees.update', $employee), [$field => $value])
                ->assertSessionHasErrors($field);
        }

        $this->assertDatabaseCount('employees', 1);
    }

    public function test_daily_rate_rejects_special_characters_and_more_than_two_decimal_places(): void
    {
        $position = Position::factory()->create();
        $department = Department::factory()->create();

        foreach (['₱500', '500e2', '500..00', '500.999'] as $dailyRate) {
            $response = $this->from(route('employees.create'))->post(route('employees.store'), [
                'first_name' => 'Alex',
                'last_name' => 'Santos',
                'position_id' => $position->id,
                'department_id' => $department->id,
                'date_hired' => today()->toDateString(),
                'daily_rate' => $dailyRate,
                'status' => 'Regular',
            ]);

            $response->assertRedirect(route('employees.create'));
            $response->assertSessionHasErrors('daily_rate');
        }

        $this->assertDatabaseCount('employees', 0);
    }

    public function test_daily_rate_accepts_amounts_with_up_to_two_decimal_places(): void
    {
        $position = Position::factory()->create();
        $department = Department::factory()->create();

        $response = $this->post(route('employees.store'), [
            'first_name' => 'Alex',
            'last_name' => 'Santos',
            'position_id' => $position->id,
            'department_id' => $department->id,
            'date_hired' => today()->toDateString(),
            'daily_rate' => '500.50',
            'status' => 'Regular',
            'pin' => '123456',
        ]);

        $response->assertRedirect(route('employees.index'));
        $this->assertDatabaseHas('employees', ['daily_rate' => '500.50']);
    }

    public function test_daily_rate_must_be_between_100_and_550(): void
    {
        $employee = Employee::factory()->create();

        foreach (['99.99', '550.01'] as $dailyRate) {
            $this->patch(route('employees.update', $employee), [
                'daily_rate' => $dailyRate,
            ])->assertSessionHasErrors('daily_rate');
        }

        $this->patch(route('employees.update', $employee), [
            'daily_rate' => '100',
        ])->assertSessionHasNoErrors();

        $this->patch(route('employees.update', $employee), [
            'daily_rate' => '550',
        ])->assertSessionHasNoErrors();
    }
}