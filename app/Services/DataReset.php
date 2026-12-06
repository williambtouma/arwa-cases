<?php

namespace App\Services;

use App\Enums\UserType;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * تصفير البيانات: بيحذف الكيسات والحسابات ما عدا الأدمن.
 * الفروع والمخابر والإعدادات بيضلّوا.
 */
class DataReset
{
    /** جداول الكيسات وكل شي مربوط فيها */
    public const CASE_TABLES = [
        'case_alerts',
        'case_stage_logs',
        'appointments',
        'branch_transfers',
        'job_orders',
        'dental_cases',
        'notifications',
        'activity_log',
    ];

    public static function run(bool $deletePatients = true, bool $deleteUsers = true): array
    {
        @set_time_limit(300);

        $tables = self::CASE_TABLES;

        if ($deletePatients) {
            $tables[] = 'patients';
        }

        $counts = [];

        Schema::disableForeignKeyConstraints();

        foreach ($tables as $table) {
            if (Schema::hasTable($table)) {
                $counts[$table] = DB::table($table)->count();
                DB::table($table)->truncate();
            }
        }

        Schema::enableForeignKeyConstraints();

        $deletedUsers = 0;

        if ($deleteUsers) {
            User::query()->where('type', '!=', UserType::Admin)->get()->each(function (User $user) use (&$deletedUsers) {
                $user->delete();
                $deletedUsers++;
            });
        }

        // صور الجوب أوردرات المرفوعة
        Storage::disk('public')->deleteDirectory('job-orders');

        Log::warning('Data reset', [
            'by' => auth()->user()?->email,
            'counts' => $counts,
            'deleted_users' => $deletedUsers,
        ]);

        return [
            'cases' => $counts['dental_cases'] ?? 0,
            'job_orders' => $counts['job_orders'] ?? 0,
            'patients' => $counts['patients'] ?? 0,
            'users' => $deletedUsers,
        ];
    }
}
