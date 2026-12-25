<?php

namespace App\Filament\Pages;

use App\Services\BackupService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Throwable;
use UnitEnum;

class Backups extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;
    protected static string|UnitEnum|null $navigationGroup = 'Settings';
    protected static ?string $navigationLabel = 'Backups';
    protected static ?string $title = 'Website backups';
    protected static ?int $navigationSort = 20;
    protected string $view = 'filament.pages.backups';

    public function getBackups(): array
    {
        return app(BackupService::class)->list();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('create')->label('Create backup now')->icon('heroicon-o-plus')
                ->schema([Toggle::make('media')->label('Include uploaded photos and files')->default(true)])
                ->action(function (array $data) {
                    @set_time_limit(300);
                    try {
                        $name = app(BackupService::class)->create((bool) $data['media']);
                        Notification::make()->success()->title('Backup created')->body($name)->send();
                    } catch (Throwable $e) {
                        Notification::make()->danger()->title('Backup failed')->body($e->getMessage())->send();
                    }
                }),
        ];
    }

    public function download(string $name)
    {
        return response()->download(app(BackupService::class)->path($name));
    }

    public function deleteAction(): Action
    {
        return Action::make('delete')->color('danger')->requiresConfirmation()
            ->modalHeading('Delete this backup?')->modalDescription(fn (array $arguments) => $arguments['name'] . ' will be removed permanently.')
            ->action(function (array $arguments) {
                app(BackupService::class)->delete($arguments['name']);
                Notification::make()->success()->title('Backup deleted')->send();
            });
    }

    public function restoreAction(): Action
    {
        return Action::make('restore')->color('warning')->icon('heroicon-o-arrow-uturn-left')
            ->modalHeading('Restore this backup?')
            ->modalDescription(fn (array $arguments) => 'The website content, bookings and settings go back to ' . $arguments['name']
                . '. Anything added after it is replaced. A safety backup of the current state is made first.')
            ->schema([
                Toggle::make('media')->label('Also put back uploaded photos and files')->default(true),
                TextInput::make('confirm')->label('Type RESTORE to confirm')->required()->in(['RESTORE']),
            ])
            ->action(function (array $arguments, array $data) {
                @set_time_limit(300);
                try {
                    app(BackupService::class)->restore($arguments['name'], (bool) $data['media']);
                    Notification::make()->success()->title('Backup restored')->body('Please sign in again if asked.')->send();
                } catch (Throwable $e) {
                    Notification::make()->danger()->title('Restore failed')->body($e->getMessage())->send();
                }
            });
    }
}
