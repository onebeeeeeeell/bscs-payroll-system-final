<?php
namespace Database\Factories;

use App\Models\ContributionRate;
use App\Enums\ContributionType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContributionRate>
 */
class ContributionRateFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'contribution_type' => $this->faker->randomElement(ContributionType::cases()),
            'rate' => $this->faker->randomFloat(2, 1, 15),
        ];
    }
}