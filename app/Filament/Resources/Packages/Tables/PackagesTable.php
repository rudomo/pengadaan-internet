<?php

namespace App\Filament\Resources\Packages\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PackagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nama paket'),
                TextColumn::make('offices_count')->counts('offices')->label('Lokasi'),
                TextColumn::make('documents_count')->counts('documents')->label('Dokumen'),
            ])
            ->recordActions([EditAction::make()]);
    }
}
