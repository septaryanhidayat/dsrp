<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('donations', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 100)->unique();
            $table->string('source_channel', 30)->default('relawan')->index();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('relawan_name_snapshot', 150)->nullable();
            $table->foreignId('campaign_id')->nullable()->constrained('campaigns')->nullOnDelete();
            $table->date('donation_date')->index();
            $table->timestamp('input_at')->nullable();
            $table->string('sumber_donasi', 50)->nullable()->index();
            $table->foreignId('payment_channel_id')->nullable()->constrained('payment_channels')->nullOnDelete();
            $table->string('payment_channel_name', 50)->index();
            $table->unsignedBigInteger('total_amount');
            $table->string('donor_name', 180);
            $table->string('donor_phone', 50)->nullable();
            $table->string('donor_email', 150)->nullable();
            $table->text('notes')->nullable();
            $table->string('proof_image_path', 255)->nullable();
            $table->string('verification_status', 30)->default('verified')->index();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->string('tripay_reference', 100)->nullable()->index();
            $table->json('tripay_payload')->nullable();
            $table->json('ai_ocr_result')->nullable();
            $table->unsignedBigInteger('wp_donation_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('donation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('donation_id')->constrained('donations')->cascadeOnDelete();
            $table->foreignId('donation_package_id')->nullable()->constrained('donation_packages')->nullOnDelete();
            $table->string('item_name', 150)->index();
            $table->unsignedBigInteger('unit_price');
            $table->unsignedInteger('qty')->default(1);
            $table->unsignedBigInteger('subtotal');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('donation_items');
        Schema::dropIfExists('donations');
    }
};
