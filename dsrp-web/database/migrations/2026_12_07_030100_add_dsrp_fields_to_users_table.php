<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 30)->default('relawan')->after('email')->index();
            $table->string('phone', 30)->nullable()->after('role');
            $table->string('profile_photo_path', 255)->nullable()->after('phone');
            $table->unsignedBigInteger('personal_target')->default(2500000)->after('profile_photo_path');
            $table->foreignId('halaqah_id')->nullable()->after('personal_target')->constrained('halaqahs')->nullOnDelete();
            $table->boolean('is_active')->default(true)->after('halaqah_id');
            $table->unsignedBigInteger('wp_user_id')->nullable()->unique()->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('halaqah_id');
            $table->dropColumn([
                'role',
                'phone',
                'profile_photo_path',
                'personal_target',
                'is_active',
                'wp_user_id',
            ]);
        });
    }
};
