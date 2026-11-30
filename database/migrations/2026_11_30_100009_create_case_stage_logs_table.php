<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // رحلة الكيس: كل انتقال بين المراحل مع مين نفذه ومتى
        Schema::create('case_stage_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dental_case_id')->constrained('dental_cases')->cascadeOnDelete();
            $table->foreignId('job_order_id')->nullable()->constrained('job_orders')->nullOnDelete();
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40);
            $table->string('event', 60); // مثال: job_order.created, lab.received, transfer.requested
            $table->text('note')->nullable();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['dental_case_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('case_stage_logs');
    }
};
