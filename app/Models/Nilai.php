<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Nilai extends Model
{
    protected $table = 'nilai';

    protected $fillable = ['tugas_id', 'siswa_id', 'nilai'];

    protected function casts(): array
    {
        return [
            'nilai' => 'integer',  // null tetap null (belum mengumpulkan), 0 tetap 0
        ];
    }

    /**
     * Satu nilai milik satu tugas
     *
     * @return BelongsTo<Tugas, $this>
     */
    public function tugas(): BelongsTo
    {
        return $this->belongsTo(Tugas::class);
    }

    /**
     * Satu nilai milik satu siswa
     *
     * @return BelongsTo<Siswa, $this>
     */
    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }
}
