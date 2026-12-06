<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiswaM extends Model
{
    protected $table = 'siswa';

    protected $primaryKey = 'idsiswa';

    protected $fillable = ['nama_siswa', 'jk', 'alamat'];

    // Contoh relasi, sesuaikan sebelum digunakan.
    // public function model()
    // {
    //     return $this->belongsTo(ModelM::class, 'idmodel', 'idmodel');
    // }
    //
    // public function models()
    // {
    //     return $this->hasMany(ModelM::class, 'idmodel', 'idmodel');
    // }
}
