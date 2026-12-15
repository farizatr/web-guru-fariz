<?php

use App\Exports\RekapNilaiExport;
use App\Models\JenisPenilaian;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Tugas;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

new #[Title('Rekap Nilai')] class extends Component {
    #[Url(as: 'kelas')]
    public ?int $kelasId = null;

    #[Url(as: 'mapel')]
    public ?int $mapelId = null;

    #[Url]
    public string $semester = '';

    public function mount(): void
    {
        // Langsung pilih kelas & mapel pertama supaya isi dropdown dan data di server selalu sama.
        $this->kelasId ??= $this->daftarKelas->first()?->id;

        if (! $this->daftarMapel->contains('id', $this->mapelId)) {
            $this->mapelId = $this->daftarMapel->first()?->id;
        }

        if (! in_array($this->semester, ['ganjil', 'genap'], true)) {
            $this->semester = Tugas::semesterBerjalan();
        }
    }

    public function updatedKelasId(): void
    {
        unset($this->daftarMapel);
        $this->mapelId = $this->daftarMapel->first()?->id;
    }

    /** @return Collection<int, Kelas> */
    #[Computed]
    public function daftarKelas(): Collection
    {
        return Kelas::orderByDesc('tahun_ajaran')->orderBy('nama')->get();
    }

    /** @return Collection<int, Mapel> mapel yang diajarkan di kelas terpilih */
    #[Computed]
    public function daftarMapel(): Collection
    {
        return Kelas::find($this->kelasId)?->mapel()->orderBy('nama')->get() ?? new Collection;
    }

    /** @return Collection<int, Tugas> */
    #[Computed]
    public function daftarTugas(): Collection
    {
        return Kelas::find($this->kelasId)?->tugasUntukMapel($this->mapelId, $this->semester)->load('jenisPenilaian') ?? new Collection;
    }

    /** @return Collection<int, JenisPenilaian> */
    #[Computed]
    public function daftarJenis(): Collection
    {
        return JenisPenilaian::orderBy('id')->get();
    }

    /** @return Collection<int, JenisPenilaian> jenis yang ditampilkan sebagai kolom rata-rata */
    #[Computed]
    public function kolomJenis(): Collection
    {
        return JenisPenilaian::untukRekap($this->daftarTugas);
    }

    /**
     * Jenis berbobot yang belum punya kolom nilai sama sekali, penyebab nilai akhir "sementara".
     *
     * @return Collection<int, JenisPenilaian>
     */
    #[Computed]
    public function jenisBelumAda(): Collection
    {
        return $this->daftarJenis->filter(
            fn (JenisPenilaian $jenis) => $jenis->bobot > 0 && ! $this->daftarTugas->contains('jenis_penilaian_id', $jenis->id)
        );
    }

    /**
     * @return array<int, array{siswa: \App\Models\Siswa, nilai: array<int, int|null>, rataRataPerJenis: array<int, float|null>, nilaiAkhir: int|null, sementara: bool, jumlahKosong: int}>
     */
    #[Computed]
    public function rekap(): array
    {
        return Kelas::find($this->kelasId)?->rekapNilai($this->daftarTugas) ?? [];
    }

    /**
     * Unduh rekap kelas, mapel, dan semester terpilih sebagai file Excel.
     */
    public function export(): BinaryFileResponse
    {
        $kelas = Kelas::findOrFail($this->kelasId);
        $mapel = $kelas->mapel()->findOrFail($this->mapelId);
        $semester = in_array($this->semester, ['ganjil', 'genap'], true) ? $this->semester : abort(404);

        return Excel::download(
            new RekapNilaiExport($kelas, $mapel, $semester),
            'rekap-nilai-'.Str::slug("{$kelas->nama} {$mapel->nama} {$semester}").'.xlsx',
        );
    }
}; ?>

