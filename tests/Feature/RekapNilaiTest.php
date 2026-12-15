<?php

use App\Exports\RekapNilaiExport;
use App\Models\JenisPenilaian;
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

/**
 * Ambil rekap dari halaman Rekap Nilai, dikelompokkan per nama siswa.
 *
 * @return array<string, array<string, mixed>>
 */
function rekapPerNama(Kelas $kelas, Mapel $mapel, string $semester = 'ganjil'): array
{
    $rekap = Livewire::test('pages::nilai.rekap')
        ->set('kelasId', $kelas->id)
        ->set('mapelId', $mapel->id)
        ->set('semester', $semester)
        ->instance()
        ->rekap;

    return collect($rekap)->keyBy(fn ($baris) => $baris['siswa']->nama)->all();
}

beforeEach(function () {
    $this->actingAs(User::factory()->create());

    // Bobot jenis: Tugas 30%, Ulangan Harian 30%, UTS 20%, UAS 20%
    $this->jenis = JenisPenilaian::pluck('id', 'nama');
    foreach (['Tugas' => 30, 'Ulangan Harian' => 30, 'UTS' => 20, 'UAS' => 20] as $nama => $bobot) {
        JenisPenilaian::where('nama', $nama)->update(['bobot' => $bobot]);
    }

    $this->kelas = Kelas::factory()->create(['nama' => 'X PPLG 1']);
    $this->budi = $this->kelas->siswa()->create(['nama' => 'Budi']);
    $this->ani = $this->kelas->siswa()->create(['nama' => 'Ani']);

    $this->buatTugas = fn (string $judul, Mapel $mapel, string $jenis = 'Tugas', int $bobot = 1, string $semester = 'ganjil') => Tugas::create([
        'kelas_id' => $this->kelas->id,
        'mapel_id' => $mapel->id,
        'jenis_penilaian_id' => $this->jenis[$jenis],
        'semester' => $semester,
        'judul' => $judul,
        'tanggal' => '2026-11-26',
        'bobot' => $bobot,
    ]);

    $this->dpk = Mapel::create(['nama' => 'DPK 1']);
    $this->tugas1 = ($this->buatTugas)('Tugas 1', $this->dpk);
    $this->uh1 = ($this->buatTugas)('UH 1', $this->dpk, 'Ulangan Harian', 2);
    $this->basisData = Mapel::create(['nama' => 'Basis Data']);
    $this->tugasMapelLain = ($this->buatTugas)('Tugas BD', $this->basisData);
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
    $this->get(route('nilai.rekap', ['kelas' => $this->kelas->id, 'mapel' => $this->dpk->id, 'semester' => 'ganjil']))
        ->assertOk()
        ->assertSee('Budi')
        ->assertSee('sementara')
        ->assertSee('belum');
});

test('nilai akhir adalah rata-rata berbobot dari rata-rata per jenis', function () {
    $tugas2 = ($this->buatTugas)('Tugas 2', $this->dpk, 'Tugas', 3);
    $uts = ($this->buatTugas)('UTS', $this->dpk, 'UTS');
    $uas = ($this->buatTugas)('UAS', $this->dpk, 'UAS');
    Nilai::create(['tugas_id' => $tugas2->id, 'siswa_id' => $this->budi->id, 'nilai' => 90]);
    Nilai::create(['tugas_id' => $uts->id, 'siswa_id' => $this->budi->id, 'nilai' => 60]);
    Nilai::create(['tugas_id' => $uas->id, 'siswa_id' => $this->budi->id, 'nilai' => 80]);

    $budi = rekapPerNama($this->kelas, $this->dpk)['Budi'];

    // Tugas: (70×1 + 90×3) / 4 = 85 (bobot tugas dipakai di dalam jenis)
    expect($budi['rataRataPerJenis'])->toBe([
        $this->jenis['Tugas'] => 85.0,
        $this->jenis['Ulangan Harian'] => 85.0,
        $this->jenis['UTS'] => 60.0,
        $this->jenis['UAS'] => 80.0,
    ])
        // 85×30% + 85×30% + 60×20% + 80×20% = 79; nilai mapel lain tidak ikut
        ->and($budi['nilaiAkhir'])->toBe(79)
        ->and($budi['sementara'])->toBeFalse();
});

test('nilai akhir sementara dihitung dari jenis yang sudah ada kalau ada jenis tanpa kolom nilai', function () {
    $budi = rekapPerNama($this->kelas, $this->dpk)['Budi'];

    // UTS dan UAS belum ada: (70×30 + 85×30) / 60 = 77,5 dibulatkan 78
    expect($budi['rataRataPerJenis'][$this->jenis['UTS']])->toBeNull()
        ->and($budi['nilaiAkhir'])->toBe(78)
        ->and($budi['sementara'])->toBeTrue();
});

