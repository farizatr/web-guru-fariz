<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JenisPenilaian extends Model
{
    protected $table = 'jenis_penilaian';

    protected $fillable = ['nama', 'bobot'];

    protected function casts(): array
    {
        return [
            'bobot' => 'integer',
        ];
    }

    /**
     * Jenis yang ditampilkan sebagai kolom rata-rata di rekap dan export:
     * yang berbobot atau sudah punya kolom nilai di daftar tugas.
     *
     * @param  Collection<int, Tugas>  $daftarTugas
     * @return Collection<int, JenisPenilaian>
     */
    public static function untukRekap(Collection $daftarTugas): Collection
    {
        return static::orderBy('id')->get()->filter(
            fn (JenisPenilaian $jenis) => $jenis->bobot > 0 || $daftarTugas->contains('jenis_penilaian_id', $jenis->id)
        )->values();
    }

    /**
     * Satu jenis dipakai oleh banyak kolom nilai (tugas)
     *
     * @return HasMany<Tugas, $this>
     */
    public function tugas(): HasMany
    {
        return $this->hasMany(Tugas::class);
    }
}
