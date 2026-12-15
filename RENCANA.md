# Rencana Project

## Konteks project
- Website pribadi guru SMK PPLG untuk mencatat nilai siswa (pengganti catatan di kertas absen), dan nanti untuk berbagi materi ke siswa.
- Laravel 13 + Livewire starter kit. Hanya 1 akun admin (saya), registrasi dimatikan. Siswa tidak punya akun dan tidak bisa melihat nilai.
- Lokal: Laravel Herd + MariaDB dari XAMPP (port 3307). Hosting belum diputuskan.
- Saya pemula di Laravel, jadi jelaskan setiap perubahan dengan bahasa sederhana. Semua teks tampilan dalam bahasa Indonesia.
- Absensi TIDAK dibuat karena sudah ada di LMS sekolah.
- "Tugas" di aplikasi ini hanya judul kolom nilai (Tugas 1, UH Bab 2, UTS, dst), BUKAN fitur tugas seperti LMS.

## Data mengajar saya
- Kelas (tahun ajaran 2026/2027): X PPLG 1, X PPLG 2, X PPLG 3, XI PPLG 1, XI PPLG 2, XII PPLG 1, XII PPLG 2.
- Mapel: DPK 1 (kelas X), KK 1 Basis Data (kelas XI dan XII), Metamesta (hanya XII PPLG 2).

## Yang sudah selesai
- Tabel dan model: kelas, mapel, siswa, tugas (kelas_id, mapel_id, judul, tanggal, bobot), nilai (tugas_id, siswa_id, nilai nullable, unik per tugas+siswa).
- Nama tabel bahasa Indonesia, jadi setiap model memakai $table secara eksplisit.
- Soft delete di kelas, siswa, dan tugas supaya nilai tidak hilang karena salah hapus.
- Halaman kelas, import siswa dari Excel, input nilai ala spreadsheet (updateOrCreate), rekap, export Excel, beserta test.
- Jenis penilaian (tabel jenis_penilaian: nama, bobot persen). Data awal: Tugas, Ulangan Harian, UTS, UAS (bobot awal 0).
  - Halaman /nilai/jenis (menu "Jenis Penilaian"): tambah, ubah, hapus. Peringatan kalau total bobot tidak 100%.
  - Jenis yang masih dipakai kolom nilai (termasuk kolom yang sudah di-soft delete) tidak bisa dihapus.
- Tabel tugas punya jenis_penilaian_id (wajib) dan semester (ganjil/genap). Data lama diisi "Tugas" + "ganjil".
  - bobot di tugas (default 1) = bobot di dalam rata-rata per jenis. Belum ada isian bobot di form.
- Input nilai:
  - Form tugas baru punya pilihan jenis dan semester (default sesuai bulan: Jul-Des ganjil, Jan-Jun genap).
  - Kolom tugas terbaru otomatis terpilih (perbaikan bug dropdown yang tampil terpilih padahal belum).
  - Tombol "Hapus Kolom" = soft delete (tugas + nilai hilang dari input, rekap, export, tapi masih ada di database). Belum ada halaman untuk mengembalikan.
  - Kotak kosong tersimpan null, 0 tersimpan 0. Kotak kosong kuning, angka 0 merah.
  - Tombol "Isi yang kosong dengan 0" (dengan konfirmasi) lalu langsung menyimpan semua nilai.
- Rekap per kelas + mapel + semester (Kelas::rekapNilai):
  - Rata-rata per jenis (memakai bobot tugas), nilai akhir = rata-rata berbobot per jenis memakai bobot jenis_penilaian, dibulatkan ke bilangan bulat.
  - Nilai null ("belum") tidak dihitung, nilai 0 (merah) dihitung.
  - "sementara" kalau ada jenis berbobot yang belum punya nilai; nilai akhir dihitung dari jenis yang ada.
  - Kolom rata-rata yang tampil: jenis berbobot atau yang sudah punya kolom nilai (JenisPenilaian::untukRekap).