test('nilai kosong tidak dihitung sedangkan nilai 0 dihitung', function () {
    $tugas2 = ($this->buatTugas)('Tugas 2', $this->dpk);
    $citra = $this->kelas->siswa()->create(['nama' => 'Citra']);
    Nilai::create(['tugas_id' => $tugas2->id, 'siswa_id' => $this->budi->id, 'nilai' => null]);
    Nilai::create(['tugas_id' => $this->tugas1->id, 'siswa_id' => $citra->id, 'nilai' => 70]);
    Nilai::create(['tugas_id' => $tugas2->id, 'siswa_id' => $citra->id, 'nilai' => 0]);
    Nilai::create(['tugas_id' => $this->uh1->id, 'siswa_id' => $citra->id, 'nilai' => 85]);

    $rekap = rekapPerNama($this->kelas, $this->dpk);

    // Budi: Tugas 2 kosong, rata-rata Tugas hanya dari Tugas 1 = 70
    expect($rekap['Budi']['rataRataPerJenis'][$this->jenis['Tugas']])->toBe(70.0)
        ->and($rekap['Budi']['jumlahKosong'])->toBe(1)
        // Citra: Tugas 2 bernilai 0, rata-rata Tugas = (70 + 0) / 2 = 35
        ->and($rekap['Citra']['rataRataPerJenis'][$this->jenis['Tugas']])->toBe(35.0)
        ->and($rekap['Citra']['jumlahKosong'])->toBe(0)
        // Ani: UH 1 kosong, nilai akhir hanya dari Tugas = 90
        ->and($rekap['Ani']['rataRataPerJenis'][$this->jenis['Ulangan Harian']])->toBeNull()
        ->and($rekap['Ani']['nilaiAkhir'])->toBe(90);
});

test('rekap hanya berisi tugas semester terpilih', function () {
    $tugasGenap = ($this->buatTugas)('Tugas Genap', $this->dpk, 'Tugas', 1, 'genap');
    Nilai::create(['tugas_id' => $tugasGenap->id, 'siswa_id' => $this->budi->id, 'nilai' => 40]);

    expect(rekapPerNama($this->kelas, $this->dpk, 'ganjil')['Budi']['nilaiAkhir'])->toBe(78)
        ->and(rekapPerNama($this->kelas, $this->dpk, 'genap')['Budi']['nilai'])->toBe([$tugasGenap->id => 40])
        ->and(rekapPerNama($this->kelas, $this->dpk, 'genap')['Budi']['nilaiAkhir'])->toBe(40);
});

test('siswa tanpa nilai sama sekali ditandai semua kosong', function () {
    $this->kelas->siswa()->create(['nama' => 'Citra']);

    $citra = rekapPerNama($this->kelas, $this->dpk)['Citra'];

    expect($citra['nilaiAkhir'])->toBeNull()
        ->and($citra['sementara'])->toBeFalse()
        ->and($citra['jumlahKosong'])->toBe(2);
});

test('tombol export mengunduh rekap kelas, mapel, dan semester terpilih', function () {
    Livewire::test('pages::nilai.rekap')
        ->set('kelasId', $this->kelas->id)
        ->set('mapelId', $this->dpk->id)
        ->set('semester', 'ganjil')
        ->call('export')
        ->assertFileDownloaded('rekap-nilai-'.Str::slug("{$this->kelas->nama} DPK 1 ganjil").'.xlsx');
});

