<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dental_case_id')->constrained('dental_cases')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('job_orders')->nullOnDelete(); // الجوب أوردر السابق (تعديل / طبعة جديدة)
            $table->string('type', 20)->default('new'); // new | revision | new_impression
            $table->foreignId('lab_id')->constrained('labs')->restrictOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('doctor_id')->nullable()->constrained('users')->nullOnDelete();

            // بيانات الورقة
            $table->string('order_number')->nullable(); // Order No من دفتر المخبر
            $table->date('sent_at'); // Date in
            $table->date('due_date')->nullable(); // Finished
            $table->json('teeth')->nullable(); // أرقام الأسنان FDI
            $table->text('work_description')->nullable();
            $table->string('shade', 50)->nullable();
            $table->boolean('is_urgent')->default(false);
            $table->boolean('call_before_start')->default(false);
            $table->boolean('try_in')->default(false);
            $table->string('try_in_details')->nullable(); // Frame work at
            $table->boolean('patient_photo_sent')->default(false);
            $table->json('attachments')->nullable(); // صورة الجوب أوردر + صور أخرى
            $table->decimal('cost', 10, 2)->nullable(); // تكلفة المخبر (اختياري)

            // الحالة والتتبع
            $table->string('status', 40)->default('sent');
            $table->text('problem_reason')->nullable(); // سبب مشكلة الطبعة
            $table->timestamp('received_by_lab_at')->nullable();
            $table->timestamp('dispatched_at')->nullable();
            $table->timestamp('received_at_clinic_at')->nullable();
            $table->foreignId('received_at_clinic_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('fitted_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['lab_id', 'order_number']);
            $table->index(['lab_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_orders');
    }
};
