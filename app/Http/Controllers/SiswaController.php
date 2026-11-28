<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\Siswa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SiswaController extends Controller
{
    /**
     * Tambah satu siswa ke kelas secara manual (tanpa Excel).
     */
    public function store(Request $request, Kelas $kelas): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'nis' => [
                'nullable',
                'string',
                'max:30',
                // NIS tidak boleh dobel di kelas yang sama (siswa yang sudah dihapus tidak dihitung)
                Rule::unique('siswa', 'nis')->where('kelas_id', $kelas->id)->whereNull('deleted_at'),
            ],
        ], [
            'nis.unique' => 'NIS ini sudah dipakai siswa lain di kelas ini.',
        ]);

        $kelas->siswa()->create($data);

        return redirect()->route('kelas.show', $kelas)->with('status', "Siswa {$data['nama']} berhasil ditambahkan.");
    }

    /**
     * Hapus siswa dari kelas. Memakai soft delete, jadi nilainya tidak ikut hilang dari database.
     */
    public function destroy(Kelas $kelas, Siswa $siswa): RedirectResponse
    {
        // Siswa wajib milik kelas di URL, supaya tidak bisa menghapus siswa kelas lain.
        abort_unless($siswa->kelas_id === $kelas->id, 404);

        $siswa->delete();

        return redirect()->route('kelas.show', $kelas)->with('status', "Siswa {$siswa->nama} berhasil dihapus.");
    }
}
