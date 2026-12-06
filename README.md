# MyTemplate

MyTemplate adalah starter project berbasis Laravel untuk membangun aplikasi dengan Livewire dan Flux UI. Project ini menyediakan autentikasi, navigasi menu yang dapat dikonfigurasi, contoh fitur CRUD, serta Artisan Command untuk membuat dan menghapus fitur.

## Teknologi

- PHP 8.3 atau lebih baru
- Laravel 13
- Livewire 4 dan Flux UI
- Node.js dan npm untuk aset frontend
- Database yang didukung Laravel; konfigurasi bawaan menggunakan SQLite

## Persiapan

Pastikan PHP, Composer, Node.js, dan npm sudah terpasang. Setelah repository di-clone, jalankan dari direktori project:

```bash
composer run setup
```

Script setup akan memasang dependency PHP dan JavaScript, membuat `.env` dari `.env.example` jika belum ada, membuat application key, menjalankan migration, dan membangun aset frontend.

Konfigurasi database dapat diubah pada `.env`. Secara default aplikasi menggunakan SQLite. Untuk MySQL, atur `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` sesuai lingkungan Anda, lalu jalankan:

```bash
php artisan migrate
```

Untuk autentikasi Google, isi `GOOGLE_CLIENT_ID` dan `GOOGLE_CLIENT_SECRET` di `.env`, lalu daftarkan URL callback `${APP_URL}/auth/google/callback` sebagai authorized redirect URI di Google Cloud Console. Nilai `GOOGLE_REDIRECT_URI` pada `.env` harus sesuai dengan URL tersebut.

## Menjalankan aplikasi

Jalankan script pengembangan yang disediakan:

```bash
composer run dev
```

Untuk membangun aset frontend secara terpisah:

```bash
npm run build
```

## Membuat fitur

Gunakan command berikut dengan nama fitur tanpa spasi. Command menormalkan nama menjadi huruf kecil:

```bash
php artisan make:fitur siswa
```

Nama fitur bersifat opsional. Jika dihilangkan, command akan menanyakannya melalui prompt:

```bash
php artisan make:fitur
```

Command akan menanyakan apakah fitur menggunakan template CRUD, nama model, serta penempatan menu. Untuk CRUD, fitur memerlukan model yang sudah ada atau model baru yang dibuat melalui command. Nama model harus menggunakan StudlyCase dan akhiran `M`, misalnya `SiswaM`.

### Model dan kolom

Jika model belum ada, command menawarkan pembuatan model dan migration. Anda dapat menentukan primary key (default `id`) dan memasukkan kolom satu per satu. Masukkan nama kolom kosong untuk mengakhiri input kolom.

Tipe kolom yang didukung:

| Tipe | Bentuk migration |
| --- | --- |
| `string` | `string` |
| `integer` | `integer` |
| `bigInteger` | `bigInteger` |
| `email` | `string` dengan validasi email pada form CRUD |
| `enum` | `enum` dengan pilihan yang dimasukkan saat prompt |
| `text` | `text` |
| `longText` | `longText` |
| `boolean` | `boolean` |
| `date` | `date` |
| `decimal` | `decimal` |

Untuk kolom `enum`, masukkan pilihan yang dipisahkan koma. Contohnya, untuk kolom `status`, ketik `Aktif,Nonaktif` saat diminta daftar pilihan.

Jika menggunakan model yang sudah ada, generator membaca `$primaryKey` dan `$fillable` dari file model. Kolom dari `$fillable` diperlakukan sebagai kolom string oleh generator; sesuaikan aturan validasi atau komponen form hasil generate bila tipe kolom model berbeda.

### Menu utama atau sub-menu

Saat pendaftaran menu, pilih salah satu:

- **Menu utama mandiri:** item ditambahkan sebagai menu tersendiri.
- **Sub-menu:** pilih parent menu yang sudah tersedia atau buat parent baru. Selanjutnya tentukan icon sub-menu, apakah item tampil pada `mobile_bottom`, serta middleware yang digunakan.

Icon menggunakan nama icon Heroicons, misalnya `home`, `folder`, atau `document-text`. Data menu disimpan di `config/menu.php`; route fitur ditambahkan ke `routes/web.php` di dalam grup `auth` dan `verified`.

### Middleware untuk visibilitas menu

Item menu dapat menggunakan key `middleware` untuk ditampilkan hanya kepada pengguna yang memenuhi aturan akses. Middleware kustom harus mengimplementasikan `App\Contracts\MenuAccessChecker` dan menyediakan `allowsMenu(Authenticatable $user): bool`. Kembalikan `true` untuk menampilkan menu dan `false` untuk menyembunyikannya. Contoh berikut menggunakan kolom `status_verifikasi`; sesuaikan nama kolom dan kondisinya dengan aplikasi Anda:

