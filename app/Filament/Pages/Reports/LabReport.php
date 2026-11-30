<?php

namespace App\Filament\Pages\Reports;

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

class LabReport extends Page
{
    protected string $view = 'filament.pages.reports.lab-report';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBeaker;

    protected static string|UnitEnum|null $navigationGroup = 'Reports';

    protected static ?int $navigationSort = 10;

    protected static ?string $navigationLabel = 'Lab evaluation';

    protected static ?string $title = 'Lab evaluation';

    protected static ?string $slug = 'reports/labs';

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
            'this_month' => [now()->startOfMonth(), now()],
            'last_month' => [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()],
            'last_3_months' => [now()->subMonthsNoOverflow(3), now()],
            'this_year' => [now()->startOfYear(), now()],
            default => [$this->fromDate(), $this->toDate()],
        };

        $this->from = $from->toDateString();
        $this->to = $to->toDateString();
    }

    public function getRows(): Collection
    {
        return ReportService::labPerformance($this->fromDate(), $this->toDate());
    }

    protected function fromDate(): Carbon
    {
        return rescue(fn () => Carbon::parse($this->from), now()->startOfMonth(), false);
    }

    protected function toDate(): Carbon
    {
        return rescue(fn () => Carbon::parse($this->to), now(), false);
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
        $filename = 'lab-evaluation-' . $this->from . '-to-' . $this->to . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Lab', 'Type', 'Job orders sent', 'Urgent', 'Delivered', 'On time', 'On time %', 'Avg days', 'Fitted', 'Revisions', 'Revision %', 'Impression problems', 'Lab cost (AED)', 'Open now', 'Overdue now']);

            foreach ($rows as $r) {
                fputcsv($out, [
                    $r['lab']->name, $r['lab']->type?->getLabel(), $r['sent'], $r['urgent'], $r['delivered'], $r['on_time'],
                    $r['on_time_pct'], $r['avg_days'], $r['fitted'], $r['revisions'], $r['revision_pct'],
                    $r['impression_problems'], $r['cost'], $r['open_now'], $r['overdue_now'],
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
