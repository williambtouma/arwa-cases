<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// تنبيهات المتابعة: كل ساعة
Schedule::command('cases:check-alerts')->hourly()->withoutOverlapping();

// نسخة احتياطية تلقائية كل ليلة الساعة 3 (بيحتفظ بآخر 14)
Schedule::call(fn () => \App\Services\DatabaseBackup::create('daily'))
    ->dailyAt('03:00')
    ->name('daily-database-backup')
    ->withoutOverlapping();
