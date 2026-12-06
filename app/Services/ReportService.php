<?php

namespace App\Services;

use App\Enums\JobOrderStatus;
use App\Enums\CaseStatus;
use App\Enums\UserType;
use App\Models\CaseAlert;
use App\Models\CaseStageLog;
use App\Models\DentalCase;
use App\Models\JobOrder;
use App\Models\Lab;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class ReportService
{
    /**
     * تقييم المخابر: الجوب أوردرات اللي انبعتت ضمن الفترة
     */
    public static function labPerformance(Carbon $from, Carbon $to): Collection
    {
        $jobOrders = JobOrder::query()
            ->whereBetween('sent_at', [$from->toDateString(), $to->toDateString()])
            ->get(['id', 'lab_id', 'type', 'status', 'sent_at', 'due_date', 'dispatched_at', 'is_urgent', 'cost'])
            ->groupBy('lab_id');

        $openStatuses = [JobOrderStatus::Sent, JobOrderStatus::Received, JobOrderStatus::InProgress];

        return Lab::query()->orderBy('name')->get()->map(function (Lab $lab) use ($jobOrders, $openStatuses) {
            /** @var Collection $orders */
            $orders = $jobOrders->get($lab->id, collect());

            $delivered = $orders->filter(fn (JobOrder $o) => $o->dispatched_at !== null);
            $withDue = $delivered->filter(fn (JobOrder $o) => $o->due_date !== null);
            $onTime = $withDue->filter(fn (JobOrder $o) => $o->deliveredOnTime() === true);

            $fitted = $orders->where('status', JobOrderStatus::Fitted)->count();
            $revisions = $orders->where('status', JobOrderStatus::RevisionRequested)->count();
            $problems = $orders->where('status', JobOrderStatus::ImpressionProblem)->count();

            $turnarounds = $delivered->map(fn (JobOrder $o) => $o->turnaroundDays())->filter(fn ($d) => $d !== null);

            return [
                'lab' => $lab,
                'sent' => $orders->count(),
                'urgent' => $orders->where('is_urgent', true)->count(),
                'delivered' => $delivered->count(),
                'on_time' => $onTime->count(),
                'on_time_pct' => $withDue->count() ? round($onTime->count() / $withDue->count() * 100) : null,
                'avg_days' => $turnarounds->count() ? round($turnarounds->avg(), 1) : null,
                'fitted' => $fitted,
                'revisions' => $revisions,
                // نسبة الإعادة: من الشغل اللي وصل للتركيب، كم واحد رجع للتعديل
                'revision_pct' => ($fitted + $revisions) ? round($revisions / ($fitted + $revisions) * 100) : null,
                'impression_problems' => $problems,
                'cost' => (float) $orders->sum('cost'),
                // الحالي (بغض النظر عن الفترة)
                'open_now' => JobOrder::query()->where('lab_id', $lab->id)->whereIn('status', $openStatuses)->count(),
                'overdue_now' => JobOrder::query()->where('lab_id', $lab->id)->overdue()->count(),
            ];
        })->filter(fn (array $row) => $row['sent'] > 0 || $row['open_now'] > 0 || $row['lab']->is_active)->values();
    }

    /**
     * نشاط الموظفين: كم خطوة نفّذ كل واحد ضمن الفترة
     */
    public static function staffActivity(Carbon $from, Carbon $to): Collection
    {
        $logs = CaseStageLog::query()
            ->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->whereNotNull('user_id')
            ->get(['user_id', 'event', 'dental_case_id', 'created_at'])
            ->groupBy('user_id');

        $groups = [
            'opened' => ['case.opened'],
            'lab' => ['lab.received', 'lab.update', 'lab.dispatched', 'lab.impression_problem'],
            'received' => ['clinic.received'],
            'appointments' => ['appointment.booked', 'appointment.confirmed', 'appointment.problem', 'appointment.no_show'],
            'fitted' => ['case.fitted'],
            'revisions' => ['case.revision_requested', 'job_order.created'],
            'transfers' => ['transfer.requested', 'transfer.received', 'transfer.cancelled'],
        ];

        $users = User::query()->with('lab')->whereIn('id', $logs->keys())->get()->keyBy('id');

        return $logs->map(function (Collection $userLogs, $userId) use ($groups, $users) {
            $row = [
                'user' => $users->get($userId),
                'total' => $userLogs->count(),
                'cases' => $userLogs->pluck('dental_case_id')->unique()->count(),
                'last' => $userLogs->max('created_at'),
            ];

            foreach ($groups as $key => $events) {
                $row[$key] = $userLogs->whereIn('event', $events)->count();
            }

            return $row;
        })->filter(fn (array $row) => $row['user'] !== null)->sortByDesc('total')->values();
    }
    /**
     * متابعة المسؤولين: أداء كل موظف استقبال بالكيسات اللي هو مسؤول عنها
     */
    public static function assigneePerformance(Carbon $from, Carbon $to): Collection
    {
        $start = $from->copy()->startOfDay();
        $end = $to->copy()->endOfDay();

        return User::query()
            ->where('type', UserType::Reception)
            ->with('branches')
            ->orderBy('name')
            ->get()
            ->map(function (User $user) use ($start, $end) {
                $open = DentalCase::query()->open()->where('assigned_to', $user->id);
                $late = DentalCase::query()->open()->where('assigned_to', $user->id)->needsAttention();

                $fitted = DentalCase::query()
                    ->where('assigned_to', $user->id)
                    ->where('status', CaseStatus::Closed)
                    ->whereBetween('closed_at', [$start, $end])
                    ->get(['assigned_at', 'closed_at']);

                $days = $fitted
                    ->filter(fn (DentalCase $c) => $c->assigned_at && $c->closed_at)
                    ->map(fn (DentalCase $c) => $c->assigned_at->diffInHours($c->closed_at) / 24);

                $alerts = CaseAlert::query()
                    ->where('assignee_id', $user->id)
                    ->whereBetween('created_at', [$start, $end])
                    ->get(['type']);

                return [
                    'user' => $user,
                    'open' => $open->count(),
                    'late_now' => $late->count(),
                    'fitted' => $fitted->count(),
                    'avg_days' => $days->count() ? round($days->avg(), 1) : null,
                    'alerts' => $alerts->count(),
                    'alerts_by_type' => $alerts->countBy('type')->all(),
                ];
            })
            ->filter(fn (array $row) => $row['user']->is_active || $row['open'] > 0 || $row['fitted'] > 0)
            ->values();
    }
}
