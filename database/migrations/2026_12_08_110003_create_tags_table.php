<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('household_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->string('normalized_name', 60);
            $table->timestamps();

            $table->unique(['household_id', 'normalized_name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tags');
    }
};
