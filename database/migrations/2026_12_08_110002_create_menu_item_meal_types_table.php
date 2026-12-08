<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu_item_meal_types', function (Blueprint $table) {
            $table->foreignId('menu_item_id')->constrained()->cascadeOnDelete();
            $table->string('meal_type', 16);
            $table->primary(['menu_item_id', 'meal_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_item_meal_types');
    }
};
