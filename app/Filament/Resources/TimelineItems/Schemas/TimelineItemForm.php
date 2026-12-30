<?php

namespace App\Filament\Resources\TimelineItems\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class TimelineItemForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->label('Nama kegiatan')->required()->maxLength(255),
            DatePicker::make('start_date')->label('Tanggal mulai')->required(),
            DatePicker::make('end_date')->label('Tanggal selesai')->afterOrEqual('start_date'),
            TextInput::make('url')->label('Tautan')->url()->startsWith(['http://', 'https://'])->maxLength(2048),
        ]);
    }
}
