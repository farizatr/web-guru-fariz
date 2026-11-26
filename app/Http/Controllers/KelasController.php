<?php

namespace App\Http\Controllers;

use App\Exports\SiswaTemplateExport;
use App\Imports\SiswaImport;
use App\Models\Kelas;
use App\Models\Mapel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class KelasController extends Controller
{
    /**
     * Tampilkan daftar semua kelas beserta jumlah siswanya.
     */
    public function index(): View
    {
        $daftarKelas = Kelas::withCount('siswa')
            ->orderByDesc('tahun_ajaran')
            ->orderBy('nama')
            ->get();

        return view('kelas.index', ['daftarKelas' => $daftarKelas]);
    }

    /**
     * Simpan kelas baru dari form tambah kelas.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:50'],
            'tahun_ajaran' => ['required', 'regex:/^\d{4}\/\d{4}$/'],
        ], [
            'tahun_ajaran.regex' => 'Format tahun ajaran harus seperti 2026/2027.',
        ]);

        Kelas::create($data);

        return redirect()->route('kelas.index')->with('status', 'Kelas berhasil ditambahkan.');
    }

    /**
     * Tampilkan detail satu kelas: daftar siswa dan form import Excel.
     */
    public function show(Kelas $kelas): View
    {
        return view('kelas.show', [
            'kelas' => $kelas,
            'daftarSiswa' => $kelas->siswa()->orderBy('nama')->get(),
            'daftarMapel' => Mapel::orderBy('nama')->get(),
            'mapelKelas' => $kelas->mapel()->pluck('mapel.id')->all(),
        ]);
    }

    /**
     * Atur mapel yang diajarkan di kelas ini (boleh sekalian menambah mapel baru).
     */
    public function updateMapel(Request $request, Kelas $kelas): RedirectResponse
    {
        $data = $request->validate([
            'mapel_ids' => ['array'],
            'mapel_ids.*' => ['integer', 'exists:mapel,id'],
            'mapel_baru' => ['nullable', 'string', 'max:50'],
        ]);

        $mapelIds = $data['mapel_ids'] ?? [];

        if (filled($data['mapel_baru'] ?? null)) {
            $mapelIds[] = Mapel::firstOrCreate(['nama' => trim($data['mapel_baru'])])->id;
        }

        $kelas->mapel()->sync($mapelIds);

        return redirect()->route('kelas.show', $kelas)->with('status', 'Mapel kelas berhasil disimpan.');
    }

    /**
     * Import siswa dari file Excel ke kelas ini.
     */
    public function importSiswa(Request $request, Kelas $kelas): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:2048'],
        ]);

        $import = new SiswaImport($kelas);
        Excel::import($import, $request->file('file'));

        return redirect()->route('kelas.show', $kelas)
            ->with('status', "{$import->jumlahDisimpan} siswa berhasil diimport.");
    }

    /**
     * Unduh template Excel kosong untuk import siswa.
     */
    public function templateSiswa(): BinaryFileResponse
    {
        return Excel::download(new SiswaTemplateExport, 'template-siswa.xlsx');
    }
}
