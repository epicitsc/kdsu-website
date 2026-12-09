<?php

namespace App\Filament\Support;

use App\Models\Setting;
use App\Models\User;
use App\Support\SecurityLog;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Schema;

/**
 * Base for admin-only settings screens backed by the key/value Setting model.
 * Secret fields (Setting::ENCRYPTED) are never sent back to the browser; leaving
 * them empty keeps the stored value.
 */
abstract class SettingsPage extends Page
{
    /** @var array<string, mixed>|null */
    public ?array $data = [];

    /** @return list<string> */
    abstract protected function settingKeys(): array;

    /** @return array<string, mixed> */
    protected function defaults(): array
    {
        return [];
    }

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && $user->isAdmin();
    }

    public function mount(): void
    {
        $values = [];
        foreach ($this->settingKeys() as $key) {
            $values[$key] = in_array($key, Setting::ENCRYPTED, true)
                ? null
                : Setting::get($key, $this->defaults()[$key] ?? null);
        }

        $this->getSchema('form')?->fill($values);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label('Save settings')->submit('save')->keyBindings(['mod+s']),
                    ])->sticky(),
                ]),
        ]);
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);

        $state = $this->getSchema('form')?->getState() ?? [];

        foreach ($this->settingKeys() as $key) {
            if (! array_key_exists($key, $state)) {
                continue;
            }
            $value = $state[$key];
            if (in_array($key, Setting::ENCRYPTED, true) && blank($value)) {
                continue; // keep the existing secret
            }
            Setting::put($key, $value);
        }

        SecurityLog::record('settings.updated', ['page' => class_basename(static::class)]);
        $this->afterSave();

        Notification::make()->title('Settings saved')->success()->send();
        $this->mount();
    }

    protected function afterSave(): void {}
}
