<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use BackedEnum;
use Filament\Forms\Components\DateTimePicker;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ManageSettings extends Page
{
    protected string $view = 'filament.pages.manage-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $navigationLabel = 'Pengaturan';

    protected static ?string $title = 'Pengaturan';

    public ?array $data = [];

    protected const FIELDS = ['closes_at'];

    public function mount(): void
    {
        $this->form->fill(Setting::current()->only(static::FIELDS));
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            DateTimePicker::make('closes_at')->label('Batas waktu market sounding (WIB)')->seconds(false)
                ->helperText('Kosongkan jika belum ada batas waktu.'),
        ]);
    }

    public function save(): void
    {
        Setting::current()->update($this->form->getState());
        Notification::make()->success()->title('Tersimpan')->send();
    }
}
