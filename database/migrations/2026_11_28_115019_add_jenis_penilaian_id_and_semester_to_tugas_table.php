<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Jenis "Tugas" dipakai sebagai default untuk kolom nilai yang sudah ada. Dibuat lagi kalau sempat terhapus.
        $jenisTugasId = DB::table('jenis_penilaian')->where('nama', 'Tugas')->value('id')
            ?? DB::table('jenis_penilaian')->insertGetId(['nama' => 'Tugas', 'bobot' => 0, 'created_at' => now(), 'updated_at' => now()]);

        Schema::table('tugas', function (Blueprint $table) {
            // restrictOnDelete: jenis yang masih dipakai tidak bisa dihapus dari database
            $table->foreignId('jenis_penilaian_id')->nullable()->after('mapel_id')->constrained('jenis_penilaian')->restrictOnDelete();
            $table->string('semester', 6)->default('ganjil')->after('jenis_penilaian_id');  // ganjil / genap
        });

        // Termasuk tugas yang sudah dihapus (soft delete), karena query builder tidak menyaringnya.
        DB::table('tugas')->update(['jenis_penilaian_id' => $jenisTugasId]);

        // Setelah semua terisi, kolom dijadikan wajib.
        Schema::table('tugas', function (Blueprint $table) {
            $table->unsignedBigInteger('jenis_penilaian_id')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('tugas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('jenis_penilaian_id');
            $table->dropColumn('semester');
        });
    }
};
