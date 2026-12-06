<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

/**
 * نسخ احتياطي لقاعدة البيانات بـ PHP (بدون mysqldump، لأنه مش متاح على الاستضافة المشتركة).
 * الملفات بتنحفظ بـ storage/app/backups (مش ظاهرة على الإنترنت).
 */
class DatabaseBackup
{
    public const KEEP = 14;

    public static function directory(): string
    {
        $dir = storage_path('app/backups');

        if (! is_dir($dir)) {
            File::makeDirectory($dir, 0775, true);
        }

        return $dir;
    }

    /**
     * بيعمل نسخة احتياطية وبيرجع اسم الملف
     */
    public static function create(string $label = 'manual'): string
    {
        @set_time_limit(300);

        $label = preg_replace('/[^a-z0-9-]/i', '', $label) ?: 'manual';
        $filename = 'arwa-cases-' . now()->format('Y-m-d_His') . '-' . $label . '.sql.gz';
        $path = self::directory() . DIRECTORY_SEPARATOR . $filename;

        $gz = gzopen($path, 'w6');

        if ($gz === false) {
            throw new RuntimeException('Could not create the backup file.');
        }

        $pdo = DB::connection()->getPdo();
        $database = DB::connection()->getDatabaseName();

        gzwrite($gz, "-- Arwa Cases database backup\n-- Database: {$database}\n-- Created: " . now()->toDateTimeString() . "\n\n");
        gzwrite($gz, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n\n");

        $tables = collect(DB::select('SHOW FULL TABLES'))
            ->filter(fn ($row) => (array_values((array) $row)[1] ?? 'BASE TABLE') === 'BASE TABLE')
            ->map(fn ($row) => array_values((array) $row)[0]);

        foreach ($tables as $table) {
            $create = (array) DB::selectOne("SHOW CREATE TABLE `{$table}`");
            $createSql = $create['Create Table'] ?? array_values($create)[1];

            gzwrite($gz, "-- Table: {$table}\nDROP TABLE IF EXISTS `{$table}`;\n{$createSql};\n\n");

            $batch = [];
            $columns = null;

            foreach (DB::table($table)->cursor() as $row) {
                $row = (array) $row;
                $columns ??= '`' . implode('`, `', array_keys($row)) . '`';

                $batch[] = '(' . implode(', ', array_map(
                    fn ($value) => $value === null ? 'NULL' : $pdo->quote((string) $value),
                    $row
                )) . ')';

                if (count($batch) >= 200) {
                    gzwrite($gz, "INSERT INTO `{$table}` ({$columns}) VALUES\n" . implode(",\n", $batch) . ";\n");
                    $batch = [];
                }
            }

            if ($batch) {
                gzwrite($gz, "INSERT INTO `{$table}` ({$columns}) VALUES\n" . implode(",\n", $batch) . ";\n");
            }

            gzwrite($gz, "\n");
        }

        gzwrite($gz, "SET FOREIGN_KEY_CHECKS=1;\n");
        gzclose($gz);

        self::prune();

        return $filename;
    }

    /** النسخ الموجودة، الأحدث أول */
    public static function all(): Collection
    {
        return collect(File::files(self::directory()))
            ->filter(fn ($file) => str_ends_with($file->getFilename(), '.sql.gz'))
            ->map(fn ($file) => [
                'name' => $file->getFilename(),
                'size' => $file->getSize(),
                'date' => \Illuminate\Support\Carbon::createFromTimestamp($file->getMTime()),
            ])
            ->sortByDesc('date')
            ->values();
    }

    /** المسار الكامل لملف نسخة (مع حماية من أسماء ملفات غريبة) */
    public static function path(string $name): ?string
    {
        $name = basename($name);

        if (! preg_match('/^arwa-cases-[\w-]+\.sql\.gz$/', $name)) {
            return null;
        }

        $path = self::directory() . DIRECTORY_SEPARATOR . $name;

        return is_file($path) ? $path : null;
    }

    public static function delete(string $name): bool
    {
        $path = self::path($name);

        return $path ? File::delete($path) : false;
    }

    /** بيحتفظ بآخر 14 نسخة */
    public static function prune(): void
    {
        self::all()->slice(self::KEEP)->each(fn ($backup) => self::delete($backup['name']));
    }
}
