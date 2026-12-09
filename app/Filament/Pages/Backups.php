<?php

namespace App\Filament\Pages;

use App\Models\User;
use App\Support\SecurityLog;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;
use UnitEnum;

/** Admin-only: create and download encrypted backups (database + uploaded images). */
class Backups extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-archive-box';

    protected static string|UnitEnum|null $navigationGroup = 'Administration';

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.pages.backups';

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && $user->isAdmin();
    }

    public function getSubheading(): ?string
    {
        return 'A backup is made automatically every night (when the scheduler runs). Backups are encrypted zip files.';
    }

    /** @return list<array{name: string, size: string, date: string}> */
    public function getBackups(): array
    {
        $disk = Storage::disk($this->diskName());
        $folder = (string) config('backup.backup.name');

        return collect($disk->exists($folder) ? $disk->files($folder) : [])
            ->filter(fn (string $file) => str_ends_with($file, '.zip'))
            ->map(fn (string $file) => [
                'name' => basename($file),
                'size' => number_format($disk->size($file) / 1048576, 2).' MB',
                'date' => date('j M Y, H:i', $disk->lastModified($file)),
                'ts' => $disk->lastModified($file),
            ])
            ->sortByDesc('ts')
            ->map(fn (array $b) => ['name' => $b['name'], 'size' => $b['size'], 'date' => $b['date']])
            ->values()->all();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('create')
                ->label('Create backup now')
                ->icon('heroicon-o-plus')
                ->requiresConfirmation()
                ->modalDescription('This may take a minute.')
                ->action(function () {
                    abort_unless(static::canAccess(), 403);
                    try {
                        $code = Artisan::call('backup:run', ['--disable-notifications' => true]);
                        SecurityLog::record('backup.created', ['ok' => $code === 0]);
                        $code === 0
                            ? Notification::make()->title('Backup created')->success()->send()
                            : Notification::make()->title('Backup failed')->body(str(Artisan::output())->limit(400)->toString())->danger()->persistent()->send();
                    } catch (Throwable $e) {
                        Notification::make()->title('Backup failed')->body(str($e->getMessage())->limit(400)->toString())->danger()->persistent()->send();
                    }
                }),
        ];
    }

    public function download(string $name): StreamedResponse
    {
        abort_unless(static::canAccess(), 403);

        // Only exact names from the backup folder listing – no path traversal.
        abort_unless(in_array($name, array_column($this->getBackups(), 'name'), true), 404);

        SecurityLog::record('backup.downloaded');

        return Storage::disk($this->diskName())->download(config('backup.backup.name').'/'.$name);
    }

    private function diskName(): string
    {
        return (string) (config('backup.backup.destination.disks')[0] ?? 'local');
    }
}
