<?php

use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Nilai;
use App\Models\Tugas;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Title('Input Nilai')] class extends Component {
    #[Url(as: 'kelas')]
    public ?int $kelasId = null;

    #[Url(as: 'tugas')]
    public ?int $tugasId = null;

    /** @var array<int, int|string|null> nilai per siswa, kuncinya id siswa */
    public array $nilai = [];

    public string $judulBaru = '';

    public ?int $mapelBaruId = null;

    public string $tanggalBaru = '';

    public function mount(): void
    {
        // Langsung pilih kelas pertama supaya isi dropdown dan data di server selalu sama.
        $this->kelasId ??= $this->daftarKelas->first()?->id;
        $this->mapelBaruId = $this->daftarMapel->first()?->id;
        $this->tanggalBaru = today()->toDateString();
        $this->muatNilai();
    }

    public function updatedKelasId(): void
    {
        $this->tugasId = null;
        $this->nilai = [];
        unset($this->daftarMapel);
        $this->mapelBaruId = $this->daftarMapel->first()?->id;
    }

    public function updatedTugasId(): void
    {
        $this->muatNilai();
    }

    /**
     * Ambil nilai yang sudah tersimpan untuk tugas terpilih ke dalam form.
     */
    public function muatNilai(): void
    {
        $this->resetValidation();
        $this->nilai = $this->tugas
            ? $this->tugas->nilai()->pluck('nilai', 'siswa_id')->all()
            : [];
    }

    /**
     * Buat kolom tugas baru (misal "UH 1") di kelas terpilih, lalu langsung dipilih.
     */
    public function buatTugas(): void
    {
        $data = $this->validate([
            'kelasId' => ['required', 'exists:kelas,id'],
            'judulBaru' => ['required', 'string', 'max:50'],
            // Mapel harus salah satu mapel yang diajarkan di kelas ini.
            'mapelBaruId' => ['required', Rule::exists('kelas_mapel', 'mapel_id')->where('kelas_id', $this->kelasId)],
            'tanggalBaru' => ['required', 'date'],
        ], attributes: [
            'judulBaru' => 'judul tugas',
            'mapelBaruId' => 'mapel',
            'tanggalBaru' => 'tanggal',
        ]);

        $tugas = Tugas::create([
            'kelas_id' => $data['kelasId'],
            'mapel_id' => $data['mapelBaruId'],
            'judul' => $data['judulBaru'],
            'tanggal' => $data['tanggalBaru'],
        ]);

        $this->reset('judulBaru');
        $this->tugasId = $tugas->id;
        $this->muatNilai();
        Flux::modal('buat-tugas')->close();
    }

    /**
     * Simpan nilai semua siswa sekaligus.
     */
    public function simpan(): void
    {
        $this->validate([
            'nilai.*' => ['nullable', 'integer', 'between:0,100'],
        ], attributes: ['nilai.*' => 'nilai']);

        $tugas = $this->tugas ?? abort(404);

        // Ambil daftar siswa dari database (bukan dari form) supaya hanya siswa kelas ini yang bisa diberi nilai.
        foreach ($this->siswa as $siswa) {
            $angka = $this->nilai[$siswa->id] ?? null;

            Nilai::updateOrCreate(
                ['tugas_id' => $tugas->id, 'siswa_id' => $siswa->id],
                ['nilai' => $angka === '' ? null : $angka],
            );
        }

        Flux::toast(variant: 'success', text: 'Nilai berhasil disimpan.');
    }

    /** @return Collection<int, Kelas> */
    #[Computed]
    public function daftarKelas(): Collection
    {
        return Kelas::orderByDesc('tahun_ajaran')->orderBy('nama')->get();
    }

    /** @return Collection<int, Tugas> */
    #[Computed]
    public function daftarTugas(): Collection
    {
        return Tugas::with('mapel')->where('kelas_id', $this->kelasId)->orderBy('tanggal')->get();
    }

    /** @return Collection<int, Mapel> mapel yang diajarkan di kelas terpilih */
    #[Computed]
    public function daftarMapel(): Collection
    {
        return Kelas::find($this->kelasId)?->mapel()->orderBy('nama')->get() ?? new Collection;
    }

    #[Computed]
    public function tugas(): ?Tugas
    {
        return Tugas::where('kelas_id', $this->kelasId)->find($this->tugasId);
    }

    /** @return Collection<int, \App\Models\Siswa> */
    #[Computed]
    public function siswa(): Collection
    {
        return Kelas::find($this->kelasId)?->siswa()->orderBy('nama')->get() ?? new Collection;
    }
}; ?>

