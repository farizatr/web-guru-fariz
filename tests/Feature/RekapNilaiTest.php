<?php

use App\Exports\RekapNilaiExport;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Nilai;
use App\Models\Siswa;
use App\Models\Tugas;
use App\Models\User;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;

beforeEach(function () {
    $this->actingAs(User::factory()->create());

    $this->kelas = Kelas::factory()->create(['nama' => 'X PPLG 1']);
    $this->budi = $this->kelas->siswa()->create(['nama' => 'Budi']);
    $this->ani = $this->kelas->siswa()->create(['nama' => 'Ani']);

    $buatTugas = fn (string $judul, Mapel $mapel, int $bobot = 1) => Tugas::create([
        'kelas_id' => $this->kelas->id,
        'mapel_id' => $mapel->id,
        'judul' => $judul,
        'tanggal' => '2026-11-26',
        'bobot' => $bobot,
    ]);

    $this->dpk = Mapel::create(['nama' => 'DPK 1']);
    $this->tugas1 = $buatTugas('Tugas 1', $this->dpk);
    $this->uh1 = $buatTugas('UH 1', $this->dpk, 2);
    $this->basisData = Mapel::create(['nama' => 'Basis Data']);
    $this->tugasMapelLain = $buatTugas('Tugas BD', $this->basisData);
    $this->kelas->mapel()->attach([$this->dpk->id, $this->basisData->id]);

    Nilai::create(['tugas_id' => $this->tugas1->id, 'siswa_id' => $this->budi->id, 'nilai' => 70]);
    Nilai::create(['tugas_id' => $this->uh1->id, 'siswa_id' => $this->budi->id, 'nilai' => 85]);
    Nilai::create(['tugas_id' => $this->tugasMapelLain->id, 'siswa_id' => $this->budi->id, 'nilai' => 10]);
    Nilai::create(['tugas_id' => $this->tugas1->id, 'siswa_id' => $this->ani->id, 'nilai' => 90]);
    Nilai::create(['tugas_id' => $this->uh1->id, 'siswa_id' => $this->ani->id, 'nilai' => null]);
});

test('tamu diarahkan ke halaman login', function () {
    auth()->logout();

    $this->get(route('nilai.rekap'))->assertRedirect(route('login'));
});

test('admin bisa membuka halaman rekap', function () {
    $this->get(route('nilai.rekap', ['kelas' => $this->kelas->id]))
        ->assertOk()
        ->assertSee('Budi');
});

test('rekap menghitung rata-rata berbobot per mapel dan menandai nilai kosong', function () {
    $rekap = Livewire::test('pages::nilai.rekap')
        ->set('kelasId', $this->kelas->id)
        ->set('mapelId', $this->dpk->id)
        ->instance()
        ->rekap;

    $perSiswa = collect($rekap)->keyBy(fn ($baris) => $baris['siswa']->nama);

    // Budi: (70×1 + 85×2) / 3 = 80; nilai mapel lain tidak ikut
    expect($perSiswa['Budi']['rataRata'])->toBe(80.0)
        ->and($perSiswa['Budi']['jumlahKosong'])->toBe(0)
        // Ani: UH 1 kosong, jadi rata-rata hanya dari Tugas 1
        ->and($perSiswa['Ani']['rataRata'])->toBe(90.0)
        ->and($perSiswa['Ani']['jumlahKosong'])->toBe(1);
});

test('siswa tanpa nilai sama sekali ditandai semua kosong', function () {
    $this->kelas->siswa()->create(['nama' => 'Citra']);

    $rekap = Livewire::test('pages::nilai.rekap')
        ->set('kelasId', $this->kelas->id)
        ->set('mapelId', $this->dpk->id)
        ->instance()
        ->rekap;

    $citra = collect($rekap)->firstWhere(fn ($baris) => $baris['siswa']->nama === 'Citra');

    expect($citra['rataRata'])->toBeNull()
        ->and($citra['jumlahKosong'])->toBe(2);
});

test('tombol export mengunduh rekap kelas dan mapel terpilih', function () {
    Livewire::test('pages::nilai.rekap')
        ->set('kelasId', $this->kelas->id)
        ->set('mapelId', $this->dpk->id)
        ->call('export')
        ->assertFileDownloaded('rekap-nilai-'.Str::slug("{$this->kelas->nama} DPK 1").'.xlsx');
});

test('file excel rekap berisi nilai, rata-rata, dan keterangan nilai kosong', function () {
    $this->kelas->siswa()->create(['nis' => '0012', 'nama' => 'Citra']);
    Nilai::create(['tugas_id' => $this->tugas1->id, 'siswa_id' => Siswa::where('nama', 'Citra')->value('id'), 'nilai' => 0]);

    $file = tempnam(sys_get_temp_dir(), 'rekap');
    file_put_contents($file, Excel::raw(new RekapNilaiExport($this->kelas, $this->dpk), ExcelFormat::XLSX));
    $isi = IOFactory::load($file)->getActiveSheet()->toArray(formatData: false);
    unlink($file);

    expect($isi)->toBe([
        ['No', 'NIS', 'Nama', 'Tugas 1', 'UH 1', 'Rata-rata', 'Keterangan'],
        [1, null, 'Ani', 90, null, 90.0, '1 nilai kosong'],
        [2, null, 'Budi', 70, 85, 80.0, null],
        [3, '0012', 'Citra', 0, null, 0.0, '1 nilai kosong'],
    ]);
});

test('kelas pertama dan mapel pertamanya langsung terpilih saat halaman dibuka', function () {
    $kelasLain = Kelas::factory()->create(['nama' => 'XII PPLG 1']);
    $metamesta = Mapel::create(['nama' => 'Metamesta']);
    $kelasLain->mapel()->attach($metamesta);

    $komponen = Livewire::test('pages::nilai.rekap')
        ->assertSet('kelasId', $this->kelas->id)
        ->assertSet('mapelId', $this->basisData->id);

    // Pindah kelas: pilihan mapel ikut diganti ke mapel kelas itu saja
    $komponen->set('kelasId', $kelasLain->id)->assertSet('mapelId', $metamesta->id);
    expect($komponen->instance()->daftarMapel->pluck('nama')->all())->toBe(['Metamesta']);
});
