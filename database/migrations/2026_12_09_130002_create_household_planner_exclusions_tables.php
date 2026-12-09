<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Explicit planner exclusions. These are household preferences, not
        // medical allergy guarantees, and they are never relaxed silently.
        Schema::create('household_excluded_menu_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('household_id')->constrained()->cascadeOnDelete();
            $table->foreignId('menu_item_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['household_id', 'menu_item_id']);
        });

        Schema::create('household_excluded_tags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('household_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['household_id', 'tag_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('household_excluded_tags');
        Schema::dropIfExists('household_excluded_menu_items');
    }
};
