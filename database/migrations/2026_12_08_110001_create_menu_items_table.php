<?php

use App\Enums\MenuItemCategory;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('household_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 160);
            $table->text('description')->nullable();
            $table->string('category', 32)->default(MenuItemCategory::Main->value);
            $table->unsignedSmallInteger('estimated_minutes')->nullable();
            $table->boolean('is_favorite')->default(false);
            $table->timestamp('archived_at')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();

            $table->index(['household_id', 'archived_at']);
            $table->index(['household_id', 'category']);

            // Supports composite foreign keys from household-owned child tables
            // (for example meal_plan_items) so cross-household rows stay impossible.
            $table->unique(['household_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_items');
    }
};
