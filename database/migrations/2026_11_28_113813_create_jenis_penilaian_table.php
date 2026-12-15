<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jenis_penilaian', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->unique();                  // contoh: Tugas, UTS
            $table->unsignedTinyInteger('bobot')->default(0);  // dalam persen, 0-100
            $table->timestamps();
        });

        // Data awal. Bobot diisi sendiri lewat halaman Jenis Penilaian.
        DB::table('jenis_penilaian')->insert(
            collect(['Tugas', 'Ulangan Harian', 'UTS', 'UAS'])
                ->map(fn (string $nama) => ['nama' => $nama, 'bobot' => 0, 'created_at' => now(), 'updated_at' => now()])
                ->all()
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('jenis_penilaian');
    }
};
