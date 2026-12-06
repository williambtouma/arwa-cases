<?php

namespace App\Support;

use App\Enums\UserType;
use App\Models\Branch;
use App\Models\DentalCase;
use App\Models\JobOrder;
use App\Models\User;
use Illuminate\Support\Collection;
use Throwable;

/**
 * مين بيوصله إشعار عند كل حدث بالكيس
 */
class CaseNotifications
{
    /** جوب أوردر جديد ← حسابات المخبر */
    public static function jobOrderCreated(JobOrder $jo): void
    {
        self::safely(function () use ($jo) {
            $jo->loadMissing(['dentalCase.patient', 'lab']);
            $case = $jo->dentalCase;

            $labUsers = User::query()->where('type', UserType::Lab)->where('lab_id', $jo->lab_id)->get();

            Notifier::send(
                $labUsers,
                ($jo->is_urgent ? 'URGENT · ' : '') . 'New job order ' . $case->case_number,
                trim(($jo->order_number ? '#' . $jo->order_number . ' · ' : '') . $case->patient?->name . ' · Teeth ' . Teeth::format($jo->teeth)
                    . ($jo->due_date ? ' · Due ' . $jo->due_date->format('d/m') : '')),
                self::url($case),
                $jo->is_urgent ? 'danger' : 'info',
                (bool) $jo->is_urgent,
            );
        });
    }

    /** المخبر حوّلها جاهزة ← استقبال فرع الكيس */
    public static function dispatched(DentalCase $case): void
    {
        self::safely(fn () => Notifier::send(
            self::receptionAt($case->branch_id),
            'Ready from lab · ' . $case->case_number,
            $case->patient?->name . ' · ' . $case->currentJobOrder?->lab?->name . ' sent the work. Confirm receipt when it arrives.',
            self::url($case),
            'success',
        ));
    }

    /** مشكلة بالطبعة ← استقبال الفرع + الطبيب */
    public static function impressionProblem(DentalCase $case, string $reason): void
    {
        self::safely(fn () => Notifier::send(
            self::receptionAt($case->branch_id)->push($case->doctor)->filter(),
            'Impression problem · ' . $case->case_number,
            $case->patient?->name . ': ' . str($reason)->limit(120) . ' A new job order with a new impression is needed.',
            self::url($case),
            'danger',
            true,
        ));
    }

    /** تحويل فرع ← استقبال الفرع المستقبِل */
    public static function transferRequested(DentalCase $case, int $toBranchId, string $reason): void
    {
        self::safely(fn () => Notifier::send(
            self::receptionAt($toBranchId),
            'Case transferred to ' . Branch::find($toBranchId)?->name . ' · ' . $case->case_number,
            $case->patient?->name . ': ' . str($reason)->limit(120) . ' Confirm receipt.',
            self::url($case),
            'warning',
        ));
    }

    /** تم التركيب أو طلب تعديل ← الطبيب */
    public static function visitOutcome(DentalCase $case, string $outcome): void
    {
        if (! $case->doctor) {
            return;
        }

        self::safely(fn () => Notifier::send(
            [$case->doctor],
            ($outcome === 'fitted' ? 'Fitted · ' : 'Revision requested · ') . $case->case_number,
            $case->patient?->name . ($outcome === 'fitted' ? ' · case closed.' : ' · a revision job order is needed.'),
            self::url($case),
            $outcome === 'fitted' ? 'success' : 'warning',
        ));
    }

    /** المسؤول الجديد عن الكيس (عند تغيير المسؤول من الأدمن) */
    public static function assigned(DentalCase $case, User $user): void
    {
        self::safely(fn () => Notifier::send(
            [$user],
            'You are now responsible · ' . $case->case_number,
            $case->patient?->name . ' · follow up until fitting.',
            self::url($case),
            'info',
        ));
    }

    // ---------- مساعدات ----------

    protected static function receptionAt(?int $branchId): Collection
    {
        return User::query()
            ->where('type', UserType::Reception)
            ->where('is_active', true)
            ->when($branchId, fn ($q) => $q->whereHas('branches', fn ($b) => $b->whereKey($branchId)))
            ->get();
    }

    protected static function url(DentalCase $case): string
    {
        return route('filament.admin.resources.cases.view', ['record' => $case]);
    }

    protected static function safely(callable $callback): void
    {
        try {
            $callback();
        } catch (Throwable $e) {
            report($e);
        }
    }
}