test('file excel rekap berisi nilai, rata-rata per jenis, nilai akhir, dan keterangan', function () {
    // UAS berbobot 0% dan belum punya kolom nilai, jadi kolom rata-ratanya tidak ditampilkan.
    JenisPenilaian::where('nama', 'UAS')->update(['bobot' => 0]);
    $this->kelas->siswa()->create(['nis' => '0012', 'nama' => 'Citra']);
    Nilai::create(['tugas_id' => $this->tugas1->id, 'siswa_id' => Siswa::where('nama', 'Citra')->value('id'), 'nilai' => 0]);

    $file = tempnam(sys_get_temp_dir(), 'rekap');
    file_put_contents($file, Excel::raw(new RekapNilaiExport($this->kelas, $this->dpk, 'ganjil'), ExcelFormat::XLSX));
    $isi = IOFactory::load($file)->getActiveSheet()->toArray(formatData: false);
    unlink($file);

    expect($isi)->toBe([
        ['No', 'NIS', 'Nama', 'Tugas 1', 'UH 1', 'Rata-rata Tugas (30%)', 'Rata-rata Ulangan Harian (30%)', 'Rata-rata UTS (20%)', 'Nilai Akhir', 'Keterangan'],
        [1, null, 'Ani', 90, null, 90.0, null, null, 90, 'sementara, 1 nilai kosong'],
        [2, null, 'Budi', 70, 85, 70.0, 85.0, null, 78, 'sementara'],
        [3, '0012', 'Citra', 0, null, 0.0, null, null, 0, 'sementara, 1 nilai kosong'],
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

test('tamu tidak bisa membuka halaman cetak rekap', function () {
    auth()->logout();

    $this->get(route('nilai.rekap.cetak', ['kelas' => $this->kelas->id, 'mapel' => $this->dpk->id, 'semester' => 'ganjil']))
        ->assertRedirect(route('login'));
});

test('halaman cetak berisi data kelas, mapel, dan semester terpilih saja', function () {
    ($this->buatTugas)('Tugas Genap', $this->dpk, semester: 'genap');

    $this->get(route('nilai.rekap.cetak', ['kelas' => $this->kelas->id, 'mapel' => $this->dpk->id, 'semester' => 'ganjil']))
        ->assertOk()
        ->assertSee('<title>Rekap_Nilai_X_PPLG_1_DPK_1_Ganjil</title>', false)
        ->assertSeeInOrder(['Mata Pelajaran', 'DPK 1', 'Kelas', 'X PPLG 1', 'Jumlah Siswa', '2'])
        ->assertSeeInOrder(['Tugas 1', 'UH 1', 'Ani', 'Budi'])
        ->assertDontSee('Tugas BD')
        ->assertDontSee('Tugas Genap');
});

test('halaman cetak menolak mapel yang tidak diajarkan di kelas itu', function () {
    $mapelLain = Mapel::create(['nama' => 'Metamesta']);

    $this->get(route('nilai.rekap.cetak', ['kelas' => $this->kelas->id, 'mapel' => $mapelLain->id, 'semester' => 'ganjil']))
        ->assertNotFound();
});

test('halaman cetak menampilkan nilai kosong sebagai strip, nilai 0 sebagai 0, dan menandai nilai akhir sementara', function () {
    $this->travelTo('2026-08-17');
    Nilai::where('tugas_id', $this->tugas1->id)->where('siswa_id', $this->budi->id)->update(['nilai' => 0]);

    $html = $this->get(route('nilai.rekap.cetak', ['kelas' => $this->kelas->id, 'mapel' => $this->dpk->id, 'semester' => 'ganjil']))
        ->assertOk()
        ->getContent();
    $selBaris = function (string $nama) use ($html): array {
        preg_match_all('/<td[^>]*>(.*?)<\/td>/s', Str::betweenFirst($html, ">{$nama}</td>", '</tr>'), $sel);

        return array_map(fn (string $isi) => trim(strip_tags($isi)), $sel[1]);
    };

    // Kolom: Tugas 1, UH 1, rata-rata Tugas, Ulangan Harian, UTS, UAS, Nilai Akhir
    expect($selBaris('Ani'))->toBe(['90', '-', '90', '-', '-', '-', '90*'])
        // (0×30 + 85×30) / 60 = 42,5 dibulatkan 43
        ->and($selBaris('Budi'))->toBe(['0', '85', '0', '85', '-', '-', '43*'])
        ->and($html)->toContain('* Nilai akhir sementara')
        ->toContain('Pemalang, 17 Agustus 2026');
});

test('guru pengampu di halaman cetak memakai nama lengkap dari identitas, cadangannya nama akun', function (?string $namaLengkap, string $yangTampil) {
    auth()->user()->update(['name' => 'fariz', 'nama_lengkap' => $namaLengkap]);

    $html = $this->get(route('nilai.rekap.cetak', ['kelas' => $this->kelas->id, 'mapel' => $this->dpk->id, 'semester' => 'ganjil']))
        ->assertOk()
        ->assertSee('id="guru-pengampu" value="'.$yangTampil.'"', false)
        ->getContent();

    // Kotak info dan blok tanda tangan
    expect(substr_count($html, "data-guru-pengampu>{$yangTampil}<"))->toBe(2);
})->with([
    'identitas sudah diisi' => ['Budi Santoso, S.Kom.', 'Budi Santoso, S.Kom.'],
    'identitas belum diisi' => [null, 'fariz'],
]);

test('nip guru di halaman cetak terisi dari identitas, kosong tampil titik-titik', function (?string $nip, string $nilaiIsian, string $yangTampil) {
    auth()->user()->update(['nip' => $nip]);

    $this->get(route('nilai.rekap.cetak', ['kelas' => $this->kelas->id, 'mapel' => $this->dpk->id, 'semester' => 'ganjil']))
        ->assertOk()
        ->assertSee('id="nip-guru" class="pendek" value="'.$nilaiIsian.'"', false)
        ->assertSee("NIP. <span data-nip-guru>{$yangTampil}</span>", false);
})->with([
    'identitas sudah diisi' => ['198001012005011001', '198001012005011001', '198001012005011001'],
    'identitas belum diisi' => [null, '', '..............................'],
]);
