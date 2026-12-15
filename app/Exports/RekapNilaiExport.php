<?php

namespace App\Exports;

use App\Models\JenisPenilaian;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Tugas;
use Illuminate\Database\Eloquent\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Rekap nilai satu kelas untuk satu mapel dan semester, isinya sama dengan halaman Rekap Nilai.
 *
 * WithStrictNullComparison: tanpa ini, nilai 0 ikut dianggap kosong.
 */
class RekapNilaiExport extends DefaultValueBinder implements FromArray, ShouldAutoSize, WithCustomValueBinder, WithHeadings, WithStrictNullComparison, WithStyles
{
    /** @var Collection<int, Tugas> */
    private Collection $daftarTugas;

    /** @var Collection<int, JenisPenilaian> */
    private Collection $kolomJenis;

    public function __construct(public Kelas $kelas, public Mapel $mapel, public string $semester)
    {
        $this->daftarTugas = $kelas->tugasUntukMapel($mapel->id, $semester);
        $this->kolomJenis = JenisPenilaian::untukRekap($this->daftarTugas);
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return [
            'No',
            'NIS',
            'Nama',
            ...$this->daftarTugas->pluck('judul'),
            ...$this->kolomJenis->map(fn (JenisPenilaian $jenis) => "Rata-rata {$jenis->nama} ({$jenis->bobot}%)"),
            'Nilai Akhir',
            'Keterangan',
        ];
    }

    /**
     * Nilai kosong (belum mengumpulkan) dibiarkan sebagai sel kosong, dan dijelaskan di kolom Keterangan.
     *
     * @return array<int, array<int, mixed>>
     */
    public function array(): array
    {
        return collect($this->kelas->rekapNilai($this->daftarTugas))
            ->values()
            ->map(fn (array $baris, int $index) => [
                $index + 1,
                $baris['siswa']->nis,
                $baris['siswa']->nama,
                ...array_values($baris['nilai']),
                ...$this->kolomJenis->map(fn (JenisPenilaian $jenis) => $baris['rataRataPerJenis'][$jenis->id]),
                $baris['nilaiAkhir'],
                collect([
                    $baris['sementara'] ? 'sementara' : null,
                    $baris['jumlahKosong'] > 0 ? "{$baris['jumlahKosong']} nilai kosong" : null,
                ])->filter()->join(', ') ?: null,
            ])
            ->all();
    }

    /**
     * Kolom NIS (B) disimpan sebagai teks supaya angka 0 di depan tidak hilang.
     */
    public function bindValue(Cell $cell, mixed $value): bool
    {
        if ($cell->getColumn() === 'B' && $value !== null) {
            $cell->setValueExplicit((string) $value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true]]];
    }
}
