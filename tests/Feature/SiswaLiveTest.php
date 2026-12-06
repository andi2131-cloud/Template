<?php

use App\Livewire\JurusanLive;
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
        ->assertSet('formKey', 3);
});

test('opening add after closing an edit form resets the edit id and form data', function () {
    $siswa = SiswaM::create([
        'nama_siswa' => 'Nama Lama',
        'jk' => 'L',
        'alamat' => 'Alamat Lama',
    ]);

    Livewire::test(SiswaLive::class)
        ->call('formUpdateSiswa', $siswa->getKey())
        ->assertSeeHtml('wire:key="form-siswa-2"')
        ->assertDontSeeHtml('@close="modalClosed"')
        ->call('formTambahSiswa')
        ->assertSet('idsiswa', null)
        ->assertSet('data', ['nama_siswa' => '', 'jk' => '', 'alamat' => ''])
        ->assertSet('formKey', 3);
});

test('creating a record clears the form before it is opened again', function () {
    Livewire::test(SiswaLive::class)
        ->set('data.nama_siswa', 'Nama Baru')
        ->set('data.jk', 'P')
        ->set('data.alamat', 'Alamat Baru')
        ->call('tambahSiswa')
        ->assertSet('idsiswa', null)
        ->assertSet('data', ['nama_siswa' => '', 'jk' => '', 'alamat' => ''])
        ->assertSet('formKey', 2)
        ->call('formTambahSiswa')
        ->assertSet('idsiswa', null)
        ->assertSet('data', ['nama_siswa' => '', 'jk' => '', 'alamat' => ''])
        ->assertSet('formKey', 3);
});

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
        ->assertSet('data', ['nama_siswa' => '', 'jk' => '', 'alamat' => ''])
        ->assertSet('formKey', 3);

    expect($siswa->fresh()->only(['nama_siswa', 'jk', 'alamat']))
        ->toBe(['nama_siswa' => 'Nama Baru', 'jk' => 'P', 'alamat' => 'Alamat Baru']);
});

test('jurusan and kelas CRUD forms use explicit reset defaults and keyed forms', function () {
    foreach ([
        [JurusanLive::class, 'jurusan', 'formTambahJurusan', ['nama_jurusan' => '', 'inisial_jurusan' => '']],
        [KelasLive::class, 'kelas', 'formTambahKelas', ['nama_kelas' => '']],
    ] as [$componentClass, $feature, $addMethod, $defaults]) {
        Livewire::test($componentClass)
            ->assertSet('data', $defaults)
            ->assertSet('formKey', 1)
            ->assertSeeHtml('wire:key="form-'.$feature.'-1"')
            ->call($addMethod)
            ->assertSet('data', $defaults)
            ->assertSet('formKey', 2)
            ->assertSeeHtml('wire:key="form-'.$feature.'-2"')
            ->assertDontSeeHtml('@close="modalClosed"');
    }
});
