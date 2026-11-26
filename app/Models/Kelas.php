<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Kelas extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'kelas';

    protected $fillable = ['nama', 'tahun_ajaran'];

    // Satu kelas punya banyak siswa
    public function siswa(): HasMany
    {
        return $this->hasMany(Siswa::class);
    }

    // Satu kelas diajar beberapa mapel (lewat tabel kelas_mapel)
    public function mapel(): BelongsToMany
    {
        return $this->belongsToMany(Mapel::class, 'kelas_mapel');
    }

    // Satu kelas punya banyak tugas
    public function tugas(): HasMany
    {
        return $this->hasMany(Tugas::class);
    }

    /**
     * Kolom tugas kelas ini untuk satu mapel, urut tanggal.
     *
     * @return Collection<int, Tugas>
     */
    public function tugasUntukMapel(?int $mapelId): Collection
    {
        return $this->tugas()->where('mapel_id', $mapelId)->orderBy('tanggal')->get();
    }

    /**
     * Rekap nilai: satu baris per siswa berisi nilai tiap tugas, rata-rata berbobot,
     * dan jumlah nilai yang masih kosong. Dipakai halaman Rekap Nilai dan export Excel.
     *
     * @param  Collection<int, Tugas>  $daftarTugas
     * @return array<int, array{siswa: Siswa, nilai: array<int, int|null>, rataRata: float|null, jumlahKosong: int}>
     */
    public function rekapNilai(Collection $daftarTugas): array
    {
        $semuaNilai = Nilai::whereIn('tugas_id', $daftarTugas->modelKeys())
            ->get()
            ->groupBy('siswa_id');

        return $this->siswa()->orderBy('nama')->get()->map(function (Siswa $siswa) use ($semuaNilai, $daftarTugas) {
            $nilaiSiswa = $semuaNilai->get($siswa->id, collect())->pluck('nilai', 'tugas_id');

            $nilaiPerTugas = [];
            $totalNilai = 0;
            $totalBobot = 0;

            foreach ($daftarTugas as $tugas) {
                $angka = $nilaiSiswa->get($tugas->id);
                $nilaiPerTugas[$tugas->id] = $angka;

                if ($angka !== null) {
                    $totalNilai += $angka * $tugas->bobot;
                    $totalBobot += $tugas->bobot;
                }
            }

            return [
                'siswa' => $siswa,
                'nilai' => $nilaiPerTugas,
                // Nilai kosong tidak ikut dihitung; rata-rata hanya dari nilai yang sudah ada.
                'rataRata' => $totalBobot > 0 ? round($totalNilai / $totalBobot, 1) : null,
                'jumlahKosong' => count(array_filter($nilaiPerTugas, fn ($angka) => $angka === null)),
            ];
        })->all();
    }
}