<div class="flex w-full flex-1 flex-col gap-6">
    <div>
        <flux:heading size="xl" level="1">Input Nilai</flux:heading>
        <flux:subheading>Pilih kelas dan kolom tugas, isi nilai semua siswa, lalu simpan.</flux:subheading>
    </div>

    <div class="flex flex-col gap-4 sm:flex-row sm:items-end">
        <flux:select wire:model.live="kelasId" label="Kelas">
            @foreach ($this->daftarKelas as $kelas)
                <flux:select.option :value="$kelas->id" wire:key="kelas-{{ $kelas->id }}">{{ $kelas->nama }} ({{ $kelas->tahun_ajaran }})</flux:select.option>
            @endforeach
        </flux:select>

        <flux:select wire:model.live="tugasId" label="Kolom tugas" placeholder="Pilih tugas..." :disabled="! $kelasId">
            @foreach ($this->daftarTugas as $tugas)
                <flux:select.option :value="$tugas->id" wire:key="tugas-{{ $tugas->id }}">
                    {{ $tugas->judul }} &middot; {{ $tugas->mapel->nama }} &middot; {{ $tugas->tanggal->format('d/m/Y') }}
                </flux:select.option>
            @endforeach
        </flux:select>

        <flux:modal.trigger name="buat-tugas">
            <flux:button icon="plus" :disabled="! $kelasId">Tugas Baru</flux:button>
        </flux:modal.trigger>
    </div>

    <flux:modal name="buat-tugas" class="md:w-96">
        <form wire:submit="buatTugas" class="space-y-6">
            <flux:heading size="lg">Tugas Baru</flux:heading>

            <flux:input wire:model="judulBaru" label="Judul" placeholder="UH 1" required />

            @if ($this->daftarMapel->isEmpty())
                <flux:callout variant="warning" icon="exclamation-triangle" heading="Kelas ini belum punya mapel.">
                    <flux:callout.text>
                        Atur dulu di <flux:link :href="route('kelas.show', $kelasId ?? 0)" wire:navigate>halaman kelas</flux:link>.
                    </flux:callout.text>
                </flux:callout>
            @else
                <flux:select wire:model="mapelBaruId" label="Mapel">
                    @foreach ($this->daftarMapel as $mapel)
                        <flux:select.option :value="$mapel->id" wire:key="mapel-{{ $mapel->id }}">{{ $mapel->nama }}</flux:select.option>
                    @endforeach
                </flux:select>
            @endif
            <flux:error name="mapelBaruId" />

            <flux:input wire:model="tanggalBaru" type="date" label="Tanggal" required />

            <div class="flex justify-end">
                <flux:button type="submit" variant="primary">Buat</flux:button>
            </div>
        </form>
    </flux:modal>

    @if ($this->tugas)
        <form wire:submit="simpan" class="flex flex-col gap-4">
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>No</flux:table.column>
                    <flux:table.column>NIS</flux:table.column>
                    <flux:table.column>Nama</flux:table.column>
                    <flux:table.column>Nilai (0-100)</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @forelse ($this->siswa as $siswa)
                        <flux:table.row wire:key="siswa-{{ $siswa->id }}">
                            <flux:table.cell>{{ $loop->iteration }}</flux:table.cell>
                            <flux:table.cell>{{ $siswa->nis ?? '-' }}</flux:table.cell>
                            <flux:table.cell variant="strong">{{ $siswa->nama }}</flux:table.cell>
                            <flux:table.cell class="w-32">
                                {{-- mask="999": hanya angka, maksimal 3 digit (batas 0-100 dicek di server) --}}
                                <flux:input wire:model="nilai.{{ $siswa->id }}" mask="999" inputmode="numeric" size="sm" aria-label="Nilai {{ $siswa->nama }}" />
                                <flux:error name="nilai.{{ $siswa->id }}" />
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="4" class="text-center">Kelas ini belum punya siswa. Import dulu di halaman kelas.</flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>

            @if ($this->siswa->isNotEmpty())
                <div class="flex justify-end">
                    <flux:button type="submit" variant="primary" icon="check">Simpan Semua Nilai</flux:button>
                </div>
            @endif
        </form>
    @endif
</div>
