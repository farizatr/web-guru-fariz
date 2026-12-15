<?php

use App\Models\JenisPenilaian;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Nilai;
use App\Models\Tugas;
use App\Models\User;
use Livewire\Livewire;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

describe('angka di kartu dan panel', function () {
    beforeEach(function () {
        // 28 November 2026: tahun ajaran 2026/2027, semester ganjil
        $this->travelTo('2026-11-28');
        $this->actingAs(User::factory()->create());

        $this->mapel = Mapel::create(['nama' => 'DPK 1']);
        $this->buatTugas = fn (Kelas $kelas, string $judul, string $semester = 'ganjil', string $tanggal = '2026-11-20') => Tugas::create([
            'kelas_id' => $kelas->id,
            'mapel_id' => $this->mapel->id,
            'jenis_penilaian_id' => JenisPenilaian::where('nama', 'Tugas')->value('id'),
            'semester' => $semester,
            'judul' => $judul,
            'tanggal' => $tanggal,
        ]);
    });

    test('kartu menghitung kelas, siswa, kolom, dan nilai kosong semester berjalan', function () {
        $kelasA = Kelas::factory()->create(['nama' => 'X PPLG 1', 'tahun_ajaran' => '2026/2027']);
        $budi = $kelasA->siswa()->create(['nama' => 'Budi']);
        $ani = $kelasA->siswa()->create(['nama' => 'Ani']);
        $citra = $kelasA->siswa()->create(['nama' => 'Citra']);
        $citra->delete();

        $kelasB = Kelas::factory()->create(['nama' => 'X PPLG 2', 'tahun_ajaran' => '2026/2027']);
        $dodi = $kelasB->siswa()->create(['nama' => 'Dodi']);

        // Kelas tahun lalu tidak ikut dihitung
        $kelasLama = Kelas::factory()->create(['nama' => 'X PPLG 1', 'tahun_ajaran' => '2025/2026']);
        $kelasLama->siswa()->create(['nama' => 'Eko']);
        ($this->buatTugas)($kelasLama, 'Tugas Lama');

        // A1: Budi 0 (sudah dinilai), Ani null (kosong), Citra sudah dihapus (diabaikan) -> 1 kosong
        $a1 = ($this->buatTugas)($kelasA, 'A1');
        Nilai::create(['tugas_id' => $a1->id, 'siswa_id' => $budi->id, 'nilai' => 0]);
        Nilai::create(['tugas_id' => $a1->id, 'siswa_id' => $ani->id, 'nilai' => null]);
        Nilai::create(['tugas_id' => $a1->id, 'siswa_id' => $citra->id, 'nilai' => 90]);

        // A2: belum ada nilai sama sekali -> 2 kosong
        ($this->buatTugas)($kelasA, 'A2');

        // B1: Dodi 80 -> 0 kosong
        $b1 = ($this->buatTugas)($kelasB, 'B1');
        Nilai::create(['tugas_id' => $b1->id, 'siswa_id' => $dodi->id, 'nilai' => 80]);

        // Tidak ikut: semester genap dan kolom yang sudah dihapus
        ($this->buatTugas)($kelasA, 'Genap', 'genap');
        ($this->buatTugas)($kelasA, 'Terhapus')->delete();

        $dashboard = Livewire::test('pages::dashboard')->instance();

        expect($dashboard->kelasAktif->count())->toBe(2)
            ->and($dashboard->kelasAktif->sum('siswa_count'))->toBe(3)
            ->and($dashboard->tugasSemesterIni->pluck('judul')->sort()->values()->all())->toBe(['A1', 'A2', 'B1'])
            ->and($dashboard->jumlahKosong)->toBe(3)
            // Panel: A1 sudah dinilai 1 dari 2 siswa (nilai 0 dihitung, null tidak)
            ->and($dashboard->tugasTerbaru->firstWhere('judul', 'A1')->jumlah_dinilai)->toBe(1)
            ->and($dashboard->tugasTerbaru->firstWhere('judul', 'A1')->kelas->siswa_count)->toBe(2);
    });

    test('panel menampilkan 10 kolom terbaru dengan tombol isi nilai', function () {
        $kelas = Kelas::factory()->create(['tahun_ajaran' => '2026/2027']);
        foreach (range(1, 11) as $hari) {
            ($this->buatTugas)($kelas, "Tugas {$hari}", 'ganjil', "2026-11-{$hari}");
        }
        $terbaru = Tugas::where('judul', 'Tugas 11')->first();

        $komponen = Livewire::test('pages::dashboard')
            ->assertSee(route('nilai.input', ['kelas' => $kelas->id, 'tugas' => $terbaru->id]));

        // Yang paling lama (Tugas 1) tidak ikut
        expect($komponen->instance()->tugasTerbaru->pluck('judul')->all())
            ->toHaveCount(10)
            ->toContain('Tugas 11')
            ->not->toContain('Tugas 1');
    });

    test('pesan dan tombol buat kolom muncul kalau belum ada kolom nilai', function () {
        $this->get(route('dashboard'))
            ->assertSee('Belum ada kolom nilai.')
            ->assertSee('Buat kolom nilai');
    });
});
