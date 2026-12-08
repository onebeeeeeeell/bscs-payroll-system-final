<?php

namespace App\Services;

use App\Models\ContributionRate;
use App\Enums\ContributionType;
use App\Services\Concerns\SanitizesText;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class ContributionRateService
{
    use SanitizesText;

    // Ito lang ang fields na puwedeng pumasok galing sa labas. Hindi na pwedeng
    // ilipat ng contribution type ang existing na rate, kaya wala ito sa update.
    private const CREATE_FIELDS = ['contribution_type', 'calculation_type', 'rate'];

    private const UPDATE_FIELDS = ['calculation_type', 'rate'];

    /*
     * LABEL: Contribution rate list
     * Purpose: Nasa ContributionRate model na ang logic (search, current status).
     * Dito, tinatawag na lang ang mga scopes.
     * withQueryString(): ini-keep ang ?search= sa pagination links.
     */
    public function paginate(?string $search = null, int $perPage = 10): LengthAwarePaginator
    {
        return ContributionRate::query()
            ->withCount('deductions') // para malaman kung ginamit na sa payroll
            ->withCurrentStatus()
            ->search($this->sanitizeSearch($search))
            ->latestFirst()
            ->paginate($perPage)
            ->withQueryString();
    }

    /*
     * LABEL: Type options
     * Purpose: Fixed ang listahan (enum), kaya walang query.
     *
     * @return list<string>
     */
    public function typeOptions(): array
    {
        return ContributionType::values();
    }

    public function create(array $data): ContributionRate
    {
        $data = $this->normalizeAmounts(Arr::only($data, self::CREATE_FIELDS), ['rate']);

        return ContributionRate::create($data);
    }


    /*
     * LABEL: Update rate
     * Purpose: Pwedeng i-edit ang rate kahit nagamit na sa payroll: ang amount ng
     * bawat deduction ay naka-save na sa deductions table, kaya hindi nagbabago
     * ang lumang payroll. Ang bagong halaga ay gagamitin sa susunod na payroll
     * (kung ito ang pinakabagong rate ng type).
     */
    public function update(ContributionRate $contributionRate, array $data): ContributionRate
    {
        $data = $this->normalizeAmounts(Arr::only($data, self::UPDATE_FIELDS), ['rate']);

        $contributionRate->update($data);

        return $contributionRate;
    }


    public function delete(ContributionRate $contributionRate): void
    {
        DB::transaction(function () use ($contributionRate) {
            $this->assertDeletable($contributionRate);

            $contributionRate->delete();
        });
    }


    /*
     * LABEL: Delete guard
     * Purpose: Ang rate na may deductions na (ginamit na sa payroll) ay hindi
     * binubura: ang pagbura ay mag-cascade sa deductions ng lumang payrolls.
     * Edit lang ang pwede sa nagamit na rate.
     */
    private function assertDeletable(ContributionRate $contributionRate): void
    {
        if ($contributionRate->deductions()->lockForUpdate()->exists()) {
            throw ValidationException::withMessages([
                'rate' => 'This rate was already used in payroll, so it can\'t be deleted. You can still edit it.',
            ]);
        }
    }

}