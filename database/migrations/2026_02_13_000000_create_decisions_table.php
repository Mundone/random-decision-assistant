<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('decisions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->text('prompt_text');
            $table->string('mode')->default('practical');
            $table->unsignedTinyInteger('option_count');
            $table->json('options_json');
            $table->string('chosen_option_id')->nullable();
            $table->string('rng_seed')->nullable();
            $table->unsignedInteger('reroll_count')->default(0);
            $table->string('status')->default('GENERATED');
            $table->string('feedback')->nullable();
            $table->timestamps();

            $table->index('created_at');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('decisions');
    }
};
