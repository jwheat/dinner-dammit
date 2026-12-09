<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('household_preferences', function (Blueprint $table) {
            $table->foreignId('household_id')->primary()->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('default_duration')->default(7);
            $table->unsignedSmallInteger('repeat_days')->default(14);
            $table->boolean('prefer_quick_weekdays')->default(true);
            $table->boolean('prefer_variety')->default(true);
            $table->boolean('prefer_favorites')->default(true);
            $table->boolean('include_leftovers')->default(false);
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
        });

        // Backfill the version-protected planning aggregate for existing Kitchens
        // so preference reads never have to handle a missing row.
        $now = now();

        $households = DB::table('households')->pluck('id');

        foreach ($households as $householdId) {
            DB::table('household_preferences')->insertOrIgnore([
                'household_id' => $householdId,
                'default_duration' => 7,
                'repeat_days' => 14,
                'prefer_quick_weekdays' => true,
                'prefer_variety' => true,
                'prefer_favorites' => true,
                'include_leftovers' => false,
                'version' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('household_preferences');
    }
};
