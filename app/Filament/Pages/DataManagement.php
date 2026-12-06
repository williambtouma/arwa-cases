<?php

namespace App\Filament\Pages;

use App\Services\DatabaseBackup;
use App\Services\DataReset;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Throwable;
use UnitEnum;

/**
 * إدارة البيانات (للأدمن فقط): نسخ احتياطي + تصفير البيانات
 */
class DataManagement extends Page
{
    protected string $view = 'filament.pages.data-management';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCircleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?int $navigationSort = 90;

    protected static ?string $navigationLabel = 'Data management';

    protected static ?string $title = 'Data management';

    protected static ?string $slug = 'data-management';

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public function getBackups(): Collection
    {
        return DatabaseBackup::all();
    }

    public function downloadUrl(string $name): string
    {
        return route('backups.download', ['name' => $name]);
    }

    public function deleteBackup(string $name): void
    {
        abort_unless(static::canAccess(), 403);

        DatabaseBackup::delete($name)
            ? Notification::make()->success()->title('Backup deleted')->send()
            : Notification::make()->danger()->title('Backup not found')->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('backup')
                ->label('Create backup')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('primary')
                ->requiresConfirmation()
                ->modalHeading('Create a database backup')
                ->modalDescription('A full copy of the database will be saved on the server. You can download it from the list below.')
                ->modalSubmitActionLabel('Create backup')
                ->action(function () {
                    try {
                        $name = DatabaseBackup::create('manual');
                    } catch (Throwable $e) {
                        report($e);
                        Notification::make()->danger()->title('Backup failed')->body($e->getMessage())->send();

                        return;
                    }

                    Notification::make()->success()->title('Backup created')->body($name)->send();
                }),

            Action::make('reset')
                ->label('Reset data')
                ->icon('heroicon-o-trash')
                ->color('danger')
                ->modalHeading('Reset all data')
                ->modalDescription('This deletes all cases, job orders, appointments, transfers, journeys, alerts and notifications. Branches, labs and admin accounts are kept. A backup is created automatically first. This cannot be undone from the app.')
                ->modalIcon('heroicon-o-exclamation-triangle')
                ->modalIconColor('danger')
                ->modalSubmitActionLabel('Reset data')
                ->schema([
                    Toggle::make('delete_patients')
                        ->label('Also delete all patients')
                        ->default(true),
                    Toggle::make('delete_users')
                        ->label('Also delete all accounts except admins')
                        ->helperText('Reception, nurses, doctors and lab accounts')
                        ->default(true),
                    TextInput::make('confirm')
                        ->label('Type RESET to confirm')
                        ->required()
                        ->in(['RESET'])
                        ->validationMessages(['in' => 'Type RESET in capital letters.'])
                        ->autocomplete('off'),
                    TextInput::make('password')
                        ->label('Your admin password')
                        ->password()
                        ->required()
                        ->rule('current_password')
                        ->validationMessages(['current_password' => 'The password is incorrect.']),
                ])
                ->action(function (array $data) {
                    abort_unless(static::canAccess(), 403);

                    try {
                        $backup = DatabaseBackup::create('before-reset');
                    } catch (Throwable $e) {
                        report($e);
                        Notification::make()->danger()->title('Reset cancelled: backup failed')->body($e->getMessage())->send();

                        return;
                    }

                    $result = DataReset::run((bool) $data['delete_patients'], (bool) $data['delete_users']);

                    Notification::make()
                        ->success()
                        ->title('Data reset done')
                        ->body("Deleted {$result['cases']} cases, {$result['job_orders']} job orders, {$result['patients']} patients and {$result['users']} accounts. Backup saved: {$backup}")
                        ->persistent()
                        ->send();
                }),
        ];
    }
}
