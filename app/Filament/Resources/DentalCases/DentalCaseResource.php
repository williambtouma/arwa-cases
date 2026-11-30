<?php

namespace App\Filament\Resources\DentalCases;

use App\Filament\Resources\DentalCases\Pages\CreateDentalCase;
use App\Filament\Resources\DentalCases\Pages\ListDentalCases;
use App\Filament\Resources\DentalCases\Pages\ViewDentalCase;
use App\Filament\Resources\DentalCases\Schemas\DentalCaseForm;
use App\Filament\Resources\DentalCases\Schemas\DentalCaseInfolist;
use App\Filament\Resources\DentalCases\Tables\DentalCasesTable;
use App\Models\DentalCase;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class DentalCaseResource extends Resource
{
    protected static ?string $model = DentalCase::class;

    protected static ?string $modelLabel = 'case';

    protected static ?string $pluralModelLabel = 'cases';

    protected static ?string $slug = 'cases';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Cases';

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'case_number';

    public static function getGloballySearchableAttributes(): array
    {
        return ['case_number', 'patient.name', 'patient.file_number', 'jobOrders.order_number'];
    }

    /** كل مستخدم بيشوف الكيسات اللي إله علاقة فيها */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if ($user?->isLab()) {
            // المخبر: بس الكيسات اللي عنده فيها جوب أوردر
            return $query->whereHas('jobOrders', fn (Builder $q) => $q->where('lab_id', $user->lab_id));
        }

        if ($user?->isDoctor()) {
            // الطبيب: بس كيساته
            return $query->where('doctor_id', $user->id);
        }

        return $query;
    }

    /** المخبر والطبيب ما بيفتحوا كيسات، الاستقبال والتمريض والإدارة بس */
    public static function canCreate(): bool
    {
        $user = auth()->user();

        return $user !== null && ! $user->isLab() && ! $user->isDoctor();
    }

    public static function form(Schema $schema): Schema
    {
        return DentalCaseForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return DentalCaseInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DentalCasesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDentalCases::route('/'),
            'create' => CreateDentalCase::route('/create'),
            'view' => ViewDentalCase::route('/{record}'),
        ];
    }
}
