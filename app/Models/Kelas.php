<?php

namespace App\Models;

use Database\Factories\KelasFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Kelas extends Model
{
    /** @use HasFactory<KelasFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'kelas';

    protected $fillable = ['nama', 'tahun_ajaran'];

    /**
     * Tahun ajaran berjalan, misal "2026/2027". Tahun ajaran baru dimulai bulan Juli.
     */
    public static function tahunAjaranBerjalan(): string
    {
        $tahunMulai = today()->month >= 7 ? today()->year : today()->year - 1;

        return $tahunMulai.'/'.($tahunMulai + 1);
    }

    /**
     * Satu kelas punya banyak siswa
     *
     * @return HasMany<Siswa, $this>
     */
    public function siswa(): HasMany
    {
        return $this->hasMany(Siswa::class);
    }

    /**
     * Satu kelas diajar beberapa mapel (lewat tabel kelas_mapel)
     *
     * @return BelongsToMany<Mapel, $this>
     */
    public function mapel(): BelongsToMany
    {
        return $this->belongsToMany(Mapel::class, 'kelas_mapel');
    }

    /**
     * Satu kelas punya banyak tugas
     *
     * @return HasMany<Tugas, $this>
     */
    public function tugas(): HasMany
    {
        return $this->hasMany(Tugas::class);
    }

    /**
     * Kolom tugas kelas ini untuk satu mapel dan semester, urut tanggal.
     *
     * @return Collection<int, Tugas>
     */
    public function tugasUntukMapel(?int $mapelId, string $semester): Collection
    {
        return $this->tugas()
            ->where('mapel_id', $mapelId)
            ->where('semester', $semester)
            ->orderBy('tanggal')
            ->get();
    }

    /**
     * Rekap nilai, satu baris per siswa. Dipakai halaman Rekap Nilai dan export Excel.
     *
     * - nilai: nilai tiap tugas. null = belum mengumpulkan, tidak dihitung. 0 tetap dihitung.
     * - rataRataPerJenis: rata-rata per jenis penilaian, memakai bobot tiap tugas.
     * - nilaiAkhir: rata-rata dari rataRataPerJenis, memakai bobot jenis penilaian (persen), dibulatkan.
     * - sementara: true kalau ada jenis berbobot yang belum punya nilai (misal UAS belum dilaksanakan),
     *   sehingga nilai akhir hanya dihitung dari jenis yang sudah ada.
     *
     * @param  Collection<int, Tugas>  $daftarTugas
     * @return array<int, array{siswa: Siswa, nilai: array<int, int|null>, rataRataPerJenis: array<int, float|null>, nilaiAkhir: int|null, sementara: bool, jumlahKosong: int}>
     */
    public function rekapNilai(Collection $daftarTugas): array
    {
        $daftarJenis = JenisPenilaian::orderBy('id')->get();
        $tugasPerJenis = $daftarTugas->groupBy('jenis_penilaian_id');
        $semuaNilai = Nilai::whereIn('tugas_id', $daftarTugas->modelKeys())
            ->get()
            ->groupBy('siswa_id');
        $bulatkan = fn (?float $angka): ?float => $angka === null ? null : round($angka, 1);

        return $this->siswa()->orderBy('nama')->get()->map(function (Siswa $siswa) use ($semuaNilai, $daftarTugas, $daftarJenis, $tugasPerJenis, $bulatkan) {
            $nilaiSiswa = $semuaNilai->get($siswa->id, collect())->pluck('nilai', 'tugas_id');
            $nilaiPerTugas = $daftarTugas->mapWithKeys(fn (Tugas $tugas) => [$tugas->id => $nilaiSiswa->get($tugas->id)])->all();

            $rataRataPerJenis = $daftarJenis->mapWithKeys(fn (JenisPenilaian $jenis) => [
                $jenis->id => self::rataRataBerbobot(
                    $tugasPerJenis->get($jenis->id, collect())->map(fn (Tugas $tugas) => [$nilaiPerTugas[$tugas->id], $tugas->bobot])
                ),
            ])->all();

            $nilaiAkhir = self::rataRataBerbobot(
                $daftarJenis->map(fn (JenisPenilaian $jenis) => [$rataRataPerJenis[$jenis->id], $jenis->bobot])
            );

            return [
                'siswa' => $siswa,
                'nilai' => $nilaiPerTugas,
                'rataRataPerJenis' => array_map($bulatkan, $rataRataPerJenis),
                // Dibulatkan ke bilangan bulat terdekat (,5 ke atas), misal 77,5 menjadi 78.
                'nilaiAkhir' => $nilaiAkhir === null ? null : (int) round($nilaiAkhir),
                'sementara' => $nilaiAkhir !== null
                    && $daftarJenis->contains(fn (JenisPenilaian $jenis) => $jenis->bobot > 0 && $rataRataPerJenis[$jenis->id] === null),
                'jumlahKosong' => count(array_filter($nilaiPerTugas, fn ($angka) => $angka === null)),
            ];
        })->all();
    }

    /**
     * Rata-rata berbobot dari pasangan [nilai, bobot]. Nilai null dan bobot 0 dilewati.
     * Hasilnya null kalau tidak ada yang bisa dihitung.
     *
     * @param  iterable<int, array{0: int|float|null, 1: int}>  $pasangan
     */
    private static function rataRataBerbobot(iterable $pasangan): ?float
    {
        $totalNilai = 0;
        $totalBobot = 0;

        foreach ($pasangan as [$nilai, $bobot]) {
            if ($nilai !== null && $bobot > 0) {
                $totalNilai += $nilai * $bobot;
                $totalBobot += $bobot;
            }
        }

        return $totalBobot > 0 ? $totalNilai / $totalBobot : null;
    }
}