<div class="flex w-full flex-1 flex-col gap-6">
    <div>
        <flux:heading size="xl" level="1">Rekap Nilai</flux:heading>
        <flux:subheading>
            Rata-rata per jenis dan nilai akhir per siswa. Nilai "belum" tidak ikut dihitung, nilai 0 (merah) ikut dihitung.
        </flux:subheading>
    </div>

    <div class="flex flex-col gap-4 sm:flex-row sm:items-end">
        <flux:select wire:model.live="kelasId" label="Kelas">
            @foreach ($this->daftarKelas as $kelas)
                <flux:select.option :value="$kelas->id" wire:key="kelas-{{ $kelas->id }}">{{ $kelas->nama }} ({{ $kelas->tahun_ajaran }})</flux:select.option>
            @endforeach
        </flux:select>

        <flux:select wire:model.live="mapelId" label="Mapel" :disabled="$this->daftarMapel->isEmpty()">
            @foreach ($this->daftarMapel as $mapel)
                <flux:select.option :value="$mapel->id" wire:key="mapel-{{ $mapel->id }}">{{ $mapel->nama }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:select wire:model.live="semester" label="Semester">
            <flux:select.option value="ganjil">Ganjil</flux:select.option>
            <flux:select.option value="genap">Genap</flux:select.option>
        </flux:select>

        <flux:button wire:click="export" icon="arrow-down-tray" :disabled="$this->daftarMapel->isEmpty()">Export Excel</flux:button>

        @if ($this->daftarMapel->isNotEmpty())
            <flux:button :href="route('nilai.rekap.cetak', ['kelas' => $kelasId, 'mapel' => $mapelId, 'semester' => $semester])" target="_blank" icon="printer">Cetak</flux:button>
        @endif
    </div>

    @if ($kelasId)
        @php($jumlahBelumLengkap = collect($this->rekap)->where('jumlahKosong', '>', 0)->count())
        @php($totalBobot = $this->daftarJenis->sum('bobot'))

        @if ($totalBobot !== 100)
            <flux:callout variant="warning" icon="exclamation-triangle" heading="Total bobot jenis penilaian {{ $totalBobot }}%, seharusnya 100%.">
                <flux:callout.text>
                    Atur di <flux:link :href="route('nilai.jenis')" wire:navigate>halaman Jenis Penilaian</flux:link>.
                </flux:callout.text>
            </flux:callout>
        @endif

        @if ($this->daftarMapel->isEmpty())
            <flux:callout variant="warning" icon="exclamation-triangle" heading="Kelas ini belum punya mapel.">
                <flux:callout.text>
                    Atur dulu di <flux:link :href="route('kelas.show', $kelasId)" wire:navigate>halaman kelas</flux:link>.
                </flux:callout.text>
            </flux:callout>
        @elseif ($this->daftarTugas->isEmpty())
            <flux:callout icon="information-circle" heading="Belum ada kolom tugas untuk pilihan ini." />
        @else
            @if ($this->jenisBelumAda->isNotEmpty())
                <flux:callout icon="information-circle" heading="Belum ada kolom nilai untuk: {{ $this->jenisBelumAda->pluck('nama')->join(', ') }}.">
                    <flux:callout.text>Nilai akhir masih sementara, dihitung dari jenis yang sudah ada.</flux:callout.text>
                </flux:callout>
            @endif

            @if ($jumlahBelumLengkap > 0)
                <flux:callout variant="warning" icon="exclamation-triangle" heading="{{ $jumlahBelumLengkap }} siswa masih punya nilai yang belum dikumpulkan." />
            @else
                <flux:callout variant="success" icon="check-circle" heading="Semua siswa sudah lengkap nilainya." />
            @endif
        @endif

        <flux:table>
            <flux:table.columns>
                <flux:table.column>No</flux:table.column>
                <flux:table.column>Nama</flux:table.column>
                @foreach ($this->daftarTugas as $tugas)
                    <flux:table.column wire:key="kolom-{{ $tugas->id }}" align="center">
                        <div>
                            {{ $tugas->judul }}
                            <div class="text-xs font-normal text-zinc-500 dark:text-zinc-400">{{ $tugas->jenisPenilaian->nama }}</div>
                        </div>
                    </flux:table.column>
                @endforeach
                @foreach ($this->kolomJenis as $jenis)
                    <flux:table.column wire:key="jenis-{{ $jenis->id }}" align="center">
                        <div>
                            Rata-rata {{ $jenis->nama }}
                            <div class="text-xs font-normal text-zinc-500 dark:text-zinc-400">bobot {{ $jenis->bobot }}%</div>
                        </div>
                    </flux:table.column>
                @endforeach
                <flux:table.column align="center">Nilai Akhir</flux:table.column>
                <flux:table.column>Keterangan</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($this->rekap as $baris)
                    <flux:table.row wire:key="siswa-{{ $baris['siswa']->id }}">
                        <flux:table.cell>{{ $loop->iteration }}</flux:table.cell>
                        <flux:table.cell variant="strong">{{ $baris['siswa']->nama }}</flux:table.cell>
                        @foreach ($baris['nilai'] as $tugasId => $angka)
                            <flux:table.cell wire:key="nilai-{{ $baris['siswa']->id }}-{{ $tugasId }}" align="center">
                                @if ($angka === null)
                                    <flux:badge color="amber" size="sm">belum</flux:badge>
                                @elseif ($angka === 0)
                                    <span class="font-semibold text-red-600 dark:text-red-400">0</span>
                                @else
                                    {{ $angka }}
                                @endif
                            </flux:table.cell>
                        @endforeach
                        @foreach ($this->kolomJenis as $jenis)
                            @php($rataRata = $baris['rataRataPerJenis'][$jenis->id])
                            <flux:table.cell wire:key="rata-{{ $baris['siswa']->id }}-{{ $jenis->id }}" align="center">
                                @if ($rataRata === null)
                                    <flux:badge color="amber" size="sm">belum</flux:badge>
                                @else
                                    <span @class(['font-semibold text-red-600 dark:text-red-400' => $rataRata == 0])>{{ $rataRata }}</span>
                                @endif
                            </flux:table.cell>
                        @endforeach
                        <flux:table.cell align="center" variant="strong">{{ $baris['nilaiAkhir'] ?? '-' }}</flux:table.cell>
                        <flux:table.cell>
                            <div class="flex flex-wrap gap-1">
                                @if ($baris['sementara'])
                                    <flux:badge color="sky" size="sm">sementara</flux:badge>
                                @endif
                                @if ($baris['jumlahKosong'] > 0)
                                    <flux:badge color="amber" size="sm">{{ $baris['jumlahKosong'] }} belum</flux:badge>
                                @endif
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="{{ $this->daftarTugas->count() + $this->kolomJenis->count() + 4 }}" class="text-center">Kelas ini belum punya siswa.</flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    @endif
</div>
