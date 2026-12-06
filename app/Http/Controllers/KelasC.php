<?php

namespace App\Http\Controllers;

class KelasC extends Controller
{
    public function index()
    {
        $judul = 'Kelas';

        return view('fitur.layout.kelas', compact('judul'));
    }
}
