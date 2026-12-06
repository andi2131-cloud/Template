<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class SiswaC extends Controller
{
    public function index(): View
    {
        $judul = 'Siswa';

        return view('fitur.layout.siswa', compact('judul'));
    }
}
