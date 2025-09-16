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
        Schema::create('predictions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ml_model_id')->constrained('ml_models')->onDelete('cascade');
            $table->string('student_identifier')->nullable(); // optional identifier
            $table->json('input_data'); // original input data
            $table->json('logistic_regression_result'); // p_fail, p_pass, risk, label
            $table->json('knn_result'); // p_fail, p_pass, risk, label
            $table->json('random_forest_result'); // p_fail, p_pass, risk, label
            $table->string('ensemble_prediction'); // final prediction: Fail or Pass
            $table->string('risk_level'); // High-risk, Watch, Low
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('predictions');
    }
};
