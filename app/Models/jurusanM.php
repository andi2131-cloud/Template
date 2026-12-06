<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class jurusanM extends Model
{
    protected $table = 'jurusan';

    protected $primaryKey = 'idjurusan';

    protected $fillable = ['nama_jurusan', 'inisial_jurusan'];

    // Contoh relasi, sesuaikan sebelum digunakan.
    // public function model()
    // {
    //     return $this->belongsTo(modelM::class, 'idmodel', 'idmodel');
    // }
    //
    // public function models()
    // {
    //     return $this->hasMany(modelM::class, 'idmodel', 'idmodel');
    // }
}
