<x-mail::message>
# Dokumen diterima

Kami sudah menerima dokumen market sounding Anda.

- Paket: {{ $submission->package->name }}
- Waktu: {{ $submission->created_at->translatedFormat('j F Y, H:i') }} WIB

Anda dapat melihat dokumen terkirim setelah masuk ke situs.

Dinas Kominfo Kabupaten Ponorogo
</x-mail::message>
