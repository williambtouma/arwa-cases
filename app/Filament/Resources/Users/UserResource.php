<?php

namespace App\Filament\Resources\Users;

use App\Enums\UserType;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\User;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?int $navigationSort = 30;

    protected static ?string $recordTitleAttribute = 'name';

    public static function canViewAny(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    /** قيمة نوع المستخدم من الفورم (ممكن تكون enum أو نص) */
    protected static function typeOf(Get $get): ?string
    {
        $type = $get('type');

        return $type instanceof UserType ? $type->value : $type;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                TextInput::make('email')
                    ->label('Email (login)')
                    ->email()
                    ->required()
                    ->unique(ignoreRecord: true),
                Select::make('type')
                    ->label('Account type')
                    ->options(UserType::class)
                    ->default(UserType::Reception)
                    ->required()
                    ->live(),
                TextInput::make('phone')->tel(),
                Select::make('branches')
                    ->label('Branches')
                    ->relationship('branches', 'name')
                    ->multiple()
                    ->preload()
                    ->helperText('Select every branch this person works at')
                    ->required(fn (Get $get) => in_array(static::typeOf($get), ['reception', 'nurse', 'doctor'], true))
                    ->hidden(fn (Get $get) => static::typeOf($get) === 'lab'),
                Select::make('lab_id')
                    ->label('Lab')
                    ->relationship('lab', 'name')
                    ->preload()
                    ->helperText('This account will only see this lab\'s job orders')
                    ->required(fn (Get $get) => static::typeOf($get) === 'lab')
                    ->visible(fn (Get $get) => static::typeOf($get) === 'lab'),
                TextInput::make('password')
                    ->password()
                    ->revealable()
                    ->minLength(8)
                    ->required(fn (string $operation) => $operation === 'create')
                    ->dehydrated(fn ($state) => filled($state))
                    ->helperText(fn (string $operation) => $operation === 'edit' ? 'Leave empty to keep the current password' : null),
                Toggle::make('is_active')
                    ->label('Active (can log in)')
                    ->default(true)
                    ->inline(false),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->weight('bold'),
                TextColumn::make('email')->searchable(),
                TextColumn::make('type')->label('Type')->badge(),
                TextColumn::make('branches.name')->label('Branches')->badge()->placeholder('-'),
                TextColumn::make('lab.name')->label('Lab')->placeholder('-'),
                TextColumn::make('phone')->toggleable(),
                IconColumn::make('is_active')->label('Active')->boolean(),
            ])
            ->filters([
                SelectFilter::make('type')->options(UserType::class),
                SelectFilter::make('branches')->label('Branch')->relationship('branches', 'name'),
                TernaryFilter::make('is_active')->label('Active'),
            ])
            ->recordActions([
                // ما في حذف للمستخدمين: منوقف الحساب بدل الحذف لنحافظ على سجل مين عمل شو
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageUsers::route('/'),
        ];
    }
}
