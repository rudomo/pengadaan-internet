<?php

namespace App\Filament\Resources\Packages\RelationManagers;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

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
            ->headerActions([
                CreateAction::make(),
                Action::make('importCsv')->label('Impor CSV')->icon(Heroicon::OutlinedArrowUpTray)->color('gray')
                    ->modalDescription('Baris pertama berisi judul kolom: nama, alamat, lintang, bujur (alamat boleh kosong). Lokasi dengan nama yang sama diperbarui.')
                    ->modalSubmitActionLabel('Impor')
                    ->schema([
                        FileUpload::make('file')->label('Berkas CSV')->required()->storeFiles(false)->maxSize(1024)
                            ->acceptedFileTypes(['text/csv', 'text/plain', 'application/vnd.ms-excel']),
                    ])
                    ->action(fn (array $data) => $this->importCsv($data['file']->get())),
                Action::make('clear')->label('Hapus semua')->icon(Heroicon::OutlinedTrash)->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Hapus semua lokasi paket ini?')
                    ->modalDescription(fn (): string => $this->getOwnerRecord()->offices()->count().' lokasi akan dihapus permanen. Tindakan ini tidak dapat dibatalkan.')
                    ->modalSubmitActionLabel('Hapus semua')
                    ->visible(fn (): bool => $this->getOwnerRecord()->offices()->exists())
                    ->action(function (): void {
                        $count = $this->getOwnerRecord()->offices()->delete();
                        Notification::make()->success()->title("{$count} lokasi dihapus")->send();
                    }),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    /**
     * All rows are checked before any is saved, so a bad file changes nothing.
     */
    private function importCsv(string $csv): void
    {
        // Excel may save Windows-1252, a byte order mark, and in Indonesian settings ";" with decimal commas.
        if (! mb_check_encoding($csv, 'UTF-8')) {
            $csv = mb_convert_encoding($csv, 'UTF-8', 'Windows-1252');
        }
        $csv = preg_replace('/^\x{FEFF}/u', '', $csv);
        $delimiter = str_contains(strtok($csv, "\n") ?: '', ';') ? ';' : ',';

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $csv);
        rewind($stream);

        $aliases = ['nama' => 'name', 'alamat' => 'address', 'lintang' => 'latitude', 'bujur' => 'longitude'];
        $header = array_map(function (?string $column) use ($aliases): string {
            $column = strtolower(trim((string) $column));

            return $aliases[$column] ?? $column;
        }, fgetcsv($stream, null, $delimiter, escape: '') ?: []);

        if (array_diff(['name', 'latitude', 'longitude'], $header) !== []) {
            $this->failImport('Judul kolom harus memuat nama, lintang, dan bujur.');

            return;
        }

        $rows = [];
        $line = 1;

        while (($values = fgetcsv($stream, null, $delimiter, escape: '')) !== false) {
            $line++;

            if (trim(implode('', $values)) === '') {
                continue;
            }

            $row = [];
            foreach ($header as $index => $column) {
                $row[$column] = trim($values[$index] ?? '');
            }

            if ($delimiter === ';') {
                $row['latitude'] = str_replace(',', '.', $row['latitude']);
                $row['longitude'] = str_replace(',', '.', $row['longitude']);
            }

            $validator = Validator::make($row, [
                'name' => ['required', 'max:255'],
                'address' => ['nullable', 'max:255'],
                'latitude' => ['required', 'numeric', 'between:-90,90'],
                'longitude' => ['required', 'numeric', 'between:-180,180'],
            ], attributes: ['name' => 'nama', 'address' => 'alamat', 'latitude' => 'lintang', 'longitude' => 'bujur']);

            if ($validator->fails()) {
                $this->failImport("Baris {$line}: ".$validator->errors()->first());

                return;
            }

            if (isset($rows[$row['name']])) {
                $this->failImport("Baris {$line}: nama \"{$row['name']}\" muncul dua kali.");

                return;
            }

            $rows[$row['name']] = [
                'address' => ($row['address'] ?? '') ?: null,
                'latitude' => $row['latitude'],
                'longitude' => $row['longitude'],
            ];
        }

        if ($rows === []) {
            $this->failImport('Berkas tidak berisi data.');

            return;
        }

        DB::transaction(function () use ($rows): void {
            foreach ($rows as $name => $values) {
                $this->getOwnerRecord()->offices()->updateOrCreate(['name' => $name], $values);
            }
        });

        Notification::make()->success()->title(count($rows).' lokasi diimpor')->send();
    }

    private function failImport(string $reason): void
    {
        Notification::make()->danger()->title('Impor gagal')->body(e($reason))->persistent()->send();
    }
}
