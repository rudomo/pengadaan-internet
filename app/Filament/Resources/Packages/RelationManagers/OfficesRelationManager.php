<?php

namespace App\Filament\Resources\Packages\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class OfficesRelationManager extends RelationManager
{
    protected static string $relationship = 'offices';

    protected static ?string $title = 'Lokasi kantor';

    protected static ?string $modelLabel = 'kantor';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nama kantor')->required()->maxLength(255),
            TextInput::make('address')->label('Alamat')->maxLength(255),
            TextInput::make('latitude')->label('Lintang')->required()->numeric()->minValue(-90)->maxValue(90)->helperText('Contoh: -7.8651'),
            TextInput::make('longitude')->label('Bujur')->required()->numeric()->minValue(-180)->maxValue(180)->helperText('Contoh: 111.4696'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')->label('Nama kantor')->searchable(),
                TextColumn::make('latitude')->label('Lintang'),
                TextColumn::make('longitude')->label('Bujur'),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
