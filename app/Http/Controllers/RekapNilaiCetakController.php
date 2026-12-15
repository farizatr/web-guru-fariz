<?php

namespace App\Http\Controllers;

use App\Models\JenisPenilaian;
use App\Models\Kelas;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RekapNilaiCetakController extends Controller
{
    /**
     * Halaman cetak rekap nilai satu kelas, mapel, dan semester. Dicetak lewat dialog Print browser.
     */
    public function __invoke(Request $request): View
    {
        $validated = $request->validate([
            'kelas' => ['required', 'integer'],
            'mapel' => ['required', 'integer'],
            'semester' => ['required', Rule::in(['ganjil', 'genap'])],
        ]);

        $kelas = Kelas::findOrFail($request->integer('kelas'));
        $mapel = $kelas->mapel()->findOrFail($request->integer('mapel'));
        $semester = Str::ucfirst($validated['semester']);
        $daftarTugas = $kelas->tugasUntukMapel($mapel->id, $validated['semester'])->load('jenisPenilaian');

        return view('nilai.cetak-rekap', [
            'kelas' => $kelas,
            'mapel' => $mapel,
            'semester' => $semester,
            'daftarTugas' => $daftarTugas,
            'kolomJenis' => JenisPenilaian::untukRekap($daftarTugas),
            'rekap' => $kelas->rekapNilai($daftarTugas),
            'guru' => $request->user(),
            'tanggalCetak' => now()->settings(['locale' => 'id'])->translatedFormat('j F Y'),
            // Dipakai browser sebagai nama file saat "Save as PDF"
            'judulDokumen' => collect(['Rekap_Nilai', $kelas->nama, $mapel->nama, $semester])
                ->map(fn (string $bagian) => trim(preg_replace('/[^A-Za-z0-9]+/', '_', $bagian), '_'))
                ->join('_'),
        ]);
    }
}
