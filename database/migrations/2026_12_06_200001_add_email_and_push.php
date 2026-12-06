<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // متى انبعت الجوب أوردر للمخبر بالإيميل ولأي عنوان
        Schema::table('job_orders', function (Blueprint $table) {
            $table->timestamp('emailed_at')->nullable()->after('fitted_at');
            $table->string('emailed_to')->nullable()->after('emailed_at');
        });

        // اشتراكات إشعارات Chrome (Web Push): لكل متصفح وافق على الإشعارات
        Schema::create('push_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->text('endpoint');
            $table->char('endpoint_hash', 64)->unique();
            $table->string('public_key');
            $table->string('auth_token');
            $table->string('content_encoding', 20)->default('aes128gcm');
            $table->string('user_agent')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('push_subscriptions');

        Schema::table('job_orders', function (Blueprint $table) {
            $table->dropColumn(['emailed_at', 'emailed_to']);
        });
    }
};
