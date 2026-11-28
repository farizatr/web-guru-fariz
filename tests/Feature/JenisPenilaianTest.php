<?php

use App\Models\JenisPenilaian;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Tugas;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

test('tamu diarahkan ke halaman login', function () {
    auth()->logout();

    $this->get(route('nilai.jenis'))->assertRedirect(route('login'));
});

test('data awal berisi empat jenis dengan bobot 0', function () {
    expect(JenisPenilaian::orderBy('id')->pluck('bobot', 'nama')->all())
        ->toBe(['Tugas' => 0, 'Ulangan Harian' => 0, 'UTS' => 0, 'UAS' => 0]);
});

test('peringatan muncul selama total bobot belum 100%', function () {
    $this->get(route('nilai.jenis'))->assertOk()->assertSee('Total bobot saat ini 0%');

    $komponen = Livewire::test('pages::nilai.jenis');
    foreach ([20, 20, 30, 30] as $urutan => $bobot) {
        $id = JenisPenilaian::orderBy('id')->skip($urutan)->value('id');
        $komponen->set("form.{$id}.bobot", $bobot);
    }

    $komponen->call('simpan')
        ->assertHasNoErrors()
        ->assertDontSee('Total bobot saat ini');

    expect(JenisPenilaian::where('nama', 'UAS')->value('bobot'))->toBe(30);
});

test('bobot di luar 0-100 dan nama ganda ditolak', function () {
    $tugas = JenisPenilaian::where('nama', 'Tugas')->first();
    $uts = JenisPenilaian::where('nama', 'UTS')->first();

    Livewire::test('pages::nilai.jenis')
        ->set("form.{$tugas->id}.bobot", 101)
        ->set("form.{$uts->id}.nama", 'tugas')
        ->call('simpan')
        ->assertHasErrors(["form.{$tugas->id}.bobot", "form.{$uts->id}.nama"]);

    expect($tugas->fresh()->bobot)->toBe(0)
        ->and($uts->fresh()->nama)->toBe('UTS');
});

test('isian yang belum disimpan tidak hilang saat menambah atau menghapus jenis', function () {
    $tugas = JenisPenilaian::where('nama', 'Tugas')->first();
    $uas = JenisPenilaian::where('nama', 'UAS')->first();

    Livewire::test('pages::nilai.jenis')
        ->set("form.{$tugas->id}.bobot", 30)
        ->set('namaBaru', 'Praktik')
        ->call('tambah')
        ->assertSet("form.{$tugas->id}.bobot", 30)
        ->call('hapus', $uas->id)
        ->assertSet("form.{$tugas->id}.bobot", 30);
});

test('jenis yang masih dipakai kolom nilai tidak bisa dihapus, termasuk kolom yang sudah dihapus', function () {
    $uts = JenisPenilaian::where('nama', 'UTS')->first();
    Tugas::create([
        'kelas_id' => Kelas::factory()->create()->id,
        'mapel_id' => Mapel::create(['nama' => 'DPK 1'])->id,
        'jenis_penilaian_id' => $uts->id,
        'judul' => 'UTS',
        'tanggal' => '2026-11-26',
    ])->delete();

    Livewire::test('pages::nilai.jenis')
        ->call('hapus', $uts->id)
        ->assertSet("form.{$uts->id}.nama", 'UTS');

    expect($uts->fresh())->not->toBeNull();
});

test('admin bisa menambah dan menghapus jenis', function () {
    Livewire::test('pages::nilai.jenis')
        ->set('namaBaru', 'Praktik')
        ->set('bobotBaru', 10)
        ->call('tambah')
        ->assertHasNoErrors();

    $praktik = JenisPenilaian::where('nama', 'Praktik')->firstOrFail();
    expect($praktik->bobot)->toBe(10);

    Livewire::test('pages::nilai.jenis')->call('hapus', $praktik->id);

    expect(JenisPenilaian::find($praktik->id))->toBeNull();
});