```php
<?php

namespace App\Http\Middleware;

use App\Contracts\MenuAccessChecker;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifikasiAkunMiddleware implements MenuAccessChecker
{
    public function allowsMenu(Authenticatable $user): bool
    {
        return $user instanceof User && $user->status_verifikasi === 'terverifikasi';
    }

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless($user !== null && $this->allowsMenu($user), 403);

        return $next($request);
    }
}
```

Daftarkan alias middleware di `bootstrap/app.php` pada konfigurasi alias yang sudah ada:

```php
use App\Http\Middleware\VerifikasiAkunMiddleware;

// Di dalam ->withMiddleware(...):
$middleware->alias([
    'GerbangVerifikasi' => VerifikasiAkunMiddleware::class,
]);
```

Gunakan alias yang sama pada item menu. Properti `middleware` menerima string atau array; jika berupa array, semua aturan harus lolos agar item ditampilkan. Aturan ini juga dapat dipasang pada submenu:

```php
[
    'title' => 'Laporan',
    'icon' => 'chart-bar',
    'route' => 'reports.index',
    'pattern' => 'reports.*',
    'mobile_bottom' => false,
    'middleware' => ['GerbangVerifikasi'],
],
```

Alias bawaan `verified` juga didukung. Jika alias kustom tidak terdaftar, kelasnya tidak mengimplementasikan `MenuAccessChecker`, pemeriksaan melempar exception, atau `allowsMenu()` mengembalikan `false`, item akan disembunyikan. Parent yang seluruh submenu-nya tidak lolos pemeriksaan juga disembunyikan. Filter ini hanya mengatur tampilan navigasi—lindungi route yang bersangkutan dengan middleware atau otorisasi yang sama agar akses langsung melalui URL juga ditolak.

### File yang dihasilkan

Untuk fitur bernama `siswa`, generator membuat file fitur baru dan mendaftarkan menu serta route:

```text
app/Http/Controllers/SiswaC.php
app/Livewire/SiswaLive.php
resources/views/livewire/siswa-live.blade.php
resources/views/fitur/layout/siswa.blade.php
config/menu.php
routes/web.php
```

Jika model baru dibuat, generator juga membuat `app/Models/SiswaM.php` dan file migration di `database/migrations/`. Nama file Model dan Controller menggunakan StudlyCase agar kapitalisasi file, class, import, dan referensinya konsisten di Linux. Mode CRUD menghasilkan tabel, pencarian, validasi, form modal, pagination, serta operasi tambah, ubah, dan hapus. Mode non-CRUD menghasilkan struktur dasar untuk dikembangkan lebih lanjut.

## Menghapus fitur

Jalankan command dengan nama fitur yang ingin dihapus:

```bash
php artisan make:fitur-delete siswa
```

Nama fitur juga dapat dikosongkan agar diminta melalui prompt:

```bash
php artisan make:fitur-delete
```

Command menampilkan target penghapusan dan meminta konfirmasi utama sebelum mengubah file. Item menu dapat dihapus baik dari menu utama maupun dari `children`; jika parent tidak lagi memiliki sub-menu, command menanyakan apakah parent tersebut ikut dihapus.

Model memiliki konfirmasi tersendiri karena mungkin digunakan fitur lain. Jika migration terkait ditemukan, command juga bertanya apakah migration dan tabel database akan dihapus. Menyetujui pilihan tersebut akan menjalankan rollback migration dan menghapus file migration. Tindakan ini dapat menghapus data tabel secara permanen; buat backup database dan pastikan migration tidak digunakan bersama sebelum menyetujuinya. Menolak konfirmasi migration akan membiarkan migration dan tabel tetap ada.

## Pengujian dan pemeriksaan kode

Jalankan seluruh test:

```bash
php artisan test
```

Atau gunakan script Composer yang menjalankan pemeriksaan format, analisis tipe, dan test:

```bash
composer run test
```

Pemeriksaan format tanpa menjalankan seluruh pipeline:

```bash
composer run lint:check
```

## Struktur penting

```text
app/Console/Commands/       Artisan Command generator dan penghapus fitur
app/Http/Controllers/       Controller halaman
app/Livewire/               Komponen Livewire
app/Models/                 Model Eloquent
config/menu.php             Definisi menu dan sub-menu aplikasi
database/migrations/        Skema database
resources/views/fitur/      Halaman utama fitur
resources/views/livewire/   View komponen Livewire
routes/web.php              Definisi route web
```