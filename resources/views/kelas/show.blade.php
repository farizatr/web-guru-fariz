<x-layouts::app :title="$kelas->nama">
    <div class="flex w-full flex-1 flex-col gap-6">
        <div>
            <flux:link :href="route('kelas.index')" wire:navigate class="text-sm">&larr; Kembali ke daftar kelas</flux:link>
            <flux:heading size="xl" level="1" class="mt-2">{{ $kelas->nama }}</flux:heading>
            <flux:subheading>Tahun ajaran {{ $kelas->tahun_ajaran }} &middot; {{ $daftarSiswa->count() }} siswa</flux:subheading>
        </div>

        @if (session('status'))
            <flux:callout variant="success" icon="check-circle" :heading="session('status')" />
        @endif

        <form method="POST" action="{{ route('kelas.update-mapel', $kelas) }}" class="flex flex-col gap-4 rounded-xl border border-neutral-200 p-4 dark:border-neutral-700">
            @csrf
            @method('PUT')
            <div>
                <flux:heading level="2">Mata Pelajaran</flux:heading>
                <flux:text class="mt-1">Hanya mapel yang dicentang yang muncul di Input Nilai dan Rekap Nilai untuk kelas ini.</flux:text>
            </div>

            @if ($daftarMapel->isNotEmpty())
                <div class="flex flex-wrap gap-x-6 gap-y-2">
                    @foreach ($daftarMapel as $mapel)
                        <label class="flex items-center gap-2 text-sm">
                            <input type="checkbox" name="mapel_ids[]" value="{{ $mapel->id }}" @checked(in_array($mapel->id, $mapelKelas)) class="size-4 rounded accent-zinc-800 dark:accent-white">
                            {{ $mapel->nama }}
                        </label>
                    @endforeach
                </div>
            @endif

            <div class="flex flex-col gap-4 sm:flex-row sm:items-end">
                <flux:input name="mapel_baru" label="Tambah mapel baru (opsional)" placeholder="KK 1 Basis Data" />
                <flux:button type="submit" variant="primary">Simpan Mapel</flux:button>
            </div>
        </form>

        <form method="POST" action="{{ route('kelas.import-siswa', $kelas) }}" enctype="multipart/form-data" class="flex flex-col gap-4 rounded-xl border border-neutral-200 p-4 dark:border-neutral-700">
            @csrf
            <div>
                <flux:heading level="2">Import Siswa dari Excel</flux:heading>
                <flux:text class="mt-1">
                    File .xlsx, .xls, atau .csv (maks. 2 MB). Baris pertama berisi judul kolom <strong>nis</strong> dan <strong>nama</strong>.
                    Siswa yang sudah ada (NIS sama, atau nama sama jika NIS kosong) tidak akan dibuat dobel.
                    <flux:link :href="route('kelas.template-siswa')">Unduh template Excel</flux:link>
                </flux:text>
            </div>
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end">
                <flux:input type="file" name="file" label="File Excel" accept=".xlsx,.xls,.csv" required />
                <flux:button type="submit" variant="primary" icon="arrow-up-tray">Import</flux:button>
            </div>
        </form>

        <form method="POST" action="{{ route('kelas.siswa.store', $kelas) }}" class="flex flex-col gap-4 rounded-xl border border-neutral-200 p-4 dark:border-neutral-700">
            @csrf
            <flux:heading level="2">Tambah Siswa</flux:heading>
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end">
                <flux:input name="nis" label="NIS (opsional)" :value="old('nis')" />
                <flux:input name="nama" label="Nama" :value="old('nama')" required />
                <flux:button type="submit" variant="primary" icon="plus">Tambah</flux:button>
            </div>
        </form>

        <flux:table>
            <flux:table.columns>
                <flux:table.column>No</flux:table.column>
                <flux:table.column>NIS</flux:table.column>
                <flux:table.column>Nama</flux:table.column>
                <flux:table.column></flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($daftarSiswa as $siswa)
                    <flux:table.row :key="$siswa->id">
                        <flux:table.cell>{{ $loop->iteration }}</flux:table.cell>
                        <flux:table.cell>{{ $siswa->nis ?? '-' }}</flux:table.cell>
                        <flux:table.cell variant="strong">{{ $siswa->nama }}</flux:table.cell>
                        <flux:table.cell align="end">
                            <form method="POST" action="{{ route('kelas.siswa.destroy', [$kelas, $siswa]) }}" onsubmit="return confirm(@js("Hapus siswa {$siswa->nama} dari kelas ini?"))">
                                @csrf
                                @method('DELETE')
                                <flux:button type="submit" variant="ghost" size="sm" icon="trash" aria-label="Hapus {{ $siswa->nama }}" />
                            </form>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="4" class="text-center">Belum ada siswa. Tambahkan lewat form di atas atau import dari Excel.</flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </div>
</x-layouts::app>
