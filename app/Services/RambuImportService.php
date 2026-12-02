<?php

namespace App\Services;

use App\Models\RambuLokasi;
use Illuminate\Support\Facades\Http;

class RambuImportService
{
    /**
     * Mapping keterangan spreadsheet → jenis_rambu (enum di DB).
     * Key: substring yang dicari (case-insensitive).
     * Urutan penting: lebih spesifik duluan.
     */
    private const KETERANGAN_MAP = [
        'larangan parkir'               => 'dilarang_parkir',
        'parkir khusus motor'           => 'parkir_motor',
        'parkir penyandang disabilitas' => 'parkir_disabilitas',
        'parkir khusus mobil'           => 'parkir_mobil',
        'lokasi fasilitas parkir'       => 'parkir',
    ];

    /**
     * @param  string  $spreadsheetId  ID Google Spreadsheet
     * @param  string  $gid            Sheet GID
     * @return int     Jumlah baris yang berhasil diimport/diperbarui
     */
    public function import(string $spreadsheetId, string $gid): int
    {
        $csvUrl = "https://docs.google.com/spreadsheets/d/{$spreadsheetId}/export"
            . "?format=csv&gid={$gid}";

        $response = Http::timeout(30)->get($csvUrl);

        if (! $response->successful()) {
            throw new \RuntimeException(
                "Gagal mengambil data dari Google Sheets. HTTP {$response->status()}"
            );
        }

        $rows = $this->parseCsv($response->body());

        if (empty($rows)) {
            throw new \RuntimeException('Spreadsheet kosong atau tidak bisa dibaca.');
        }

        // Baris pertama = header
        $headers = array_shift($rows);
        // Normalize: lowercase, hapus spasi
        $headers = array_map(
            fn($h) => strtolower(preg_replace('/[\s\xc2\xa0]+/u', '', $h)),
            $headers
        );

        $jumlah = 0;

        foreach ($rows as $row) {
            // Pad/trim biar jumlah kolom sama
            $row = array_slice(array_pad($row, count($headers), null), 0, count($headers));
            $data = array_combine($headers, $row);

            $mapped = $this->mapRow($data);

            if ($mapped === null) {
                continue; // skip baris tanpa koordinat valid
            }

            // Upsert berdasarkan kode_inventori jika ada
            $key = trim($mapped['kode_inventori'] ?? '');

            if ($key !== '') {
                RambuLokasi::updateOrCreate(
                    ['kode_inventori' => $key],
                    $mapped
                );
            } else {
                // Tanpa kode_inventori, cek duplikat koordinat
                $exists = RambuLokasi::where('latitude', $mapped['latitude'])
                    ->where('longitude', $mapped['longitude'])
                    ->first();

                if ($exists) {
                    $exists->update($mapped);
                } else {
                    RambuLokasi::create($mapped);
                }
            }

            $jumlah++;
        }

        return $jumlah;
    }

    /**
     * Map satu baris CSV ke array kolom model.
     * Mengembalikan null jika baris tidak valid:
     *   - tidak ada koordinat, atau
     *   - keterangan tidak cocok dengan jenis rambu yang dikenali.
     */
    private function mapRow(array $data): ?array
    {
        // Helper ambil value dari data dengan fallback key variant
        $get = function (array $keys) use ($data): ?string {
            foreach ($keys as $k) {
                $v = $data[$k] ?? null;
                if ($v !== null && trim($v) !== '') return trim($v);
            }
            return null;
        };

        // Parse koordinat "lat, lng" atau "lat\nlng" atau "-7.xxx,113.xxx"
        $koordinatRaw = $get(['titikkoordinat', 'koordinat', 'titik_koordinat', 'koordinatlokasi']);
        $latitude  = null;
        $longitude = null;

        if ($koordinatRaw) {
            // Ganti newline/tab jadi koma dulu
            $koordinatRaw = preg_replace('/[\r\n\t]+/', ',', $koordinatRaw);
            $parts = array_filter(array_map('trim', explode(',', $koordinatRaw)));
            $parts = array_values($parts);

            if (count($parts) >= 2 && is_numeric($parts[0]) && is_numeric($parts[1])) {
                $latitude  = (float) $parts[0];
                $longitude = (float) $parts[1];
            }
        }

        // Wajib ada koordinat valid
        if ($latitude === null || $longitude === null) {
            return null;
        }

        $keterangan  = $get(['keterangan']);
        $jenisRambu  = $this->resolveJenisRambu($keterangan);

        // Skip baris yang keterangannya tidak cocok dengan jenis rambu manapun
        if ($jenisRambu === null) {
            return null;
        }

        return [
            'kode_inventori' => $get(['kodeinventori', 'kode_inventori', 'kodeinventori']),
            'kode_rambu'     => $get(['koderambu', 'kode_rambu']),
            'kode_kecamatan' => $get(['kodekecamatan', 'kode_kecamatan', 'kodekecamatan']),
            'status_jalan'   => $get(['statusjalan', 'status_jalan']),
            'lokasi'         => $get(['lokasi']),
            'kondisi_rambu'  => $get(['kondisirambu', 'kondisi_rambu']),
            'status_rambu'   => $get(['statusrambu', 'status_rambu']),
            'keterangan'     => $keterangan,
            'tahun_anggaran' => $get(['tahunanggaran', 'tahun_anggaran']),
            'tindak_lanjut'  => $get(['tindaklanjut', 'tindak_lanjut']),
            'latitude'       => $latitude,
            'longitude'      => $longitude,
            'jenis_rambu'    => $jenisRambu,
        ];
    }

    /**
     * Tentukan jenis_rambu berdasarkan isi kolom keterangan.
     * Mengembalikan null jika keterangan tidak cocok dengan keyword manapun
     * sehingga baris tersebut akan diskip saat import.
     */
    private function resolveJenisRambu(?string $keterangan): ?string
    {
        if (! $keterangan) return null;

        $lower = strtolower($keterangan);

        foreach (self::KETERANGAN_MAP as $keyword => $jenis) {
            if (str_contains($lower, $keyword)) {
                return $jenis;
            }
        }

        return null; // keterangan tidak dikenali, skip baris ini
    }

    /**
     * Parse CSV string → array of arrays (handle quoted values & koma di dalam nilai).
     */
    private function parseCsv(string $content): array
    {
        // Normalize line endings
        $content = str_replace("\r\n", "\n", $content);
        $content = str_replace("\r", "\n", $content);

        $lines = [];
        $handle = fopen('php://memory', 'r+');
        fwrite($handle, $content);
        rewind($handle);

        while (($row = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
            $lines[] = array_map('trim', $row);
        }

        fclose($handle);

        return $lines;
    }
}
