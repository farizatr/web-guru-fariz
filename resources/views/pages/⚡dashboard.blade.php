<?php

use App\Models\Kelas;
use App\Models\Tugas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Dashboard')] class extends Component {
    /** @return Collection<int, Kelas> kelas tahun ajaran berjalan, beserta jumlah siswa aktif (siswa_count) */
    #[Computed]
    public function kelasAktif(): Collection
    {
        return Kelas::where('tahun_ajaran', Kelas::tahunAjaranBerjalan())->withCount('siswa')->get();
    }

    /** @return Collection<int, Tugas> kolom nilai semester berjalan di kelas tahun ajaran berjalan */
    #[Computed]
    public function tugasSemesterIni(): Collection
    {
        return $this->queryTugas()
            ->where('semester', Tugas::semesterBerjalan())
            ->whereRelation('kelas', 'tahun_ajaran', Kelas::tahunAjaranBerjalan())
            ->get();
    }

    /** @return Collection<int, Tugas> 10 kolom nilai terbaru */
    #[Computed]
    public function tugasTerbaru(): Collection
    {
        return $this->queryTugas()->latest('tanggal')->latest('id')->limit(10)->get();
    }

    /**
     * Jumlah kotak nilai yang masih kosong: siswa yang nilainya null atau belum pernah diisi.
     * Nilai 0 dihitung sudah dinilai.
     */
    #[Computed]
    public function jumlahKosong(): int
    {
        return $this->tugasSemesterIni->sum(fn (Tugas $tugas) => max(0, $tugas->kelas->siswa_count - $tugas->jumlah_dinilai));
    }

    /**
     * Query kolom nilai beserta kelas (dan jumlah siswanya), mapel, jenis, dan jumlah siswa yang sudah dinilai.
     *
     * @return Builder<Tugas>
     */
    private function queryTugas(): Builder
    {
        return Tugas::query()
            ->whereHas('kelas')  // lewati tugas milik kelas yang sudah dihapus
            ->with(['kelas' => fn ($query) => $query->withCount('siswa'), 'mapel', 'jenisPenilaian'])
            // whereHas('siswa'): nilai milik siswa yang sudah dihapus tidak ikut dihitung
            ->withCount(['nilai as jumlah_dinilai' => fn ($query) => $query->whereNotNull('nilai')->whereHas('siswa')]);
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-4">
    <flux:heading size="xl" level="1">Dashboard</flux:heading>

    <div class="grid auto-rows-min gap-4 md:grid-cols-3">
        <div class="rounded-xl border border-neutral-200 p-6 dark:border-neutral-700">
            <flux:text>Kelas & siswa aktif ({{ Kelas::tahunAjaranBerjalan() }})</flux:text>
            <flux:heading size="xl" class="mt-2">
                {{ $this->kelasAktif->count() }} kelas &middot; {{ $this->kelasAktif->sum('siswa_count') }} siswa
            </flux:heading>
        </div>

        <div class="rounded-xl border border-neutral-200 p-6 dark:border-neutral-700">
            <flux:text>Kolom nilai semester {{ Tugas::semesterBerjalan() }}</flux:text>
            <flux:heading size="xl" class="mt-2">{{ $this->tugasSemesterIni->count() }} kolom</flux:heading>
        </div>

        <div @class([
            'rounded-xl border p-6',
            'border-amber-300 bg-amber-50 dark:border-amber-400/40 dark:bg-amber-400/10' => $this->jumlahKosong > 0,
            'border-neutral-200 dark:border-neutral-700' => $this->jumlahKosong === 0,
        ])>
            <flux:text>Nilai belum diisi semester {{ Tugas::semesterBerjalan() }}</flux:text>
            <flux:heading size="xl" @class(['mt-2', 'text-amber-700! dark:text-amber-300!' => $this->jumlahKosong > 0])>
                {{ $this->jumlahKosong }} nilai
            </flux:heading>
        </div>
    </div>

    <div class="flex-1 rounded-xl border border-neutral-200 p-6 dark:border-neutral-700">
        <flux:heading size="lg" class="mb-4">Kolom nilai terbaru</flux:heading>

        @if ($this->tugasTerbaru->isEmpty())
            <div class="flex flex-col items-start gap-4">
                <flux:text>Belum ada kolom nilai.</flux:text>
                <flux:button :href="route('nilai.input')" icon="plus" variant="primary" wire:navigate>Buat kolom nilai</flux:button>
            </div>
        @else
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>Judul</flux:table.column>
                    <flux:table.column>Kelas</flux:table.column>
                    <flux:table.column>Mapel</flux:table.column>
                    <flux:table.column>Jenis</flux:table.column>
                    <flux:table.column>Sudah dinilai</flux:table.column>
                    <flux:table.column></flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @foreach ($this->tugasTerbaru as $tugas)
                        @php($totalSiswa = $tugas->kelas->siswa_count)
                        @php($persen = $totalSiswa > 0 ? min(100, round($tugas->jumlah_dinilai / $totalSiswa * 100)) : 0)
                        <flux:table.row wire:key="tugas-{{ $tugas->id }}">
                            <flux:table.cell variant="strong">{{ $tugas->judul }}</flux:table.cell>
                            <flux:table.cell>{{ $tugas->kelas->nama }}</flux:table.cell>
                            <flux:table.cell>{{ $tugas->mapel->nama }}</flux:table.cell>
                            <flux:table.cell>{{ $tugas->jenisPenilaian->nama }}</flux:table.cell>
                            <flux:table.cell class="min-w-40">
                                <div class="text-sm">{{ $tugas->jumlah_dinilai }} / {{ $totalSiswa }} siswa</div>
                                <div class="mt-1 h-2 w-full rounded-full bg-zinc-200 dark:bg-zinc-700" role="progressbar" aria-valuenow="{{ $persen }}" aria-valuemin="0" aria-valuemax="100">
                                    <div @class(['h-2 rounded-full', 'bg-green-500' => $persen == 100, 'bg-amber-500' => $persen < 100]) style="width: {{ $persen }}%"></div>
                                </div>
                            </flux:table.cell>
                            <flux:table.cell align="end">
                                <flux:button :href="route('nilai.input', ['kelas' => $tugas->kelas_id, 'tugas' => $tugas->id])" size="sm" icon="pencil-square" wire:navigate>
                                    Isi nilai
                                </flux:button>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        @endif
    </div>
</div>
