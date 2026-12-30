<?php

namespace App\Filament\Resources\Packages\Schemas;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PackageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nama paket')->required()->maxLength(255),
            Textarea::make('description')->label('Keterangan')->rows(4),
            Repeater::make('specs')->label('Spesifikasi teknis')->columns(2)->columnSpanFull()
                ->addActionLabel('Tambah spesifikasi')->defaultItems(0)
                ->schema([
                    TextInput::make('label')->label('Nama')->required()->maxLength(100),
                    TextInput::make('value')->label('Isi')->required()->maxLength(255),
                ]),
        ]);
    }
}
