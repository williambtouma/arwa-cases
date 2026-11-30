<?php

namespace App\Filament\Resources\DentalCases\Schemas;

use App\Enums\UserType;
use App\Filament\Forms\JobOrderFields;
use App\Models\Patient;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class DentalCaseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Patient & doctor')
                    ->columns(['default' => 1, 'md' => 3])
                    ->schema([
                        Select::make('patient_id')
                            ->label('Patient')
                            ->relationship('patient', 'name')
                            ->getOptionLabelFromRecordUsing(fn (Patient $record) => $record->display_name)
                            ->searchable(['name', 'file_number', 'phone'])
                            ->helperText('Search by name, file number or phone. Not found? Click +')
                            ->createOptionForm([
                                TextInput::make('name')->label('Patient name')->required(),
                                TextInput::make('file_number')->label('File number')->required()->unique('patients', 'file_number'),
                                TextInput::make('phone')->label('Mobile')->tel()->required(),
                            ])
                            ->createOptionUsing(fn (array $data): int => Patient::create($data)->getKey())
                            ->required(),
                        Select::make('doctor_id')
                            ->label('Doctor')
                            ->relationship('doctor', 'name', fn (Builder $query) => $query
                                ->where('type', UserType::Doctor)
                                ->where('is_active', true))
                            ->preload()
                            ->searchable()
                            ->required(),
                        Select::make('branch_id')
                            ->label('Branch')
                            ->relationship('branch', 'name', fn (Builder $query) => $query->where('is_active', true))
                            ->default(fn () => auth()->user()?->defaultBranchId())
                            ->preload()
                            ->required(),
                        Textarea::make('notes')
                            ->label('Case notes')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),

                // بيانات أول جوب أوردر (بتنحفظ بجدول منفصل بصفحة الإنشاء)
                Group::make(JobOrderFields::make())
                    ->statePath('job_order'),
            ]);
    }
}
