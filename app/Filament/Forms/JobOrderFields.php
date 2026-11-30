<?php

namespace App\Filament\Forms;

use App\Enums\LabType;
use App\Models\Lab;
use App\Support\Teeth;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;

/**
 * حقول الجوب أوردر (نفس الورقة). منستعملها بفتح الكيس وبالتعديلات والطبعات الجديدة.
 */
class JobOrderFields
{
    public static function make(?int $defaultLabId = null): array
    {
        return [
            Section::make('Lab & order')
                ->columns(['default' => 1, 'md' => 2, 'lg' => 4])
                ->schema([
                    Select::make('lab_id')
                        ->label('Lab')
                        ->options(fn () => Lab::query()->active()->orderBy('type')->orderBy('name')->get()
                            ->mapWithKeys(fn (Lab $lab) => [
                                $lab->id => $lab->name . ($lab->type === LabType::Internal ? ' (in-house)' : ''),
                            ]))
                        ->default($defaultLabId)
                        ->searchable()
                        ->required(),
                    TextInput::make('order_number')
                        ->label('Order No.')
                        ->helperText('Number printed on the lab\'s job order sheet'),
                    DatePicker::make('sent_at')
                        ->label('Date in')
                        ->native(false)
                        ->displayFormat('d/m/Y')
                        ->default(today())
                        ->required(),
                    DatePicker::make('due_date')
                        ->label('Finished (due date)')
                        ->native(false)
                        ->displayFormat('d/m/Y')
                        ->afterOrEqual('sent_at')
                        ->required(),
                ]),

            Section::make('Teeth')
                ->description('Tap the teeth included in this job order (FDI numbering, same as the sheet)')
                ->schema([
                    ToggleButtons::make('teeth')
                        ->hiddenLabel()
                        ->multiple()
                        ->options(Teeth::options())
                        ->columns(['default' => 8, 'lg' => 16])
                        ->gridDirection('row')
                        ->required(),
                ]),

            Section::make('Work details')
                ->columns(['default' => 1, 'md' => 2])
                ->schema([
                    Textarea::make('work_description')
                        ->label('Work description')
                        ->placeholder('e.g. REDO #11, #13')
                        ->rows(3)
                        ->required()
                        ->columnSpanFull(),
                    TextInput::make('shade')
                        ->placeholder('e.g. EW, A2'),
                    Toggle::make('is_urgent')
                        ->label('Urgent')
                        ->inline(false),
                    Grid::make(['default' => 1, 'md' => 3])
                        ->columnSpanFull()
                        ->schema([
                            Toggle::make('call_before_start')->label('Call me before you start'),
                            Toggle::make('try_in')->label('Try in')->live(),
                            Toggle::make('patient_photo_sent')->label('Patient photo sent'),
                        ]),
                    TextInput::make('try_in_details')
                        ->label('Try in: frame work at')
                        ->visible(fn (Get $get) => (bool) $get('try_in'))
                        ->columnSpanFull(),
                    TextInput::make('cost')
                        ->label('Lab cost')
                        ->numeric()
                        ->prefix('AED')
                        ->visible(fn () => auth()->user()?->isAdmin() ?? false),
                ]),

            Section::make('Job order sheet')
                ->description('Upload a photo of the paper job order and any other images')
                ->schema([
                    FileUpload::make('attachments')
                        ->hiddenLabel()
                        ->disk('public')
                        ->directory('job-orders')
                        ->multiple()
                        ->image()
                        ->imageEditor()
                        ->maxSize(10240)
                        ->maxFiles(10)
                        ->openable()
                        ->downloadable()
                        ->panelLayout('grid'),
                ]),
        ];
    }
}
