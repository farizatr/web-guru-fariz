<?php

use App\Models\JenisPenilaian;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Jenis Penilaian')] class extends Component {
    /** @var array<int, array{nama: string, bobot: int|string}> isian form per jenis, kuncinya id jenis */
    public array $form = [];

    public string $namaBaru = '';

    public int|string $bobotBaru = 0;

    public function mount(): void
    {
        $this->muatForm();
    }

    /**
     * Salin data jenis dari database ke dalam form.
     */
    public function muatForm(): void
    {
        unset($this->daftarJenis);
        $this->form = $this->daftarJenis
            ->mapWithKeys(fn (JenisPenilaian $jenis) => [$jenis->id => ['nama' => $jenis->nama, 'bobot' => $jenis->bobot]])
            ->all();
    }

    public function tambah(): void
    {
        $data = $this->validate([
            'namaBaru' => ['required', 'string', 'max:50', 'unique:jenis_penilaian,nama'],
            'bobotBaru' => ['required', 'integer', 'between:0,100'],
        ], attributes: [
            'namaBaru' => 'nama',
            'bobotBaru' => 'bobot',
        ]);

        $jenis = JenisPenilaian::create(['nama' => $data['namaBaru'], 'bobot' => $data['bobotBaru']]);

        // Tambahkan baris baru saja, jangan muat ulang form supaya isian lain yang belum disimpan tidak hilang.
        $this->form[$jenis->id] = ['nama' => $jenis->nama, 'bobot' => $jenis->bobot];
        unset($this->daftarJenis);

        $this->reset('namaBaru', 'bobotBaru');
        Flux::toast(variant: 'success', text: 'Jenis penilaian ditambahkan.');
    }

    /**
     * Simpan perubahan nama dan bobot semua jenis sekaligus.
     */
    public function simpan(): void
    {
        $this->validate([
            // distinct: dua baris tidak boleh bernama sama (form selalu berisi semua jenis)
            'form.*.nama' => ['required', 'string', 'max:50', 'distinct:ignore_case'],
            'form.*.bobot' => ['required', 'integer', 'between:0,100'],
        ], attributes: [
            'form.*.nama' => 'nama',
            'form.*.bobot' => 'bobot',
        ]);

        // Ambil daftar jenis dari database (bukan dari form) supaya hanya data yang ada yang bisa diubah.
        foreach ($this->daftarJenis as $jenis) {
            if (isset($this->form[$jenis->id])) {
                $jenis->update($this->form[$jenis->id]);
            }
        }

        $this->muatForm();
        Flux::toast(variant: 'success', text: 'Perubahan disimpan.');
    }

    public function hapus(int $id): void
    {
        $jenis = JenisPenilaian::findOrFail($id);

        // withTrashed: kolom nilai yang sudah dihapus (soft delete) juga dihitung, karena nilainya masih tersimpan.
        if ($jenis->tugas()->withTrashed()->exists()) {
            Flux::toast(variant: 'danger', text: "Jenis {$jenis->nama} masih dipakai oleh kolom nilai, jadi tidak bisa dihapus.");

            return;
        }

        $jenis->delete();

        unset($this->form[$id], $this->daftarJenis);
        Flux::toast(text: 'Jenis penilaian dihapus.');
    }

    /** @return Collection<int, JenisPenilaian> */
    #[Computed]
    public function daftarJenis(): Collection
    {
        return JenisPenilaian::orderBy('id')->get();
    }
}; ?>

<div class="flex w-full max-w-2xl flex-1 flex-col gap-6">
    <div>
        <flux:heading size="xl" level="1">Jenis Penilaian</flux:heading>
        <flux:subheading>Atur jenis penilaian dan bobotnya untuk menghitung nilai akhir.</flux:subheading>
    </div>

    @php($totalBobot = $this->daftarJenis->sum('bobot'))
    @if ($totalBobot !== 100)
        <flux:callout variant="warning" icon="exclamation-triangle" heading="Total bobot saat ini {{ $totalBobot }}%, seharusnya 100%." />
    @endif

    <form wire:submit="simpan" class="flex flex-col gap-4">
        <flux:table>
            <flux:table.columns>
                <flux:table.column>Nama</flux:table.column>
                <flux:table.column>Bobot (%)</flux:table.column>
                <flux:table.column></flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($this->daftarJenis as $jenis)
                    <flux:table.row wire:key="jenis-{{ $jenis->id }}">
                        <flux:table.cell>
                            <flux:input wire:model="form.{{ $jenis->id }}.nama" size="sm" aria-label="Nama jenis" />
                            <flux:error name="form.{{ $jenis->id }}.nama" />
                        </flux:table.cell>
                        <flux:table.cell class="w-32">
                            <flux:input wire:model="form.{{ $jenis->id }}.bobot" type="number" min="0" max="100" size="sm" aria-label="Bobot {{ $jenis->nama }}" />
                            <flux:error name="form.{{ $jenis->id }}.bobot" />
                        </flux:table.cell>
                        <flux:table.cell class="w-12">
                            <flux:button
                                wire:click="hapus({{ $jenis->id }})"
                                wire:confirm="Hapus jenis {{ $jenis->nama }}?"
                                variant="ghost" size="sm" icon="trash"
                                aria-label="Hapus {{ $jenis->nama }}"
                            />
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="3" class="text-center">Belum ada jenis penilaian.</flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>

        @if ($this->daftarJenis->isNotEmpty())
            <div class="flex justify-end">
                <flux:button type="submit" variant="primary" icon="check">Simpan Perubahan</flux:button>
            </div>
        @endif
    </form>

    <form wire:submit="tambah" class="flex flex-col gap-4 sm:flex-row sm:items-start">
        <flux:input wire:model="namaBaru" label="Jenis baru" placeholder="Praktik" />
        <flux:input wire:model="bobotBaru" type="number" min="0" max="100" label="Bobot (%)" class="sm:w-32" />
        <flux:button type="submit" icon="plus" class="sm:mt-6">Tambah</flux:button>
    </form>
</div>
