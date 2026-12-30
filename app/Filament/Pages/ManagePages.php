<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ManagePages extends ManageSettings
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?string $navigationLabel = 'Halaman';

    protected static ?string $title = 'Halaman';

    protected const FIELDS = [
        'hero_title', 'home_intro', 'overview', 'scope', 'notice',
        'contact_address', 'contact_phone', 'contact_email', 'contact_website',
        'show_packages', 'show_timeline', 'show_market_sounding', 'show_login',
    ];

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            TextInput::make('hero_title')->label('Judul utama beranda')->maxLength(150)
                ->placeholder('Informasi Kegiatan Pengadaan Layanan Internet')
                ->helperText('Kosongkan untuk memakai judul bawaan.'),
            Textarea::make('home_intro')->label('Teks pembuka beranda')->rows(4)->maxLength(2000),
            Textarea::make('overview')->label('Gambaran umum')->rows(8)->maxLength(5000)
                ->helperText('Pisahkan paragraf dengan baris kosong. Kosongkan untuk menyembunyikan bagian ini.'),
            Textarea::make('scope')->label('Ruang lingkup kegiatan')->rows(8)->maxLength(5000)
                ->helperText('Satu butir per baris. Kosongkan untuk menyembunyikan bagian ini.'),
            Textarea::make('notice')->label('Disclaimer card')->rows(5)->maxLength(2000)
                ->helperText('Kata "Inaproc" otomatis menjadi tautan. Kosongkan untuk memakai teks bawaan.'),
            Fieldset::make('Kontak Kominfo (kaki halaman)')->columns(2)->schema([
                TextInput::make('contact_address')->label('Alamat')->maxLength(255)->columnSpanFull(),
                TextInput::make('contact_phone')->label('Telepon')->tel()->maxLength(50),
                TextInput::make('contact_email')->label('Email')->email()->maxLength(255),
                TextInput::make('contact_website')->label('Situs web')->url()->maxLength(255)
                    ->placeholder('https://...')->columnSpanFull(),
            ])->columnSpanFull(),
            Fieldset::make('Halaman yang ditampilkan')->columns(2)->schema([
                Toggle::make('show_packages')->label('Paket pengadaan'),
                Toggle::make('show_timeline')->label('Jadwal kegiatan'),
                Toggle::make('show_market_sounding')->label('Market sounding'),
                Toggle::make('show_login')->label('Masuk peserta'),
            ])->columnSpanFull(),
        ]);
    }
}
