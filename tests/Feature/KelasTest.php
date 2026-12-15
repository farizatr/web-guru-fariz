<?php

use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\User;
use Illuminate\Http\UploadedFile;

test('tamu diarahkan ke halaman login', function () {
    $this->get(route('kelas.index'))->assertRedirect(route('login'));
});

test('admin bisa melihat daftar kelas', function () {
    $kelas = Kelas::factory()->create(['nama' => 'XI PPLG 1']);

    $this->actingAs(User::factory()->create())
        ->get(route('kelas.index'))
        ->assertOk()
        ->assertSee($kelas->nama)
        ->assertSee('href="'.route('kelas.show', $kelas).'"', false);
});

test('admin bisa menambah kelas', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('kelas.store'), ['nama' => 'XI PPLG 2', 'tahun_ajaran' => '2026/2027'])
        ->assertRedirect(route('kelas.index'));

    expect(Kelas::where('nama', 'XI PPLG 2')->where('tahun_ajaran', '2026/2027')->exists())->toBeTrue();
});

test('tambah kelas gagal jika data tidak valid', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('kelas.store'), ['nama' => '', 'tahun_ajaran' => '2026'])
        ->assertSessionHasErrors(['nama', 'tahun_ajaran']);

    expect(Kelas::count())->toBe(0);
});

test('admin bisa melihat detail kelas beserta siswanya', function () {
    $kelas = Kelas::factory()->create();
    $kelas->siswa()->create(['nis' => '1001', 'nama' => 'Budi Santoso']);

    $this->actingAs(User::factory()->create())
        ->get(route('kelas.show', $kelas))
        ->assertOk()
        ->assertSee('Budi Santoso');
});

test('admin bisa import siswa dari file excel tanpa membuat data dobel', function () {
    $kelas = Kelas::factory()->create();
    $kelas->siswa()->create(['nis' => '1001', 'nama' => 'Budi Salah Ketik']);

    $file = UploadedFile::fake()->createWithContent(
        'siswa.csv',
        "NIS,Nama\n1001,Budi Santoso\n,Ani Lestari\n1003,\n",
    );

    $this->actingAs(User::factory()->create())
        ->post(route('kelas.import-siswa', $kelas), ['file' => $file])
        ->assertRedirect(route('kelas.show', $kelas))
        ->assertSessionHas('status', '2 siswa berhasil diimport.');

    expect($kelas->siswa()->orderBy('nama')->pluck('nama', 'nis')->all())
        ->toBe(['' => 'Ani Lestari', '1001' => 'Budi Santoso']);
});

test('admin bisa mengatur mapel kelas sekaligus menambah mapel baru', function () {
    $kelas = Kelas::factory()->create();
    $dpk = Mapel::create(['nama' => 'DPK 1']);
    $mapelLama = Mapel::create(['nama' => 'Mapel Lama']);
    $kelas->mapel()->attach($mapelLama);

    $this->actingAs(User::factory()->create())
        ->put(route('kelas.update-mapel', $kelas), ['mapel_ids' => [$dpk->id], 'mapel_baru' => 'Metamesta'])
        ->assertRedirect(route('kelas.show', $kelas));

    expect($kelas->mapel()->orderBy('nama')->pluck('nama')->all())->toBe(['DPK 1', 'Metamesta']);
});

test('admin bisa mengunduh template excel siswa', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('kelas.template-siswa'))
        ->assertOk()
        ->assertDownload('template-siswa.xlsx');
});

test('import siswa menolak file selain excel', function () {
    $kelas = Kelas::factory()->create();

    $this->actingAs(User::factory()->create())
        ->post(route('kelas.import-siswa', $kelas), ['file' => UploadedFile::fake()->create('foto.jpg')])
        ->assertSessionHasErrors('file');

    expect($kelas->siswa()->count())->toBe(0);
});
