<?php

namespace App\Filament\Pages\Reports;

use App\Models\CaseAlert;
use App\Services\ReportService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

/**
 * متابعة المسؤولين: مين من الاستقبال ملتزم بمتابعة كيساته ومين في تقصير
 */
class AssigneeReport extends Page
{
    protected string $view = 'filament.pages.reports.assignee-report';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserCircle;

    protected static string|UnitEnum|null $navigationGroup = 'Reports';

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Responsible follow-up';

    protected static ?string $title = 'Responsible follow-up';

    protected static ?string $slug = 'reports/responsible';

    protected Width|string|null $maxContentWidth = Width::Full;

    public string $from = '';

    public string $to = '';

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public function mount(): void
    {
        $this->from = now()->startOfMonth()->toDateString();
        $this->to = now()->toDateString();
    }

    public function setRange(string $range): void
    {
        [$from, $to] = match ($range) {
            'this_week' => [now()->startOfWeek(), now()],
            'this_month' => [now()->startOfMonth(), now()],
            'last_month' => [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()],
            'last_3_months' => [now()->subMonthsNoOverflow(3), now()],
            default => [Carbon::parse($this->from), Carbon::parse($this->to)],
        };

        $this->from = $from->toDateString();
        $this->to = $to->toDateString();
    }

    public function getRows(): Collection
    {
        $from = rescue(fn () => Carbon::parse($this->from), now()->startOfMonth(), false);
        $to = rescue(fn () => Carbon::parse($this->to), now(), false);

        return ReportService::assigneePerformance($from, $to);
    }

    public function alertLabel(string $type): string
    {
        return CaseAlert::TYPES[$type] ?? $type;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')
                ->label('Export CSV')
                ->icon('heroicon-o-arrow-down-tray')
                ->action(fn () => $this->exportCsv()),
        ];
    }

    protected function exportCsv(): StreamedResponse
    {
        $rows = $this->getRows();
        $filename = 'responsible-follow-up-' . $this->from . '-to-' . $this->to . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Employee', 'Branches', 'Open cases now', 'Late now', 'Fitted in period', 'Avg days received to fitted', 'Alerts in period', ...array_values(CaseAlert::TYPES)]);

            foreach ($rows as $r) {
                fputcsv($out, [
                    $r['user']->name,
                    $r['user']->branches->pluck('name')->implode(', '),
                    $r['open'], $r['late_now'], $r['fitted'], $r['avg_days'], $r['alerts'],
                    ...array_map(fn ($type) => $r['alerts_by_type'][$type] ?? 0, array_keys(CaseAlert::TYPES)),
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
