<?php

namespace App\Http\Controllers;

class SiswaC extends Controller
{
    public function index()
    {
        $judul = 'Siswa';

        return view('fitur.layout.siswa', compact('judul'));
    }
}
