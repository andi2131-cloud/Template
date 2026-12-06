<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class KelasC extends Controller
{
    public function index(): View
    {
        $judul = 'Kelas';

        return view('fitur.layout.kelas', compact('judul'));
    }
}
