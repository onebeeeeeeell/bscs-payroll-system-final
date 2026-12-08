<?php

namespace App\Http\Requests\Deduction;

use App\Http\Requests\ListFiltersRequest;

class DeductionEmployeeRecordsRequest extends ListFiltersRequest
{
    public function rules(): array
    {
        return [
            'search' => $this->alphanumericSearchRules(),
            'date' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    protected function defaults(): array
    {
        return [
            'search' => '',
            'date' => '',
        ];
    }
}