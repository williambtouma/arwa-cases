<?php

namespace App\Filament\Widgets;

use App\Enums\CaseStatus;
use App\Models\CaseStageLog;
use App\Models\DentalCase;
use Filament\Widgets\ChartWidget;

/**
 * كيسات انفتحت مقابل كيسات تركّبت، آخر 8 أسابيع
 */
class CasesTrendChart extends ChartWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    protected ?string $heading = 'Opened vs fitted - last 8 weeks';

    protected ?string $maxHeight = '260px';

    public static function canView(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $labels = [];
        $opened = [];
        $fitted = [];
        $revisions = [];

        for ($i = 7; $i >= 0; $i--) {
            $start = now()->startOfWeek()->subWeeks($i);
            $end = (clone $start)->endOfWeek();

            $labels[] = $start->format('d/m');
            $opened[] = DentalCase::query()->whereBetween('created_at', [$start, $end])->count();
            $fitted[] = DentalCase::query()->where('status', CaseStatus::Closed)->whereBetween('closed_at', [$start, $end])->count();
            $revisions[] = CaseStageLog::query()
                ->whereIn('event', ['case.revision_requested', 'lab.impression_problem'])
                ->whereBetween('created_at', [$start, $end])
                ->count();
        }

        return [
            'datasets' => [
                ['label' => 'Opened', 'data' => $opened, 'backgroundColor' => '#14b8a6'],
                ['label' => 'Fitted', 'data' => $fitted, 'backgroundColor' => '#22c55e'],
                ['label' => 'Revisions & impression problems', 'data' => $revisions, 'backgroundColor' => '#ef4444'],
            ],
            'labels' => $labels,
        ];
    }
}
