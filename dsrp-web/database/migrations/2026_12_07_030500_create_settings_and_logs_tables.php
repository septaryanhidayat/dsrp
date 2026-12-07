<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('group', 50)->default('general')->index();
            $table->string('key', 100)->unique();
            $table->longText('value')->nullable();
            $table->boolean('is_encrypted')->default(false);
            $table->string('description', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('username', 150)->nullable();
            $table->string('action', 80)->index();
            $table->text('description');
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('logged_at')->useCurrent()->index();
            $table->timestamps();
        });

        Schema::create('ai_analysis_logs', function (Blueprint $table) {
            $table->id();
            $table->string('analysis_type', 60)->index();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('halaqah_id')->nullable()->constrained('halaqahs')->nullOnDelete();
            $table->foreignId('donation_id')->nullable()->constrained('donations')->nullOnDelete();
            $table->string('model_name', 100);
            $table->string('prompt_hash', 64)->index();
            $table->json('input_summary')->nullable();
            $table->longText('response_text')->nullable();
            $table->json('response_json')->nullable();
            $table->unsignedInteger('tokens_used')->nullable();
            $table->string('status', 30)->default('success')->index();
            $table->text('error_message')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_analysis_logs');
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('settings');
    }
};