- Export Excel per semester berisi nilai, rata-rata per jenis, nilai akhir, dan keterangan ("sementara", "N nilai kosong").
- Semester berjalan (Tugas::semesterBerjalan: Jul-Des ganjil, Jan-Jun genap) dan tahun ajaran berjalan (Kelas::tahunAjaranBerjalan, mulai Juli, misal "2026/2027").
- Dashboard (halaman Livewire pages::dashboard, placeholder bawaan dihapus):
  - Kartu 1: jumlah kelas dan siswa aktif (kelas tahun ajaran berjalan, siswa yang tidak dihapus).
  - Kartu 2: jumlah kolom nilai semester berjalan (kelas tahun ajaran berjalan).
  - Kartu 3: jumlah nilai kosong semester berjalan = nilai null + siswa yang belum punya nilai sama sekali. Kuning kalau lebih dari 0.
  - Panel: 10 kolom nilai terbaru (semua semester) dengan jumlah siswa sudah dinilai / total siswa, progress bar; klik barisnya membuka halaman input kolom itu (dulu tombol "Isi nilai"). Kalau belum ada kolom: pesan + tombol "Buat kolom nilai".
  - Nilai 0 dihitung sudah dinilai, hanya null yang belum. Siswa yang dihapus tidak dihitung.
- Cetak rekap lewat dialog Print browser (preview, "Save as PDF", atau langsung ke printer). Package dompdf sudah dihapus.
  - Tombol "Cetak" di halaman rekap (sebelah Export Excel) membuka tab baru memakai kelas, mapel, semester yang aktif.
  - Route GET /nilai/rekap/cetak?kelas=&mapel=&semester= (nama nilai.rekap.cetak, RekapNilaiCetakController), hanya setelah login. Mapel yang tidak diajarkan di kelas itu ditolak (404).
  - View resources/views/nilai/cetak-rekap.blade.php: HTML terpisah tanpa layout dashboard, CSS biasa. Susunan: kop (public/images/kop-sekolah.png), judul + semester + tahun ajaran kelas, kotak info, tabel, keterangan *, tanda tangan.
  - <title> = Rekap_Nilai_<Kelas>_<Mapel>_<Semester> supaya nama file "Save as PDF" rapi.
  - Bagian atas (tidak ikut tercetak): pilihan kertas A4 Mendatar (default) / Tegak, tombol "Cetak / Simpan PDF", tombol "Tutup". Dialog Print terbuka otomatis setelah halaman dan kop selesai dimuat.
  - @page margin 0 supaya tanggal/judul/URL bawaan browser tidak tercetak. Jarak 12mm: kiri-kanan lewat padding body, atas-bawah lewat baris kosong di thead/tfoot tabel pembungkus (diulang di setiap halaman).
  - print-color-adjust: exact supaya warna header tabel tetap tercetak. Header tabel diulang tiap halaman, baris tidak terpotong.
  - Keterangan * dan tanda tangan adalah baris terakhir tabel nilai (break-before: avoid). Cara ini dipakai karena div biasa dengan break-inside: avoid tetap terpotong di Chrome. Sudah dicek di Chrome untuk 5-60 siswa, tegak dan mendatar: tanda tangan selalu utuh dan selalu bersama minimal 1 baris siswa.
  - Tabel: urutan siswa sama dengan rekap. Nilai null tampil "-", 0 tampil "0". Nilai akhir sementara diberi *. Nama dan NIS tidak dilipat.
  - Guru Pengampu (kotak info dan tanda tangan) = nama lengkap dari Identitas; kalau belum diisi, nama akun.
  - Toolbar punya kolom "Guru Pengampu" dan "NIP" untuk mengganti nama/NIP guru khusus cetakan itu (tidak disimpan ke Identitas), misalnya mencetak untuk guru lain.
    - Nama dikosongkan = kembali ke nama dari Identitas. NIP dikosongkan = titik-titik (bukan kembali ke NIP sendiri, karena guru lain bisa tanpa NIP).
- Halaman Identitas (/settings/identitas, menu "Identitas" di sidebar dan di Pengaturan): nama guru + gelar, NIP guru, nama dan NIP kepala sekolah/waka kurikulum, kota (wajib, default Pemalang).
  - Disimpan di tabel users (kolom nama_lengkap, nip, nama_kepala_sekolah, nip_kepala_sekolah, kota) karena hanya 1 akun.
  - Isian kosong disimpan null: di halaman cetak tampil titik-titik. Nama guru kosong memakai nama akun.
