<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Identitas untuk tanda tangan di halaman cetak rekap. Disimpan di tabel users karena hanya ada 1 akun (guru).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('nama_lengkap')->nullable()->after('name');  // nama beserta gelar
            $table->string('nip', 30)->nullable()->after('nama_lengkap');
            $table->string('nama_kepala_sekolah')->nullable()->after('nip');
            $table->string('nip_kepala_sekolah', 30)->nullable()->after('nama_kepala_sekolah');
            $table->string('kota', 100)->default('Pemalang')->after('nip_kepala_sekolah');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['nama_lengkap', 'nip', 'nama_kepala_sekolah', 'nip_kepala_sekolah', 'kota']);
        });
    }
};
