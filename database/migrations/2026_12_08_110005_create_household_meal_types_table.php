<?php

use App\Enums\MealType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('household_meal_types', function (Blueprint $table) {
            $table->foreignId('household_id')->constrained()->cascadeOnDelete();
            $table->string('meal_type', 16);
            $table->primary(['household_id', 'meal_type']);
        });

        // Dinner is the default for every existing Kitchen.
        $households = DB::table('households')->pluck('id');

        foreach ($households as $householdId) {
            DB::table('household_meal_types')->insertOrIgnore([
                'household_id' => $householdId,
                'meal_type' => MealType::Dinner->value,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('household_meal_types');
    }
};