- Tampilan (hanya tampilan, logika dan data tidak diubah):
  - Warna aksen Hijau PGRI lewat variabel Flux --color-accent* di resources/css/app.css (satu-satunya tempat kode warna aksen).
    - Terang: #15803D, teks di atasnya putih. Gelap: #34C26A, teks di atasnya #06210F. Semua lolos WCAG AA (paling rendah 4,81:1 untuk menu aktif di sidebar terang).
    - Dipakai: tombol utama, menu sidebar aktif, link, focus ring, checkbox/radio (termasuk checkbox mapel di halaman kelas), progress bar dashboard yang 100%, sorotan baris yang sedang diisi di input nilai, baris tabel daftar saat hover/fokus.
  - Warna status tetap: nilai kosong kuning, nilai 0 merah, angka biasa warna teks normal (tidak pernah hijau). Progress bar dashboard yang belum 100% tetap kuning.
  - Mode gelap default: skrip kecil di partials/head.blade.php mengisi flux.appearance = dark sekali per browser (penanda flux.appearance.default-gelap), supaya pilihan "System" tetap dihormati.
  - Tombol bulan/matahari (components/tombol-mode.blade.php) di samping logo sidebar (desktop) dan di header mobile. Memakai $flux.dark, jadi tersimpan dan sinkron dengan Settings > Appearance.
  - Halaman cetak rekap tidak ikut mode gelap (HTML terpisah, meta color-scheme light).
  - Baris tabel daftar yang bisa diklik: komponen components/baris-tautan.blade.php, gaya di app.css (.baris-tautan).
    - Dipakai di daftar kelas (ke detail kelas) dan "Kolom nilai terbaru" di dashboard (ke input nilai kolom itu). Daftar siswa belum, karena belum ada halaman detail siswa.
    - Normal: teks biasa tanpa garis bawah, panah abu-abu di kanan. Hover/Tab: latar sedikit berubah, garis aksen 3px di kiri (box-shadow inset), panah hijau bergeser 3px (tidak bergeser kalau "kurangi animasi" aktif), transisi 150ms.
    - Tautan aslinya <a> di sel panah (Tab + Enter, wire:navigate); klik di bagian lain baris meneruskan ke tautan itu, kecuali klik pada tombol/isian di dalam baris.
    - Kolom pertama tabel yang memakai baris ini (dan tabel input nilai) diberi padding kiri 0,75rem supaya garis aksen tidak menimpa teks.
  - Sorotan baris yang sedang diisi di input nilai: class .baris-isian (gaya di app.css).
- GitHub: repo farizatr/web-guru-fariz (public). CI (.github/workflows/tests.yml, `composer ci:check`) menjalankan pint --test, phpstan (level 7), dan test.
  - 2026-12-15: CI diperbaiki. 7 migration lama hanya dirapikan formatnya oleh pint (dengan izin; token PHP terbukti identik, isi tidak berubah). Tipe relasi model dilengkapi untuk PHPStan.
  - Trait ProfileValidationRules dikecualikan dari cek trait.unused di phpstan.neon karena dipakai di halaman Livewire (resources/views), yang tidak dianalisis PHPStan.

## Aturan kerja
- Kerjakan satu bagian, jelaskan apa yang dibuat, lalu tunggu konfirmasi saya sebelum lanjut.
- Perubahan struktur database lewat migration BARU. Jangan mengubah migration lama.
- JANGAN PERNAH menjalankan perintah yang mengosongkan database asli (migrate:fresh, migrate:refresh, migrate:reset, db:wipe). Data di database adalah nilai siswa sungguhan.
- Test harus memakai database terpisah. Cek phpunit.xml sebelum menjalankan test.
- Sertakan test untuk logika penting.
- Sebelum push, jalankan yang sama dengan CI: vendor/bin/pint --test, vendor/bin/phpstan analyse --memory-limit=1G, php artisan test.

## Rencana berikutnya (belum dikerjakan)
- Navigasi keyboard di input nilai: Enter/panah bawah pindah ke siswa berikutnya.
- Peringatan saat meninggalkan halaman yang masih punya nilai belum disimpan.
- Urutan siswa sesuai nomor absen.
- Batas ketuntasan per mapel dan daftar remedial. Nilai remedial disimpan terpisah tanpa menghapus nilai asli.
- Fitur materi: file PDF dan PPTX maksimal 20 MB (video cukup link YouTube), terhubung ke mapel, satu materi bisa dipakai di beberapa kelas, halaman publik per kelas dengan opsi kode akses, arsip per semester.
- Sebelum website online: aktifkan 2FA, APP_DEBUG=false, backup database rutin.
