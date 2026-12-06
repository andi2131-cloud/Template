<?php

namespace App\Http\Controllers;

class jurusanC extends Controller
{
    public function index()
    {
        $judul = 'Jurusan';

        return view('fitur.layout.jurusan', compact('judul'));
    }
}
