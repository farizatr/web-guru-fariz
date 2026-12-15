{{-- Halaman cetak rekap nilai: HTML terpisah tanpa layout dashboard, dicetak lewat dialog Print browser. --}}
@php($titikTitik = '..............................')
@php($adaSementara = collect($rekap)->contains('sementara', true))
{{-- Nama guru dari Identitas; nama akun hanya cadangan kalau belum diisi --}}
@php($namaGuru = $guru->nama_lengkap ?: $guru->name)
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    {{-- Selalu terang, tidak ikut mode gelap aplikasi --}}
    <meta name="color-scheme" content="light">
    {{-- Dipakai browser sebagai nama file saat "Save as PDF" --}}
    <title>{{ $judulDokumen }}</title>
    {{-- Diganti lewat pilihan orientasi. margin 0: tulisan tanggal/judul/URL bawaan browser tidak muncul. --}}
    <style id="ukuran-kertas">@page { size: A4 landscape; margin: 0; }</style>
    <style>
        * { box-sizing: border-box; }
        html, body { background: #fff; color: #000; }
        body {
            margin: 0;
            padding: 0 12mm;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10pt;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .alat { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; padding: 10px 0; border-bottom: 1px solid #ccc; font-size: 11pt; }
        .alat .orientasi { display: flex; gap: 12px; margin-right: auto; }
        .alat button { font: inherit; padding: 6px 14px; border: 1px solid #888; border-radius: 6px; background: #f4f4f5; cursor: pointer; }
        .alat button.utama { background: #18181b; border-color: #18181b; color: #fff; }
        .alat input[type="text"] { font: inherit; width: 260px; padding: 5px 8px; border: 1px solid #888; border-radius: 6px; }
        .alat input[type="text"].pendek { width: 200px; }

        /* Tabel pembungkus: baris kosong di thead/tfoot diulang di setiap halaman,
           jadi jarak atas/bawah 12mm ada di semua halaman (bukan hanya halaman pertama) walau @page margin 0. */
        table.halaman { width: 100%; border-collapse: collapse; }
        table.halaman > thead { display: table-header-group; }
        table.halaman > tfoot { display: table-footer-group; }
        table.halaman > * > tr > td { padding: 0; }
        .spasi { height: 12mm; }

        .kop { display: block; width: 100%; margin-bottom: 8px; }

        .judul { text-align: center; margin: 4px 0 12px; }
        .judul h1 { font-size: 14pt; margin: 0; letter-spacing: 1px; }
        .judul p { margin: 3px 0 0; }

        .info { display: flex; border: 1px solid #555; border-radius: 8px; padding: 6px 12px; margin-bottom: 12px; }
        .info table { flex: 1; border-collapse: collapse; }
        .info td { padding: 2px 0; vertical-align: top; }
        .info .label { width: 120px; }
        .info .titik-dua { width: 14px; }

        table.nilai { width: 100%; border-collapse: collapse; font-size: 9pt; }
        table.nilai thead { display: table-header-group; }
        table.nilai th, table.nilai td { border: 1px solid #000; padding: 3px 4px; text-align: center; }
        table.nilai th { background: #e5e7eb; }
        table.nilai th .jenis { display: block; font-size: 7pt; font-weight: normal; }
        table.nilai td.nama { text-align: left; white-space: nowrap; }
        table.nilai td.nis { white-space: nowrap; }
        table.nilai .akhir { font-weight: bold; }
        table.nilai tr { break-inside: avoid; page-break-inside: avoid; }

        .keterangan { font-size: 8pt; margin: 4px 0 0; }

        table.nilai tr.penutup { break-before: avoid; page-break-before: avoid; }
        table.nilai tr.penutup > td { border: none; padding: 0; text-align: left; font-size: 10pt; }
        .tanda-tangan { width: 100%; margin-top: 20px; border-collapse: collapse; }
        table.nilai .tanda-tangan td { width: 50%; border: none; text-align: center; vertical-align: top; padding: 1px 0; }
        .tanda-tangan .ruang { height: 60px; }

        @media print {
            .alat { display: none; }
        }
    </style>
</head>
<body>
    <div class="alat">
        <div class="orientasi">
            <strong>Kertas A4:</strong>
            <label><input type="radio" name="orientasi" value="landscape" checked> Mendatar</label>
            <label><input type="radio" name="orientasi" value="portrait"> Tegak</label>
        </div>
        {{-- Nama dan NIP hanya mengubah cetakan ini (tidak disimpan). Nilai awal dari halaman Identitas. --}}
        <label>
            <strong>Guru Pengampu:</strong>
            <input type="text" id="guru-pengampu" value="{{ $namaGuru }}">
        </label>
        <label>
            <strong>NIP:</strong>
            <input type="text" id="nip-guru" class="pendek" value="{{ $guru->nip }}" placeholder="kosong = titik-titik">
        </label>
        <button type="button" class="utama" onclick="window.print()">Cetak / Simpan PDF</button>
        <button type="button" onclick="window.close()">Tutup</button>
    </div>

    <table class="halaman">
        <thead><tr><td class="spasi"></td></tr></thead>
        <tfoot><tr><td class="spasi"></td></tr></tfoot>
        <tbody><tr><td>
            @if (file_exists(public_path('images/kop-sekolah.png')))
                <img src="{{ asset('images/kop-sekolah.png') }}" class="kop" alt="Kop sekolah">
            @endif

            <div class="judul">
                <h1>REKAPITULASI NILAI</h1>
                <p>Semester {{ $semester }} &bull; Tahun Ajaran {{ $kelas->tahun_ajaran }}</p>
            </div>

            <div class="info">
                <table>
                    <tr><td class="label">Mata Pelajaran</td><td class="titik-dua">:</td><td>{{ $mapel->nama }}</td></tr>
                    <tr><td class="label">Kelas</td><td class="titik-dua">:</td><td>{{ $kelas->nama }}</td></tr>
                    <tr><td class="label">Jumlah Siswa</td><td class="titik-dua">:</td><td>{{ count($rekap) }}</td></tr>
                </table>
                <table>
                    <tr><td class="label">Guru Pengampu</td><td class="titik-dua">:</td><td data-guru-pengampu>{{ $namaGuru }}</td></tr>
                    <tr><td class="label">Semester</td><td class="titik-dua">:</td><td>{{ $semester }}</td></tr>
                    <tr><td class="label">Tanggal Cetak</td><td class="titik-dua">:</td><td>{{ $tanggalCetak }}</td></tr>
                </table>
            </div>

            <table class="nilai">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>NIS</th>
                        <th>Nama Siswa</th>
                        @foreach ($daftarTugas as $tugas)
                            <th>{{ $tugas->judul }}<span class="jenis">{{ $tugas->jenisPenilaian->nama }}</span></th>
                        @endforeach
                        @foreach ($kolomJenis as $jenis)
                            <th>Rata-rata {{ $jenis->nama }}<span class="jenis">bobot {{ $jenis->bobot }}%</span></th>
                        @endforeach
                        <th>Nilai Akhir</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rekap as $baris)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td class="nis">{{ $baris['siswa']->nis ?? '-' }}</td>
                            <td class="nama">{{ $baris['siswa']->nama }}</td>
                            @foreach ($baris['nilai'] as $angka)
                                <td>{{ $angka ?? '-' }}</td>
                            @endforeach
                            @foreach ($kolomJenis as $jenis)
                                <td>{{ $baris['rataRataPerJenis'][$jenis->id] ?? '-' }}</td>
                            @endforeach
                            <td class="akhir">{{ $baris['nilaiAkhir'] ?? '-' }}{{ $baris['sementara'] ? '*' : '' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $daftarTugas->count() + $kolomJenis->count() + 4 }}">Kelas ini belum punya siswa.</td>
                        </tr>
                    @endforelse
                    {{-- Keterangan + tanda tangan sebagai baris terakhir tabel: baris tidak terpotong, dan break-before: avoid
                         membuat browser ikut memindahkan baris siswa terakhir, jadi tanda tangan tidak sendirian di halaman baru. --}}
                    <tr class="penutup">
                        <td colspan="{{ $daftarTugas->count() + $kolomJenis->count() + 4 }}">
                            @if ($adaSementara)
                                <p class="keterangan">* Nilai akhir sementara: masih ada jenis penilaian berbobot yang belum punya nilai, sehingga dihitung dari jenis yang sudah ada.</p>
                            @endif

                            <table class="tanda-tangan">
                                <tr>
                                    <td>Mengetahui,</td>
                                    <td>{{ $guru->kota }}, {{ $tanggalCetak }}</td>
                                </tr>
                                <tr>
                                    <td>Kepala Sekolah / Waka Kurikulum,</td>
                                    <td>Guru Pengampu,</td>
                                </tr>
                                <tr>
                                    <td class="ruang"></td>
                                    <td class="ruang"></td>
                                </tr>
                                <tr>
                                    <td>{{ $guru->nama_kepala_sekolah ?: $titikTitik }}</td>
                                    <td><strong data-guru-pengampu>{{ $namaGuru }}</strong></td>
                                </tr>
                                <tr>
                                    <td>NIP. {{ $guru->nip_kepala_sekolah ?: $titikTitik }}</td>
                                    <td>NIP. <span data-nip-guru>{{ $guru->nip ?: $titikTitik }}</span></td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </tbody>
            </table>
        </td></tr></tbody>
    </table>

    <script>
        document.querySelectorAll('input[name="orientasi"]').forEach((pilihan) => {
            pilihan.addEventListener('change', () => {
                document.getElementById('ukuran-kertas').textContent = `@page { size: A4 ${pilihan.value}; margin: 0; }`;
            });
        });

        // Kolom kosong kembali ke nama dari Identitas, supaya tidak tercetak tanpa nama.
        document.getElementById('guru-pengampu').addEventListener('input', (event) => {
            document.querySelectorAll('[data-guru-pengampu]').forEach((teks) => {
                teks.textContent = event.target.value.trim() || event.target.defaultValue;
            });
        });

        // Kolom kosong tampil titik-titik, bukan kembali ke NIP dari Identitas (guru lain bisa tanpa NIP).
        document.getElementById('nip-guru').addEventListener('input', (event) => {
            document.querySelector('[data-nip-guru]').textContent = event.target.value.trim() || @js($titikTitik);
        });

        // Event "load" baru terjadi setelah semua gambar (kop) selesai dimuat.
        window.addEventListener('load', () => window.print());
    </script>
</body>
</html>
