<?php

use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Nilai;
use App\Models\Tugas;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create());

    $this->kelas = Kelas::factory()->create(['nama' => 'X PPLG 1']);
    $this->budi = $this->kelas->siswa()->create(['nama' => 'Budi']);
    $this->ani = $this->kelas->siswa()->create(['nama' => 'Ani']);
    $this->dpk = Mapel::create(['nama' => 'DPK 1']);
    $this->kelas->mapel()->attach($this->dpk);
    $this->tugas = Tugas::create([
        'kelas_id' => $this->kelas->id,
        'mapel_id' => $this->dpk->id,
        'judul' => 'Tugas 1',
        'tanggal' => '2026-11-26',
    ]);
});

test('tamu diarahkan ke halaman login', function () {
    auth()->logout();

    $this->get(route('nilai.input'))->assertRedirect(route('login'));
});

test('admin bisa membuka halaman input nilai', function () {
    $this->get(route('nilai.input', ['kelas' => $this->kelas->id, 'tugas' => $this->tugas->id]))
        ->assertOk()
        ->assertSee('Budi');
});

test('kelas pertama dan mapelnya langsung terpilih saat halaman dibuka', function () {
    Livewire::test('pages::nilai.input')
        ->assertSet('kelasId', $this->kelas->id)
        ->assertSet('mapelBaruId', $this->dpk->id)
        ->set('judulBaru', 'UH 1')
        ->call('buatTugas')
        ->assertHasNoErrors();

    $tugasBaru = Tugas::where('judul', 'UH 1')->firstOrFail();

    expect($tugasBaru->kelas_id)->toBe($this->kelas->id)
        ->and($tugasBaru->mapel_id)->toBe($this->dpk->id);
});

test('pilihan mapel hanya berisi mapel kelas terpilih', function () {
    $basisData = Mapel::create(['nama' => 'KK 1 Basis Data']);
    $kelasXi = Kelas::factory()->create(['nama' => 'XI PPLG 1']);
    $kelasXi->mapel()->attach($basisData);

    $komponen = Livewire::test('pages::nilai.input')
        ->set('kelasId', $kelasXi->id)
        ->assertSet('mapelBaruId', $basisData->id);

    expect($komponen->instance()->daftarMapel->pluck('nama')->all())->toBe(['KK 1 Basis Data']);
});

test('tugas baru ditolak jika mapel tidak diajarkan di kelas itu', function () {
    $mapelLain = Mapel::create(['nama' => 'Metamesta']);

    Livewire::test('pages::nilai.input')
        ->set('kelasId', $this->kelas->id)
        ->set('judulBaru', 'UH 1')
        ->set('mapelBaruId', $mapelLain->id)
        ->call('buatTugas')
        ->assertHasErrors('mapelBaruId');

    expect(Tugas::where('judul', 'UH 1')->exists())->toBeFalse();
});

test('simpan nilai membuat dan memperbarui nilai semua siswa sekaligus', function () {
    Nilai::create(['tugas_id' => $this->tugas->id, 'siswa_id' => $this->ani->id, 'nilai' => 60]);

    $siswaKelasLain = Kelas::factory()->create()->siswa()->create(['nama' => 'Penyusup']);

    Livewire::test('pages::nilai.input')
        ->set('kelasId', $this->kelas->id)
        ->set('tugasId', $this->tugas->id)
        ->assertSet("nilai.{$this->ani->id}", 60)
        ->set("nilai.{$this->budi->id}", '85')
        ->set("nilai.{$this->ani->id}", '')
        ->set("nilai.{$siswaKelasLain->id}", '100')
        ->call('simpan')
        ->assertHasNoErrors();

    expect($this->tugas->nilai()->pluck('nilai', 'siswa_id')->all())
        ->toBe([$this->budi->id => 85, $this->ani->id => null]);
});

test('nilai di luar 0-100 ditolak', function () {
    Livewire::test('pages::nilai.input')
        ->set('kelasId', $this->kelas->id)
        ->set('tugasId', $this->tugas->id)
        ->set("nilai.{$this->budi->id}", '101')
        ->call('simpan')
        ->assertHasErrors("nilai.{$this->budi->id}");

    expect(Nilai::count())->toBe(0);
});
