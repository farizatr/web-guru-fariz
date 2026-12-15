<x-layouts::app :title="'Daftar Kelas'">
    <div class="flex w-full flex-1 flex-col gap-6">
        <div>
            <flux:heading size="xl" level="1">Daftar Kelas</flux:heading>
            <flux:subheading>Kelola kelas yang Anda ajar.</flux:subheading>
        </div>

        @if (session('status'))
            <flux:callout variant="success" icon="check-circle" :heading="session('status')" />
        @endif

        <form method="POST" action="{{ route('kelas.store') }}" class="flex flex-col gap-4 rounded-xl border border-neutral-200 p-4 sm:flex-row sm:items-end dark:border-neutral-700">
            @csrf
            <flux:input name="nama" label="Nama kelas" placeholder="XI PPLG 1" :value="old('nama')" required />
            <flux:input name="tahun_ajaran" label="Tahun ajaran" placeholder="2026/2027" :value="old('tahun_ajaran')" required />
            <flux:button type="submit" variant="primary" icon="plus">Tambah Kelas</flux:button>
        </form>

        <flux:table>
            <flux:table.columns>
                <flux:table.column>Nama Kelas</flux:table.column>
                <flux:table.column>Tahun Ajaran</flux:table.column>
                <flux:table.column>Jumlah Siswa</flux:table.column>
                <flux:table.column></flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($daftarKelas as $kelas)
                    <x-baris-tautan :href="route('kelas.show', $kelas)" :label="'Buka kelas '.$kelas->nama.' ('.$kelas->tahun_ajaran.')'" wire:key="kelas-{{ $kelas->id }}">
                        <flux:table.cell variant="strong">{{ $kelas->nama }}</flux:table.cell>
                        <flux:table.cell>{{ $kelas->tahun_ajaran }}</flux:table.cell>
                        <flux:table.cell>{{ $kelas->siswa_count }}</flux:table.cell>
                    </x-baris-tautan>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="4" class="text-center">Belum ada kelas. Tambahkan lewat form di atas.</flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </div>
</x-layouts::app>
