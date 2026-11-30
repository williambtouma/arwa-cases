<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // admin | reception | nurse | doctor | lab
            $table->string('type', 20)->default('reception')->after('email');
            $table->string('phone')->nullable()->after('type');
            $table->foreignId('branch_id')->nullable()->after('phone')->constrained('branches')->nullOnDelete();
            $table->foreignId('lab_id')->nullable()->after('branch_id')->constrained('labs')->nullOnDelete();
            $table->boolean('is_active')->default(true)->after('lab_id');
        });

        // المستخدمين الموجودين حالياً (حسابك) يصيروا إدارة
        DB::table('users')->update(['type' => 'admin']);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('branch_id');
            $table->dropConstrainedForeignId('lab_id');
            $table->dropColumn(['type', 'phone', 'is_active']);
        });
    }
};
