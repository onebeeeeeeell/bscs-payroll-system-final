<?php

namespace Tests\Feature;

use App\Models\ContributionRate;
use App\Models\User;
use App\Services\ContributionRateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ContributionRateInputTest extends TestCase
{
    use RefreshDatabase;

    public function test_contribution_types_page_no_longer_exists(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/contribution_types')
            ->assertNotFound();
    }

    public function test_create_page_lists_the_fixed_contribution_types(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('contribution_rates.create'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('contribution-rate/create')
                ->where('contributionTypes', ['SSS', 'PhilHealth', 'Pag-IBIG'])
            );
    }

    public function test_type_must_be_one_of_the_fixed_types(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (['', 'GSIS', 'sss', 'Pag-ibig', '1'] as $bad) {
            $this->post(route('contribution_rates.store'), ['contribution_type' => $bad, 'calculation_type' => 'fixed', 'rate' => '100'])
                ->assertSessionHasErrors('contribution_type');
        }

        foreach (['SSS', 'PhilHealth', 'Pag-IBIG'] as $type) {
            $this->post(route('contribution_rates.store'), ['contribution_type' => $type, 'calculation_type' => 'fixed', 'rate' => '100'])
                ->assertSessionHasNoErrors();
        }

        $this->assertDatabaseCount('contribution_rates', 3);
    }

    public function test_type_cannot_be_changed_when_updating_a_rate(): void
    {
        $rate = ContributionRate::factory()->create(['contribution_type' => 'SSS']);

        $this->actingAs(User::factory()->create())
            ->patch(route('contribution_rates.update', $rate), ['contribution_type' => 'PhilHealth', 'calculation_type' => 'fixed', 'rate' => '200'])
            ->assertSessionHasNoErrors();

        $this->assertSame('SSS', $rate->fresh()->contribution_type->value);
        $this->assertEquals(200, (float) $rate->fresh()->rate);
    }

    public function test_service_rejects_an_unknown_type_when_called_directly(): void
    {
        $this->expectException(ValidationException::class);

        app(ContributionRateService::class)->create([
            'contribution_type' => 'GSIS',
            'calculation_type' => ContributionRate::TYPE_FIXED,
            'rate' => '100',
        ]);
    }

    public function test_search_finds_rates_by_type(): void
    {
        ContributionRate::factory()->create(['contribution_type' => 'SSS']);
        ContributionRate::factory()->create(['contribution_type' => 'PhilHealth']);

        $this->actingAs(User::factory()->create())
            ->get(route('contribution_rates.index', ['search' => 'phil']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('contributionRates.data', 1)
                ->where('contributionRates.data.0.contribution_type', 'PhilHealth')
            );
    }

    public function test_fixed_rate_cannot_exceed_the_gross_pay_limit(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (['30000.01', '99999999.99'] as $bad) {
            $this->post(route('contribution_rates.store'), ['contribution_type' => 'SSS', 'calculation_type' => 'fixed', 'rate' => $bad])
                ->assertSessionHasErrors('rate');
        }

        $this->post(route('contribution_rates.store'), ['contribution_type' => 'SSS', 'calculation_type' => 'fixed', 'rate' => '30000.00'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('contribution_rates.index'));

        $this->assertDatabaseCount('contribution_rates', 1);
    }

    public function test_percent_rate_still_caps_at_100(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post(route('contribution_rates.store'), ['contribution_type' => 'SSS', 'calculation_type' => 'percent', 'rate' => '100.01'])
            ->assertSessionHasErrors('rate');

        $this->post(route('contribution_rates.store'), ['contribution_type' => 'SSS', 'calculation_type' => 'percent', 'rate' => '100'])
            ->assertSessionHasNoErrors();
    }
}