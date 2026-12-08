<?php

namespace Tests\Feature;

use App\Models\ContributionRate;
use App\Models\Deduction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContributionRateEditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->actingAs(User::factory()->create());
    }

    private function usedRate(): ContributionRate
    {
        $rate = ContributionRate::factory()->create([
            'contribution_type' => 'SSS',
            'calculation_type' => 'fixed',
            'rate' => 100,
        ]);

        Deduction::factory()->create(['contribution_rate_id' => $rate->id, 'amount' => 100]);

        return $rate;
    }

    public function test_a_rate_already_used_in_payroll_can_be_edited(): void
    {
        $rate = $this->usedRate();

        $this->patch(route('contribution_rates.update', $rate), ['calculation_type' => 'percent', 'rate' => '4.5'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('contribution_rates.index'));

        $rate = $rate->fresh();

        $this->assertSame('percent', $rate->calculation_type);
        $this->assertEquals(4.5, (float) $rate->rate);
        $this->assertSame('SSS', $rate->contribution_type->value);
    }

    public function test_editing_a_used_rate_does_not_change_past_deductions(): void
    {
        $rate = $this->usedRate();

        $this->patch(route('contribution_rates.update', $rate), ['calculation_type' => 'fixed', 'rate' => '250']);

        $this->assertEquals(250, (float) $rate->fresh()->rate);
        $this->assertEquals(100, (float) $rate->deductions()->first()->amount);
    }

    public function test_edit_page_opens_for_a_used_rate(): void
    {
        $rate = $this->usedRate();

        $this->get(route('contribution_rates.edit', $rate))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('contribution-rate/edit')
                ->where('contributionRate.id', $rate->id)
                ->missing('locked')
            );

        $this->get(route('contribution_rates.edit', 999999))->assertNotFound();
    }

    public function test_updating_still_validates_the_amount(): void
    {
        $rate = $this->usedRate();

        $this->patch(route('contribution_rates.update', $rate), ['calculation_type' => 'fixed', 'rate' => '30000.01'])
            ->assertSessionHasErrors('rate');
        $this->patch(route('contribution_rates.update', $rate), ['calculation_type' => 'percent', 'rate' => '100.01'])
            ->assertSessionHasErrors('rate');

        $this->assertEquals(100, (float) $rate->fresh()->rate);
    }

    public function test_a_used_rate_still_cannot_be_deleted_but_an_unused_one_can(): void
    {
        $used = $this->usedRate();
        $unused = ContributionRate::factory()->create();

        $this->delete(route('contribution_rates.destroy', $used))->assertSessionHasErrors('rate');
        $this->assertDatabaseHas('contribution_rates', ['id' => $used->id]);
        $this->assertSame(1, $used->deductions()->count());

        $this->delete(route('contribution_rates.destroy', $unused))->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('contribution_rates', ['id' => $unused->id]);
    }
}