<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('randomization_arms', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('edc_study_id');
            $table->string('name');
            $table->string('code', 50);
            $table->unsignedSmallInteger('ratio')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['edc_study_id', 'code']);
        });

        Schema::create('kits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('edc_study_id');
            $table->unsignedBigInteger('edc_site_id')->nullable();
            $table->foreignId('randomization_arm_id')->nullable()->constrained('randomization_arms')->nullOnDelete();
            $table->string('kit_number')->unique();
            $table->string('status')->default('available');
            $table->date('expires_at')->nullable();
            $table->timestamp('dispensed_at')->nullable();
            $table->timestamps();

            $table->index(['edc_study_id', 'edc_site_id', 'status']);
        });

        Schema::create('randomizations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('edc_study_id');
            $table->unsignedBigInteger('edc_site_id');
            $table->unsignedBigInteger('edc_subject_id');
            $table->foreignId('randomization_arm_id')->constrained('randomization_arms')->restrictOnDelete();
            $table->foreignId('kit_id')->nullable()->constrained('kits')->nullOnDelete();
            $table->string('randomization_number')->unique();
            $table->timestamp('randomized_at');
            $table->timestamp('dispensed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique('edc_subject_id');
            $table->index(['edc_study_id', 'edc_site_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('randomizations');
        Schema::dropIfExists('kits');
        Schema::dropIfExists('randomization_arms');
    }
};
