<?php

use App\Models\User;
use Livewire\Livewire;

test('identitas untuk tanda tangan cetak rekap bisa disimpan dan isian kosong menjadi null', function () {
    $user = User::factory()->create(['nama_kepala_sekolah' => 'Lama']);
    $this->actingAs($user);

    Livewire::test('pages::settings.identitas')
        ->set('nama_lengkap', 'Budi Santoso, S.Kom.')
        ->set('nip', '198001012005011001')
        ->set('nama_kepala_sekolah', '  ')
        ->set('kota', 'Pemalang')
        ->call('simpan')
        ->assertHasNoErrors();

    expect($user->refresh())
        ->nama_lengkap->toBe('Budi Santoso, S.Kom.')
        ->nip->toBe('198001012005011001')
        ->nama_kepala_sekolah->toBeNull()
        ->kota->toBe('Pemalang');
});

test('kota wajib diisi', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::settings.identitas')
        ->set('kota', '')
        ->call('simpan')
        ->assertHasErrors(['kota' => 'required']);
});

test('halaman identitas ada di menu sidebar dan terisi data tersimpan', function () {
    $this->actingAs(User::factory()->create(['nama_lengkap' => 'Budi Santoso, S.Kom.']));

    $this->get(route('dashboard'))->assertSee(route('identitas.edit'));
    $this->get(route('identitas.edit'))->assertOk()->assertSee('Budi Santoso, S.Kom.');
});
