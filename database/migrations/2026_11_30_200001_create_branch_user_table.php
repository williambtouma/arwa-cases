<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * الموظف (طبيب / نيرس / استقبال) ممكن يشتغل بأكتر من فرع
     */
    public function up(): void
    {
        Schema::create('branch_user', function (Blueprint $table) {
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->primary(['branch_id', 'user_id']);
        });

        // نقل الفرع الحالي لكل مستخدم للجدول الجديد
        DB::table('users')->whereNotNull('branch_id')->orderBy('id')->each(function ($user) {
            DB::table('branch_user')->insertOrIgnore([
                'branch_id' => $user->branch_id,
                'user_id' => $user->id,
            ]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('branch_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('branch_id')->nullable()->after('phone')->constrained('branches')->nullOnDelete();
        });

        Schema::dropIfExists('branch_user');
    }
};
