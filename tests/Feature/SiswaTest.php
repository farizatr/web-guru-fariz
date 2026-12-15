<?php

use App\Models\JenisPenilaian;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Nilai;
use App\Models\Tugas;
use App\Models\User;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
    $this->kelas = Kelas::factory()->create();
});

test('admin bisa menambah siswa secara manual', function () {
    $this->post(route('kelas.siswa.store', $this->kelas), ['nis' => '0012', 'nama' => 'Budi Santoso'])
        ->assertRedirect(route('kelas.show', $this->kelas));

    expect($this->kelas->siswa()->where('nis', '0012')->value('nama'))->toBe('Budi Santoso');
});

test('tambah siswa ditolak jika nama kosong atau nis sudah dipakai di kelas ini', function () {
    $this->kelas->siswa()->create(['nis' => '1001', 'nama' => 'Ani']);

    $this->post(route('kelas.siswa.store', $this->kelas), ['nis' => '1001', 'nama' => ''])
        ->assertSessionHasErrors(['nis', 'nama']);

    expect($this->kelas->siswa()->count())->toBe(1);
});

test('nis siswa yang sudah dihapus boleh dipakai lagi', function () {
    $this->kelas->siswa()->create(['nis' => '1001', 'nama' => 'Ani'])->delete();

    $this->post(route('kelas.siswa.store', $this->kelas), ['nis' => '1001', 'nama' => 'Ani Lestari'])
        ->assertSessionHasNoErrors();
});

test('hapus siswa memakai soft delete sehingga nilainya tetap tersimpan', function () {
    $siswa = $this->kelas->siswa()->create(['nama' => 'Budi']);
    $tugas = Tugas::create([
        'kelas_id' => $this->kelas->id,
        'mapel_id' => Mapel::create(['nama' => 'DPK 1'])->id,
        'jenis_penilaian_id' => JenisPenilaian::where('nama', 'Tugas')->value('id'),
        'judul' => 'Tugas 1',
        'tanggal' => '2026-11-26',
    ]);
    Nilai::create(['tugas_id' => $tugas->id, 'siswa_id' => $siswa->id, 'nilai' => 80]);

    $this->delete(route('kelas.siswa.destroy', [$this->kelas, $siswa]))
        ->assertRedirect(route('kelas.show', $this->kelas));

    expect($this->kelas->siswa()->count())->toBe(0)
        ->and($siswa->fresh()->trashed())->toBeTrue()
        ->and(Nilai::where('siswa_id', $siswa->id)->value('nilai'))->toBe(80);
});

test('siswa kelas lain tidak bisa dihapus lewat url kelas ini', function () {
    $siswaKelasLain = Kelas::factory()->create()->siswa()->create(['nama' => 'Citra']);

    $this->delete(route('kelas.siswa.destroy', [$this->kelas, $siswaKelasLain]))
        ->assertNotFound();

    expect($siswaKelasLain->fresh()->trashed())->toBeFalse();
});
