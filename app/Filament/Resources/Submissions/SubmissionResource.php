<?php

namespace App\Filament\Resources\Submissions;

use App\Filament\Resources\Submissions\Pages\ListSubmissions;
use App\Models\Submission;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class SubmissionResource extends Resource
{
    protected static ?string $model = Submission::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static ?string $modelLabel = 'pengajuan';

    protected static ?string $pluralModelLabel = 'pengajuan';

    protected static ?int $navigationSort = -1;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('company_name')->label('Perusahaan')->searchable(),
                TextColumn::make('package.name')->label('Paket'),
                TextColumn::make('created_at')->label('Diterima')->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('participant.email')->label('Email')->searchable(),
                TextColumn::make('contact_name')->label('Penanggung jawab')->toggleable(),
                TextColumn::make('phone')->label('Telepon')->toggleable(),
                TextColumn::make('latest')->label('Status')->badge()->state(fn (Submission $record) => Submission::query()
                    ->where('participant_id', $record->participant_id)
                    ->where('package_id', $record->package_id)
                    ->where('id', '>', $record->id)
                    ->exists() ? null : 'Terbaru'),
            ])
            ->filters([SelectFilter::make('package_id')->label('Paket')->relationship('package', 'name')])
            ->recordActions([
                Action::make('download')->label('Unduh')->icon(Heroicon::OutlinedArrowDownTray)
                    ->url(fn (Submission $record) => route('submissions.file', $record)),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListSubmissions::route('/')];
    }
}
