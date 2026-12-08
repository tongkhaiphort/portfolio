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
        Schema::create('telegram_connections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('chat_id', 64)->nullable()->index();
            $table->string('telegram_user_id', 64)->nullable();
            $table->string('telegram_username', 100)->nullable();
            $table->string('first_name', 120)->nullable();
            $table->string('link_token', 64)->nullable()->index();
            $table->timestamp('link_token_expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('notify_new_contact')->default(true);
            $table->boolean('notify_deadlines')->default(true);
            $table->boolean('notify_daily_summary')->default(true);
            $table->timestamp('last_interaction_at')->nullable();
            $table->timestamp('last_notified_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('telegram_connections');
    }
};
