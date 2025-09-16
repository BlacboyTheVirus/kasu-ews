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
        Schema::create('ml_models', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->foreignId('dataset_id')->constrained('datasets')->onDelete('cascade');
            $table->decimal('holdout_value', 3, 2)->default(0.2); // e.g., 0.2 for 80/20 split
            $table->string('fail_label'); // threshold value for failure classification
            $table->decimal('training_accuracy', 5, 4)->nullable(); // e.g., 0.8542
            $table->boolean('is_active')->default(false);
            $table->json('risk_bands'); // configurable thresholds
            $table->json('feature_schema'); // field names and order
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ml_models');
    }
};
