<?php

namespace App\Filament\Resources\Patients;

use App\Enums\Gender;
use App\Filament\Resources\Patients\Pages\ManagePatients;
use App\Models\Patient;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class PatientResource extends Resource
{
    protected static ?string $model = Patient::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Patients';

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'name';

    /** المخبر ما بيشوف قائمة المرضى */
    public static function canViewAny(): bool
    {
        return ! (auth()->user()?->isLab() ?? true);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'file_number', 'phone'];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('name')
                    ->label('Patient name')
                    ->required()
                    ->maxLength(255),
                TextInput::make('file_number')
                    ->label('File number')
                    ->unique(ignoreRecord: true)
                    ->maxLength(50),
                Select::make('gender')
                    ->options(Gender::class),
                TextInput::make('age')
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(120),
                TextInput::make('phone')
                    ->tel(),
                Select::make('branch_id')
                    ->label('Branch')
                    ->relationship('branch', 'name')
                    ->preload()
                    ->default(fn () => auth()->user()?->branch_id),
                Textarea::make('notes')
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('file_number')->label('File #')->searchable()->placeholder('-'),
                TextColumn::make('name')->searchable()->weight('bold'),
                TextColumn::make('gender')->toggleable(),
                TextColumn::make('age')->toggleable(),
                TextColumn::make('phone')->searchable(),
                TextColumn::make('branch.name')->label('Branch'),
                TextColumn::make('dental_cases_count')
                    ->label('Cases')
                    ->counts('dentalCases')
                    ->badge(),
                TextColumn::make('created_at')->label('Added')->date('d/m/Y')->toggleable(),
            ])
            ->filters([
                SelectFilter::make('branch')->relationship('branch', 'name'),
                SelectFilter::make('gender')->options(Gender::class),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->visible(fn (Patient $record) => (auth()->user()?->isAdmin() ?? false) && ! $record->dentalCases()->exists()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManagePatients::route('/'),
        ];
    }
}
