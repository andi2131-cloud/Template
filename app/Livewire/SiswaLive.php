<?php

namespace App\Livewire;

use App\Models\SiswaM;
use Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Arr;
use Jantinnerezo\LivewireAlert\Facades\LivewireAlert;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

// Aktifkan jika digunakan
// use Auth;
// use Illuminate\Support\Facades\Storage;
// use Livewire\WithFileUploads;
// use Livewire\Attributes\Validate;

class SiswaLive extends Component
{
    use WithPagination;

    public string $search = '';

    #[Locked]
    public ?int $idsiswa = null;

    /** @var array<string, mixed> */
    public array $data = [
        'nama_siswa' => '',
        'jk' => '',
        'alamat' => '',
    ];

    public function mount(): void
    {
        $this->resetFormState();
    }

    public function render(): View
    {
        return view('livewire.siswa-live');
    }

    /** @return LengthAwarePaginator<int, SiswaM> */
    public function getSiswaProperty(): LengthAwarePaginator
    {
        return SiswaM::where(function ($query): void {
            $query->where('nama_siswa', 'like', '%'.$this->search.'%');
            $query->orWhere('jk', 'like', '%'.$this->search.'%');
            $query->orWhere('alamat', 'like', '%'.$this->search.'%');
        })->paginate(10);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    private function resetFormState(): void
    {
        $this->idsiswa = null;
        $this->data = [
            'nama_siswa' => '',
            'jk' => '',
            'alamat' => '',
        ];
        $this->resetValidation();
    }

    public function formTambahSiswa(): void
    {
        $this->resetFormState();
        Flux::modal('formSiswa')->show();
    }

    public function tambahSiswa(): void
    {
        $this->validate([
            'data.nama_siswa' => 'required',
            'data.jk' => 'required|in:L,P',
            'data.alamat' => 'required',
        ], [
            'required' => 'Field wajib di isi.',
        ]);

        $saveData = Arr::only($this->data, ['nama_siswa', 'jk', 'alamat']);

        SiswaM::create($saveData);
        $this->resetFormState();
        Flux::modals()->close();
        LivewireAlert::title('Success')->success()->show();
    }

    public function formUpdateSiswa(int $idsiswa): void
    {
        $this->resetFormState();
        $model = SiswaM::findOrFail($idsiswa);
        $this->idsiswa = (int) $model->getKey();
        $this->data = $model->only(['nama_siswa', 'jk', 'alamat']);

        Flux::modal('formSiswa')->show();
    }

    public function updateSiswa(): void
    {
        $this->validate([
            'data.nama_siswa' => 'required',
            'data.jk' => 'required|in:L,P',
            'data.alamat' => 'required',
        ], [
            'required' => 'Field wajib di isi.',
        ]);

        $saveData = Arr::only($this->data, ['nama_siswa', 'jk', 'alamat']);

        SiswaM::findOrFail($this->idsiswa)->update($saveData);
        $this->resetFormState();
        Flux::modals()->close();
        LivewireAlert::title('Success')->success()->show();
    }

    public function confirmDeleteSiswa(int $id): void
    {
        LivewireAlert::title('Hapus data?')
            ->withConfirmButton('Delete')
            ->question()
            ->withCancelButton('Cancel')
            ->onConfirm('deleteItem', ['idsiswa' => $id])
            ->show();
    }

    /** @param array{idsiswa: int} $data */
    public function deleteItem(array $data): void
    {
        SiswaM::whereKey($data['idsiswa'])->delete();
        $this->resetFormState();
        LivewireAlert::title('Success')->success()->show();
    }
}
