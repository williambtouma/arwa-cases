<?php

namespace App\Filament\Widgets;

use App\Enums\CaseStatus;
use App\Filament\Pages\CaseBoard;
use App\Filament\Resources\DentalCases\DentalCaseResource;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;

class CaseStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getColumns(): int
    {
        return 3;
    }

    protected function getStats(): array
    {
        // كل مستخدم بيشوف أرقام الكيسات اللي إله علاقة فيها
        $base = fn (): Builder => DentalCaseResource::getEloquentQuery();
        $boardUrl = CaseBoard::getUrl();

        $open = $base()->open()->count();
        $atLab = $base()->whereIn('status', [CaseStatus::AwaitingLab, CaseStatus::AtLab, CaseStatus::InProgress, CaseStatus::Dispatched])->count();
        $overdue = $base()->whereHas('currentJobOrder', fn (Builder $q) => $q->overdue())->count();
        $followUp = $base()->pendingFollowUp()->count();
        $needsAction = $base()->whereIn('status', [CaseStatus::ImpressionProblem, CaseStatus::RevisionRequested])->count();
        $fittedThisMonth = $base()->where('status', CaseStatus::Closed)->where('closed_at', '>=', now()->startOfMonth())->count();
        $stuck = $base()->stuckFor(7)->count();

        return [
            Stat::make('Open cases', $open)
                ->description($stuck ? "{$stuck} unchanged for 7+ days" : 'All moving')
                ->descriptionIcon($stuck ? 'heroicon-m-clock' : 'heroicon-m-check')
                ->color($stuck ? 'warning' : 'success')
                ->url($boardUrl),
            Stat::make('At lab', $atLab)
                ->description($overdue ? "{$overdue} overdue" : 'Nothing overdue')
                ->descriptionIcon($overdue ? 'heroicon-m-exclamation-triangle' : 'heroicon-m-check')
                ->color($overdue ? 'danger' : 'info')
                ->url($boardUrl),
            Stat::make('Follow-up (received, not fitted)', $followUp)
                ->description('Need appointment / confirmation')
                ->descriptionIcon('heroicon-m-phone')
                ->color($followUp ? 'warning' : 'gray')
                ->url($boardUrl),
            Stat::make('Needs action', $needsAction)
                ->description('Impression problems & revisions')
                ->descriptionIcon('heroicon-m-exclamation-circle')
                ->color($needsAction ? 'danger' : 'gray')
                ->url($boardUrl),
            Stat::make('Fitted this month', $fittedThisMonth)
                ->description(now()->format('F Y'))
                ->descriptionIcon('heroicon-m-check-badge')
                ->color('success'),
            Stat::make('Opened this month', $base()->where('created_at', '>=', now()->startOfMonth())->count())
                ->description(now()->format('F Y'))
                ->descriptionIcon('heroicon-m-plus-circle')
                ->color('primary'),
        ];
    }
}
