<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // Column => laki ng bawat grupo ng digits (SSS 2-7-1, PhilHealth 2-9-1, Pag-IBIG 4-4-4)
    private const GROUPS = [
        'sss_no' => [2, 7, 1],
        'philhealth_no' => [2, 9, 1],
        'pagibig_no' => [4, 4, 4],
    ];

    /*
     * Purpose: Ang government numbers ay sine-save na may dashes (00-0000000-0),
     * kaya dito inaayos ang mga lumang plain digits. Ang hindi tugma sa bilang
     * ng digits ay hindi ginagalaw.
     */
    public function up(): void
    {
        foreach (self::GROUPS as $column => $groups) {
            $length = array_sum($groups);

            DB::table('employees')->whereNotNull($column)->orderBy('id')->each(function ($employee) use ($column, $groups, $length) {
                $digits = (string) $employee->{$column};

                if (preg_match('/^\d{'.$length.'}\z/', $digits) !== 1) {
                    return;
                }

                $parts = [];

                foreach ($groups as $size) {
                    $parts[] = substr($digits, 0, $size);
                    $digits = substr($digits, $size);
                }

                DB::table('employees')->where('id', $employee->id)->update([$column => implode('-', $parts)]);
            });
        }
    }

    public function down(): void
    {
        foreach (array_keys(self::GROUPS) as $column) {
            DB::table('employees')->whereNotNull($column)->update([$column => DB::raw("replace({$column}, '-', '')")]);
        }
    }
};
