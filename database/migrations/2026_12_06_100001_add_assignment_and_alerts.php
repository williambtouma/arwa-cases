<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // المسؤول عن الكيس: موظف الاستقبال اللي استلمه من المخبر
        Schema::table('dental_cases', function (Blueprint $table) {
            $table->foreignId('assigned_to')->nullable()->after('doctor_id')->constrained('users')->nullOnDelete();
            $table->timestamp('assigned_at')->nullable()->after('assigned_to');
            $table->index(['assigned_to', 'status']);
        });

        // سجل التنبيهات المرسلة (لحتى ما ينبعت نفس التنبيه مرتين)
        Schema::create('case_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dental_case_id')->constrained('dental_cases')->cascadeOnDelete();
            $table->string('type', 40); // no_appointment | no_rebook | unconfirmed | no_visit_result
            $table->string('reference', 60); // بيميّز كل حالة (موعد معيّن، أو وقت دخول المرحلة)
            $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['dental_case_id', 'type', 'reference']);
            $table->index(['assignee_id', 'created_at']);
        });

        // جدول إشعارات Laravel (جرس الإشعارات)
        if (! Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('type');
                $table->morphs('notifiable');
                $table->text('data');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('case_alerts');

        Schema::table('dental_cases', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assigned_to');
            $table->dropColumn('assigned_at');
        });
    }
};
