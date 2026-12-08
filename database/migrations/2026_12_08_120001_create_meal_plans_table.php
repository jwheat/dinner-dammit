<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meal_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('household_id')->constrained()->cascadeOnDelete();
            $table->date('meal_date');
            $table->string('meal_type', 16);
            $table->string('kind', 16);
            $table->string('status', 16)->default('planned');
            $table->text('notes')->nullable();
            $table->boolean('is_locked')->default(false);
            $table->timestamp('eaten_at')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['household_id', 'meal_date', 'meal_type']);
            $table->index(['household_id', 'status', 'meal_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meal_plans');
    }
};
