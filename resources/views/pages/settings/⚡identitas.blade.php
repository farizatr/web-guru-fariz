<?php

use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Identitas')] class extends Component {
    public string $nama_lengkap = '';
    public string $nip = '';
    public string $nama_kepala_sekolah = '';
    public string $nip_kepala_sekolah = '';
    public string $kota = '';

    public function mount(): void
    {
        $user = Auth::user();

        $this->nama_lengkap = $user->nama_lengkap ?? '';
        $this->nip = $user->nip ?? '';
        $this->nama_kepala_sekolah = $user->nama_kepala_sekolah ?? '';
        $this->nip_kepala_sekolah = $user->nip_kepala_sekolah ?? '';
        $this->kota = $user->kota ?? 'Pemalang';
    }

    /**
     * Simpan identitas untuk tanda tangan di halaman cetak rekap. Isian kosong disimpan null (tampil titik-titik).
     */
    public function simpan(): void
    {
        $validated = $this->validate([
            'nama_lengkap' => ['nullable', 'string', 'max:255'],
            'nip' => ['nullable', 'string', 'max:30'],
            'nama_kepala_sekolah' => ['nullable', 'string', 'max:255'],
            'nip_kepala_sekolah' => ['nullable', 'string', 'max:30'],
            'kota' => ['required', 'string', 'max:100'],
        ]);

        Auth::user()->update(array_map(fn (string $isian) => trim($isian) === '' ? null : trim($isian), $validated));

        Flux::toast(variant: 'success', text: 'Identitas disimpan.');
    }
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">Identitas</flux:heading>

    <x-pages::settings.layout heading="Identitas" subheading="Dipakai di bagian tanda tangan saat mencetak rekap nilai.">
        <form wire:submit="simpan" class="my-6 w-full space-y-6">
            <flux:input wire:model="nama_lengkap" label="Nama guru beserta gelar" placeholder="Contoh: Budi Santoso, S.Kom." description="Kalau kosong, memakai nama akun." />
            <flux:input wire:model="nip" label="NIP guru" />
            <flux:input wire:model="nama_kepala_sekolah" label="Nama Kepala Sekolah / Waka Kurikulum" description="Boleh kosong, nanti tampil titik-titik untuk ditulis tangan." />
            <flux:input wire:model="nip_kepala_sekolah" label="NIP Kepala Sekolah / Waka Kurikulum" />
            <flux:input wire:model="kota" label="Kota" required />

            <flux:button variant="primary" type="submit">Simpan</flux:button>
        </form>
    </x-pages::settings.layout>
</section>
