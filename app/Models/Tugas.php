<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tugas extends Model
{
    use SoftDeletes;

    protected $table = 'tugas';

    protected $fillable = ['kelas_id', 'mapel_id', 'jenis_penilaian_id', 'semester', 'judul', 'tanggal', 'bobot'];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }

    /**
     * Semester berjalan: Juli-Desember ganjil, Januari-Juni genap.
     */
    public static function semesterBerjalan(): string
    {
        return today()->month >= 7 ? 'ganjil' : 'genap';
    }

    /**
     * Satu tugas milik satu kelas
     *
     * @return BelongsTo<Kelas, $this>
     */
    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    /**
     * Satu tugas milik satu mapel
     *
     * @return BelongsTo<Mapel, $this>
     */
    public function mapel(): BelongsTo
    {
        return $this->belongsTo(Mapel::class);
    }

    /**
     * Satu tugas punya satu jenis penilaian (Tugas, UTS, dst)
     *
     * @return BelongsTo<JenisPenilaian, $this>
     */
    public function jenisPenilaian(): BelongsTo
    {
        return $this->belongsTo(JenisPenilaian::class);
    }

    /**
     * Satu tugas punya banyak nilai (satu per siswa)
     *
     * @return HasMany<Nilai, $this>
     */
    public function nilai(): HasMany
    {
        return $this->hasMany(Nilai::class);
    }
}
