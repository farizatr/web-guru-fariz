<?php

namespace App\Imports;

use App\Models\Kelas;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Baca file Excel berisi kolom "nis" dan "nama" (baris pertama = judul kolom)
 * lalu simpan sebagai siswa di satu kelas.
 */
class SiswaImport implements ToCollection, WithHeadingRow
{
    public int $jumlahDisimpan = 0;

    public function __construct(public Kelas $kelas) {}

    /**
     * @param  Collection<int, Collection<string, mixed>>  $collection
     */
    public function collection(Collection $collection): void
    {
        foreach ($collection as $baris) {
            $nama = trim((string) ($baris['nama'] ?? ''));
            $nis = trim((string) ($baris['nis'] ?? '')) ?: null;

            if ($nama === '') {
                continue;
            }

            // Cari siswa yang sama (berdasarkan NIS, atau nama jika NIS kosong) supaya import ulang tidak membuat data dobel.
            $this->kelas->siswa()->updateOrCreate(
                $nis ? ['nis' => $nis] : ['nama' => $nama],
                ['nis' => $nis, 'nama' => $nama],
            );

            $this->jumlahDisimpan++;
        }
    }
}
