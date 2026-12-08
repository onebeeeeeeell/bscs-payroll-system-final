<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Pangalan sa lumang table (lowercase, letters lang) => value ng App\Enums\ContributionType
    private const KNOWN = [
        'sss' => 'SSS',
        'philhealth' => 'PhilHealth',
        'pagibig' => 'Pag-IBIG',
    ];

    /*
     * Purpose: Wala nang contribution_types table. Ang type ay nasa
     * contribution_rates.contribution_type na (enum value). Kapag may rate
     * na ang type ay hindi kilala (hindi SSS/PhilHealth/Pag-IBIG), titigil ang
     * migration para walang mawalang data.
     */
    public function up(): void
    {
        Schema::table('contribution_rates', function (Blueprint $table) {
            $table->string('contribution_type', 20)->nullable();
        });

        foreach (DB::table('contribution_types')->get(['id', 'name']) as $type) {
            $value = self::KNOWN[preg_replace('/[^a-z]/', '', mb_strtolower($type->name))] ?? null;

            if ($value !== null) {
                DB::table('contribution_rates')
                    ->where('contribution_type_id', $type->id)
                    ->update(['contribution_type' => $value]);
            }
        }

        $unknown = DB::table('contribution_types')
            ->whereIn('id', DB::table('contribution_rates')->whereNull('contribution_type')->select('contribution_type_id'))
            ->pluck('name');

        if ($unknown->isNotEmpty()) {
            throw new RuntimeException(
                'These contribution types are not SSS, PhilHealth or Pag-IBIG: '.$unknown->implode(', ').'. '
                .'Rename them or move their rates first, then run the migration again.'
            );
        }

        Schema::table('contribution_rates', function (Blueprint $table) {
            $table->dropForeign(['contribution_type_id']);
            $table->dropIndex(['contribution_type_id']);
            $table->dropColumn('contribution_type_id');
        });

        Schema::table('contribution_rates', function (Blueprint $table) {
            $table->string('contribution_type', 20)->nullable(false)->change();
            $table->index('contribution_type');
        });

        Schema::dropIfExists('contribution_types');
    }

    public function down(): void
    {
        Schema::create('contribution_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::table('contribution_rates', function (Blueprint $table) {
            $table->foreignId('contribution_type_id')->nullable()->constrained('contribution_types')->cascadeOnDelete();
            $table->index('contribution_type_id');
        });

        $now = now();

        foreach (DB::table('contribution_rates')->distinct()->pluck('contribution_type') as $name) {
            $id = DB::table('contribution_types')->insertGetId([
                'name' => $name,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('contribution_rates')->where('contribution_type', $name)->update(['contribution_type_id' => $id]);
        }

        Schema::table('contribution_rates', function (Blueprint $table) {
            $table->dropIndex(['contribution_type']);
            $table->dropColumn('contribution_type');
        });

        Schema::table('contribution_rates', function (Blueprint $table) {
            $table->foreignId('contribution_type_id')->nullable(false)->change();
        });
    }
};
