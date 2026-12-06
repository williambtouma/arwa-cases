<?php

namespace App\Filament\Resources\DentalCases\Pages;

use App\Enums\CaseStatus;
use App\Filament\Resources\DentalCases\DentalCaseResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListDentalCases extends ListRecords
{
    protected static string $resource = DentalCaseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Open new case'),
        ];
    }

    public function getTabs(): array
    {
        return [
            'mine' => Tab::make('My cases')
                ->icon('heroicon-o-user-circle')
                ->visible(fn () => auth()->user()?->isReception() ?? false)
                ->modifyQueryUsing(fn (Builder $query) => $query->open()->where('assigned_to', auth()->id())),
            'late' => Tab::make('Late follow-up')
                ->icon('heroicon-o-exclamation-triangle')
                ->visible(fn () => (auth()->user()?->isReception() || auth()->user()?->isAdmin()) ?? false)
                ->modifyQueryUsing(fn (Builder $query) => $query->needsAttention()),
            'open' => Tab::make('Open')
                ->modifyQueryUsing(fn (Builder $query) => $query->open()),
            'at_lab' => Tab::make('At lab')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', [
                    CaseStatus::AwaitingLab, CaseStatus::AtLab, CaseStatus::InProgress, CaseStatus::Dispatched,
                ])),
            'follow_up' => Tab::make('Follow-up (received, not fitted)')
                ->modifyQueryUsing(fn (Builder $query) => $query->pendingFollowUp()),
            'problems' => Tab::make('Needs action')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', [
                    CaseStatus::ImpressionProblem, CaseStatus::RevisionRequested,
                ])),
            'closed' => Tab::make('Closed')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', CaseStatus::Closed)),
            'all' => Tab::make('All'),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return (auth()->user()?->isReception() ?? false) ? 'mine' : 'open';
    }
}
