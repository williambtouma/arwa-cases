<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * المريض: الاسم ورقم الملف والموبايل فقط، بدون ربط بفرع
     */
    public function up(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            $table->dropConstrainedForeignId('branch_id');
            $table->dropColumn(['gender', 'age']);
        });
    }

    public function down(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            $table->string('gender', 10)->nullable()->after('name');
            $table->unsignedTinyInteger('age')->nullable()->after('gender');
            $table->foreignId('branch_id')->nullable()->after('phone')->constrained('branches')->nullOnDelete();
        });
    }
};
