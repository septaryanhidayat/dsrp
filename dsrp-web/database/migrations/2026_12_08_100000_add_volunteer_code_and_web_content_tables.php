<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'volunteer_code')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('volunteer_code', 50)->nullable()->after('wp_user_id')->index();
            });
        }

        if (! Schema::hasTable('hero_banners')) {
            Schema::create('hero_banners', function (Blueprint $table) {
                $table->id();
                $table->string('title', 180);
                $table->string('image_path', 255);
                $table->string('link_url', 255)->nullable();
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('volunteer_cards')) {
            Schema::create('volunteer_cards', function (Blueprint $table) {
                $table->id();
                $table->string('name', 180);
                $table->string('slug', 180)->nullable()->index();
                $table->string('volunteer_code', 50)->nullable()->index();
                $table->string('role_label', 120)->default('Relawan Robbani Peduli');
                $table->string('card_image_path', 255)->nullable();
                $table->string('avatar_image_path', 255)->nullable();
                $table->unsignedBigInteger('wp_user_id')->nullable()->index();
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('volunteer_cards');
        Schema::dropIfExists('hero_banners');

        if (Schema::hasColumn('users', 'volunteer_code')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('volunteer_code');
            });
        }
    }
};
