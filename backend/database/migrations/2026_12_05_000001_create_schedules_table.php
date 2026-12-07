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
        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('subtitle')->nullable();
            $table->string('schedule_group', 30)->default('school')->index();
            $table->unsignedTinyInteger('day_of_week')->nullable()->index();
            $table->string('start_time', 10);
            $table->string('end_time', 10);
            $table->string('location')->nullable();
            $table->string('instructor')->nullable();
            $table->string('category', 60)->nullable();
            $table->string('color', 30)->default('blue');
            $table->boolean('spans_all_days')->default(false)->index();
            $table->date('specific_date')->nullable()->index();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('schedules');
    }
};
