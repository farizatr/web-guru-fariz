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

    protected $fillable = ['kelas_id', 'mapel_id', 'judul', 'tanggal', 'bobot'];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }

    // Satu tugas milik satu kelas
    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    // Satu tugas milik satu mapel
    public function mapel(): BelongsTo
    {
        return $this->belongsTo(Mapel::class);
    }

    // Satu tugas punya banyak nilai (satu per siswa)
    public function nilai(): HasMany
    {
        return $this->hasMany(Nilai::class);
    }
}