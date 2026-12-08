<?php

namespace App\Http\Requests\Employee;

use App\Models\Employee;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // Format ng government numbers, may dashes gaya sa mismong ID. \z (hindi $) para
    // hindi makalusot ang newline sa dulo. Ito mismo ang sine-save, kaya tugma ang unique check.
    private const SSS_PATTERN = '/^\d{2}-\d{7}-\d\z/';            // 00-0000000-0

    private const PHILHEALTH_PATTERN = '/^\d{2}-\d{9}-\d\z/';     // 00-000000000-0

    private const PAGIBIG_PATTERN = '/^\d{4}-\d{4}-\d{4}\z/';     // 0000-0000-0000

    // Walang prepareForValidation dito: sanitization (squish, strip tags, null kung blank)
    // nasa EmployeeService na. Validation lang ang trabaho ng request.

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $required = $this->isMethod('PATCH') ? 'sometimes' : 'required';
        $employee = $this->route('employee');
        $dateHiredRules = [$required, 'date'];

        if ($this->isMethod('POST')) {
            $dateHiredRules[] = 'after_or_equal:today';
        }

        $dateHiredRules[] = 'before_or_equal:'.now()->endOfYear()->toDateString();

        return [
            'first_name' => $this->nameRules([$required], 50),
            'last_name' => $this->nameRules([$required], 50),
            'suffix' => ['nullable', 'string', Rule::in(Employee::SUFFIXES)],
            'position_id' => [$required, 'integer', 'exists:positions,id'],
            'department_id' => [$required, 'integer', 'exists:departments,id'],
            'date_hired' => $dateHiredRules,
            'daily_rate' => [$required, 'numeric', 'regex:/^\d+(?:\.\d{1,2})?$/', 'min:100', 'max:550'],
            'sss_no' => ['nullable', 'regex:'.self::SSS_PATTERN, Rule::unique('employees', 'sss_no')->ignore($employee)],
            'philhealth_no' => ['nullable', 'regex:'.self::PHILHEALTH_PATTERN, Rule::unique('employees', 'philhealth_no')->ignore($employee)],
            'pagibig_no' => ['nullable', 'regex:'.self::PAGIBIG_PATTERN, Rule::unique('employees', 'pagibig_no')->ignore($employee)],
            'tin_no' => ['nullable', 'digits_between:9,12', Rule::unique('employees', 'tin_no')->ignore($employee)],
            'pin' => [$this->isMethod('POST') ? 'required' : 'sometimes', 'nullable', 'digits:6'],
            'status' => [$required, Rule::exists('employment_statuses', 'name')],
        ];
    }

    /*
     * LABEL: Name rules
     * Purpose: Letters, spaces, hyphens, apostrophes at periods lang, AT dapat
     * may kahit isang letter (hindi pwede ang "---", "..." o "'" lang).
     * \z ang gamit (hindi $) para hindi makalusot ang newline sa dulo.
     *
     * @param list<string> $lead
     * @return array<int, mixed>
     */
    private function nameRules(array $lead, int $max): array
    {
        return [
            'bail',
            ...$lead,
            'string',
            'max:'.$max,
            'regex:/^[\p{L}\p{M}.\'-]+(?:\s+[\p{L}\p{M}.\'-]+)*\z/u',
            function (string $attribute, mixed $value, \Closure $fail): void {
                if (! is_string($value) || ! preg_match('/\p{L}/u', $value)) {
                    $fail('The :attribute must contain at least one letter.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'daily_rate.min' => 'The daily rate must be at least 100.',
            'daily_rate.max' => 'The daily rate cannot exceed 550.',
            'daily_rate.regex' => 'The daily rate must contain only numbers and an optional decimal point with up to two decimal places.',
            'date_hired.after_or_equal' => 'The hire date must be today or a future date.',
            'date_hired.before_or_equal' => 'The hire date must be within the current year.',
            'first_name.regex' => 'The first name may only contain letters, spaces, hyphens, apostrophes, and periods.',
            'last_name.regex' => 'The last name may only contain letters, spaces, hyphens, apostrophes, and periods.',
            'suffix.in' => 'The suffix must be Jr, Sr, or III.',
            'sss_no.regex' => 'The SSS number must follow the format 00-0000000-0.',
            'philhealth_no.regex' => 'The PhilHealth number must follow the format 00-000000000-0.',
            'pagibig_no.regex' => 'The Pag-IBIG number must follow the format 0000-0000-0000.',
            'tin_no.digits_between' => 'The TIN must be 9 to 12 digits.',
        ];
    }
}