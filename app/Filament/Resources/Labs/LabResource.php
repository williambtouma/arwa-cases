<?php

namespace App\Filament\Resources\Labs;

use App\Enums\JobOrderStatus;
use App\Enums\LabType;
use App\Filament\Resources\Labs\Pages\ManageLabs;
use App\Models\Lab;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class LabResource extends Resource
{
    protected static ?string $model = Lab::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBeaker;

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?int $navigationSort = 20;

    protected static ?string $recordTitleAttribute = 'name';

    public static function canViewAny(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                Select::make('type')
                    ->options(LabType::class)
                    ->default(LabType::External)
                    ->required(),
                TextInput::make('contact_person'),
                TextInput::make('email')->email(),
                TextInput::make('phone')->tel(),
                TextInput::make('phone_2')->label('Phone 2')->tel(),
                TextInput::make('address')->columnSpanFull(),
                Textarea::make('notes')->columnSpanFull(),
                Toggle::make('is_active')->label('Active')->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->weight('bold'),
                TextColumn::make('type')->badge(),
                TextColumn::make('phone')->searchable(),
                TextColumn::make('email')->toggleable(),
                TextColumn::make('open_job_orders_count')
                    ->label('Open job orders')
                    ->counts(['jobOrders as open_job_orders_count' => fn ($query) => $query->whereIn('status', [
                        JobOrderStatus::Sent, JobOrderStatus::Received, JobOrderStatus::InProgress,
                    ])])
                    ->badge()
                    ->color('warning'),
                TextColumn::make('users_count')
                    ->label('Accounts')
                    ->counts('users'),
                IconColumn::make('is_active')->label('Active')->boolean(),
            ])
            ->filters([
                SelectFilter::make('type')->options(LabType::class),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->visible(fn (Lab $record) => ! $record->jobOrders()->exists()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageLabs::route('/'),
        ];
    }
}
