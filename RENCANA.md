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
  - Panel: 10 kolom nilai terbaru (semua semester) dengan jumlah siswa sudah dinilai / total siswa, progress bar, dan tombol "Isi nilai" ke halaman input kolom itu. Kalau belum ada kolom: pesan + tombol "Buat kolom nilai".
  - Nilai 0 dihitung sudah dinilai, hanya null yang belum. Siswa yang dihapus tidak dihitung.

## Aturan kerja
- Kerjakan satu bagian, jelaskan apa yang dibuat, lalu tunggu konfirmasi saya sebelum lanjut.
- Perubahan struktur database lewat migration BARU. Jangan mengubah migration lama.
- JANGAN PERNAH menjalankan perintah yang mengosongkan database asli (migrate:fresh, migrate:refresh, migrate:reset, db:wipe). Data di database adalah nilai siswa sungguhan.
- Test harus memakai database terpisah. Cek phpunit.xml sebelum menjalankan test.
- Sertakan test untuk logika penting.

## Rencana berikutnya (belum dikerjakan)
- Navigasi keyboard di input nilai: Enter/panah bawah pindah ke siswa berikutnya.
- Peringatan saat meninggalkan halaman yang masih punya nilai belum disimpan.
- Urutan siswa sesuai nomor absen.
- Batas ketuntasan per mapel dan daftar remedial. Nilai remedial disimpan terpisah tanpa menghapus nilai asli.
- Fitur materi: file PDF dan PPTX maksimal 20 MB (video cukup link YouTube), terhubung ke mapel, satu materi bisa dipakai di beberapa kelas, halaman publik per kelas dengan opsi kode akses, arsip per semester.
- Sebelum website online: aktifkan 2FA, APP_DEBUG=false, backup database rutin.
