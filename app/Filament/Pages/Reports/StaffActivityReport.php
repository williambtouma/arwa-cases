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

class StaffActivityReport extends Page
{
    protected string $view = 'filament.pages.reports.staff-activity-report';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Reports';

    protected static ?int $navigationSort = 20;

    protected static ?string $navigationLabel = 'Staff activity';

    protected static ?string $title = 'Staff activity';

    protected static ?string $slug = 'reports/staff';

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
            'today' => [now(), now()],
            'this_week' => [now()->startOfWeek(), now()],
            'this_month' => [now()->startOfMonth(), now()],
            'last_month' => [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()],
            default => [Carbon::parse($this->from), Carbon::parse($this->to)],
        };

        $this->from = $from->toDateString();
        $this->to = $to->toDateString();
    }

    public function getRows(): Collection
    {
        $from = rescue(fn () => Carbon::parse($this->from), now()->startOfMonth(), false);
        $to = rescue(fn () => Carbon::parse($this->to), now(), false);

        return ReportService::staffActivity($from, $to);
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
        $filename = 'staff-activity-' . $this->from . '-to-' . $this->to . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['User', 'Type', 'Total actions', 'Cases touched', 'Cases opened', 'Lab steps', 'Received from lab', 'Appointment steps', 'Fitted', 'Revisions / new job orders', 'Transfers', 'Last activity']);

            foreach ($rows as $r) {
                fputcsv($out, [
                    $r['user']->name, $r['user']->type?->getLabel(), $r['total'], $r['cases'], $r['opened'], $r['lab'],
                    $r['received'], $r['appointments'], $r['fitted'], $r['revisions'], $r['transfers'],
                    $r['last']?->format('d/m/Y H:i'),
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
