<?php

use App\Exports\RekapNilaiExport;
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

    public function mount(): void
    {
        // Langsung pilih kelas & mapel pertama supaya isi dropdown dan data di server selalu sama.
        $this->kelasId ??= $this->daftarKelas->first()?->id;

        if (! $this->daftarMapel->contains('id', $this->mapelId)) {
            $this->mapelId = $this->daftarMapel->first()?->id;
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
        return Kelas::find($this->kelasId)?->tugasUntukMapel($this->mapelId) ?? new Collection;
    }

    /**
     * @return array<int, array{siswa: \App\Models\Siswa, nilai: array<int, int|null>, rataRata: float|null, jumlahKosong: int}>
     */
    #[Computed]
    public function rekap(): array
    {
        return Kelas::find($this->kelasId)?->rekapNilai($this->daftarTugas) ?? [];
    }

    /**
     * Unduh rekap kelas & mapel terpilih sebagai file Excel.
     */
    public function export(): BinaryFileResponse
    {
        $kelas = Kelas::findOrFail($this->kelasId);
        $mapel = $kelas->mapel()->findOrFail($this->mapelId);

        return Excel::download(
            new RekapNilaiExport($kelas, $mapel),
            'rekap-nilai-'.Str::slug("{$kelas->nama} {$mapel->nama}").'.xlsx',
        );
    }
}; ?>

<div class="flex w-full flex-1 flex-col gap-6">
    <div>
        <flux:heading size="xl" level="1">Rekap Nilai</flux:heading>
        <flux:subheading>Rata-rata per siswa. Nilai yang belum diisi ditandai merah dan tidak ikut dihitung.</flux:subheading>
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

        <flux:button wire:click="export" icon="arrow-down-tray" :disabled="$this->daftarMapel->isEmpty()">Export Excel</flux:button>
    </div>

    @if ($kelasId)
        @php($jumlahBelumLengkap = collect($this->rekap)->where('jumlahKosong', '>', 0)->count())

        @if ($this->daftarMapel->isEmpty())
            <flux:callout variant="warning" icon="exclamation-triangle" heading="Kelas ini belum punya mapel.">
                <flux:callout.text>
                    Atur dulu di <flux:link :href="route('kelas.show', $kelasId)" wire:navigate>halaman kelas</flux:link>.
                </flux:callout.text>
            </flux:callout>
        @elseif ($this->daftarTugas->isEmpty())
            <flux:callout icon="information-circle" heading="Belum ada kolom tugas untuk pilihan ini." />
        @elseif ($jumlahBelumLengkap > 0)
            <flux:callout variant="warning" icon="exclamation-triangle" heading="{{ $jumlahBelumLengkap }} siswa belum lengkap nilainya." />
        @else
            <flux:callout variant="success" icon="check-circle" heading="Semua siswa sudah lengkap nilainya." />
        @endif

        <flux:table>
            <flux:table.columns>
                <flux:table.column>No</flux:table.column>
                <flux:table.column>Nama</flux:table.column>
                @foreach ($this->daftarTugas as $tugas)
                    <flux:table.column wire:key="kolom-{{ $tugas->id }}" align="center">{{ $tugas->judul }}</flux:table.column>
                @endforeach
                <flux:table.column align="center">Rata-rata</flux:table.column>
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
                                    <flux:badge color="red" size="sm">kosong</flux:badge>
                                @else
                                    {{ $angka }}
                                @endif
                            </flux:table.cell>
                        @endforeach
                        <flux:table.cell align="center" variant="strong">{{ $baris['rataRata'] ?? '-' }}</flux:table.cell>
                        <flux:table.cell>
                            @if ($baris['jumlahKosong'] > 0)
                                <flux:badge color="red" size="sm">{{ $baris['jumlahKosong'] }} nilai kosong</flux:badge>
                            @endif
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="{{ $this->daftarTugas->count() + 4 }}" class="text-center">Kelas ini belum punya siswa.</flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    @endif
</div>
