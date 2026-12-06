<?php

use App\Livewire\KelasLive;
use App\Livewire\SiswaLive;
use App\Models\SiswaM;
use Livewire\Livewire;

test('opening the add form after editing resets the id and form data', function () {
    $siswa = SiswaM::create([
        'nama_siswa' => 'Nama Lama',
        'jk' => 'L',
        'alamat' => 'Alamat Lama',
    ]);

    Livewire::test(SiswaLive::class)
        ->call('formUpdateSiswa', $siswa->getKey())
        ->assertSet('idsiswa', $siswa->getKey())
        ->assertSet('data.nama_siswa', 'Nama Lama')
        ->call('formTambahSiswa')
        ->assertSet('idsiswa', null)
        ->assertSet('data', ['nama_siswa' => '', 'jk' => '', 'alamat' => ''])
        ->assertDontSeeHtml('wire:key="form-siswa-')
        ->assertDontSeeHtml('formKey');
})->skip(
    ! class_exists(SiswaLive::class) || ! class_exists(SiswaM::class),
    'Siswa CRUD feature is not present in this checkout.',
);

test('opening add after closing an edit form resets the edit id and form data', function () {
    $siswa = SiswaM::create([
        'nama_siswa' => 'Nama Lama',
        'jk' => 'L',
        'alamat' => 'Alamat Lama',
    ]);

    Livewire::test(SiswaLive::class)
        ->call('formUpdateSiswa', $siswa->getKey())
        ->assertSet('idsiswa', $siswa->getKey())
        ->assertDontSeeHtml('@close="modalClosed"')
        ->call('formTambahSiswa')
        ->assertSet('idsiswa', null)
        ->assertSet('data', ['nama_siswa' => '', 'jk' => '', 'alamat' => ''])
        ->assertDontSeeHtml('wire:key="form-siswa-')
        ->assertDontSeeHtml('formKey');
})->skip(
    ! class_exists(SiswaLive::class) || ! class_exists(SiswaM::class),
    'Siswa CRUD feature is not present in this checkout.',
);

test('creating a record clears the form before it is opened again', function () {
    Livewire::test(SiswaLive::class)
        ->set('data.nama_siswa', 'Nama Baru')
        ->set('data.jk', 'P')
        ->set('data.alamat', 'Alamat Baru')
        ->call('tambahSiswa')
        ->assertSet('idsiswa', null)
        ->assertSet('data', ['nama_siswa' => '', 'jk' => '', 'alamat' => ''])
        ->call('formTambahSiswa')
        ->assertSet('idsiswa', null)
        ->assertSet('data', ['nama_siswa' => '', 'jk' => '', 'alamat' => ''])
        ->assertDontSeeHtml('wire:key="form-siswa-')
        ->assertDontSeeHtml('formKey');
})->skip(
    ! class_exists(SiswaLive::class) || ! class_exists(SiswaM::class),
    'Siswa CRUD feature is not present in this checkout.',
);

test('updating a record clears the form state after saving', function () {
    $siswa = SiswaM::create([
        'nama_siswa' => 'Nama Lama',
        'jk' => 'L',
        'alamat' => 'Alamat Lama',
    ]);

    Livewire::test(SiswaLive::class)
        ->call('formUpdateSiswa', $siswa->getKey())
        ->set('data.nama_siswa', 'Nama Baru')
        ->set('data.jk', 'P')
        ->set('data.alamat', 'Alamat Baru')
        ->call('updateSiswa')
        ->assertSet('idsiswa', null)
        ->assertSet('data', ['nama_siswa' => '', 'jk' => '', 'alamat' => '']);

    expect($siswa->fresh()->only(['nama_siswa', 'jk', 'alamat']))
        ->toBe(['nama_siswa' => 'Nama Baru', 'jk' => 'P', 'alamat' => 'Alamat Baru']);
})->skip(
    ! class_exists(SiswaLive::class) || ! class_exists(SiswaM::class),
    'Siswa CRUD feature is not present in this checkout.',
);

test('kelas CRUD form uses explicit reset defaults without a keyed form', function () {
    Livewire::test(KelasLive::class)
        ->assertSet('data', ['nama_kelas' => ''])
        ->assertDontSeeHtml('wire:key="form-kelas-')
        ->assertDontSeeHtml('formKey')
        ->call('formTambahKelas')
        ->assertSet('data', ['nama_kelas' => ''])
        ->assertDontSeeHtml('wire:key="form-kelas-')
        ->assertDontSeeHtml('formKey')
        ->assertDontSeeHtml('@close="modalClosed"');
})->skip(
    ! class_exists(KelasLive::class),
    'Kelas CRUD feature is not present in this checkout.',
);
