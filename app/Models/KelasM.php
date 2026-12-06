<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KelasM extends Model
{
    protected $table = 'kelas';

    protected $primaryKey = 'idkelas';

    protected $fillable = ['nama_kelas'];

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
