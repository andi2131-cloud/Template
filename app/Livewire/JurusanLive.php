<?php

namespace App\Livewire;

use App\Models\jurusanM;
use Illuminate\Support\Arr;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;
use Flux;
use Jantinnerezo\LivewireAlert\Facades\LivewireAlert;

// Aktifkan jika digunakan
//use Auth;
//use Illuminate\Support\Facades\Storage;
//use Livewire\WithFileUploads;
//use Livewire\Attributes\Validate;

class JurusanLive extends Component
{
    use WithPagination;

    public string $search = '';

    #[Locked]
    public $idjurusan;

    public $data = [];

    public function mount(): void
    {
        $this->idjurusan = null;
        $this->data = [];
    }

    public function render()
    {
        return view('livewire.jurusan-live');
    }

    public function getJurusanProperty()
    {
        return jurusanM::where(function ($query): void {
            $query->where('nama_jurusan', 'like', '%' . $this->search . '%');
            $query->orWhere('inisial_jurusan', 'like', '%' . $this->search . '%');
        })->paginate(10);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function formTambahJurusan(): void
    {
        $this->reset('idjurusan', 'data');
        Flux::modal('formJurusan')->show();
    }

    public function tambahJurusan(): void
    {
        $this->validate([
            'data.nama_jurusan' => 'required',
            'data.inisial_jurusan' => 'required',
        ], [
            "required" => "Field wajib di isi.",
        ]);

        $saveData = Arr::only($this->data, ['nama_jurusan', 'inisial_jurusan']);

        jurusanM::create($saveData);
        $this->reset('idjurusan', 'data');
        Flux::modals()->close();
        LivewireAlert::title('Success')->success()->show();
    }

    public function formUpdateJurusan($idjurusan): void
    {
        $this->reset('idjurusan', 'data');
        $model = jurusanM::findOrFail($idjurusan);
        $this->idjurusan = $model->getKey();
        $this->data = $model->only(['nama_jurusan', 'inisial_jurusan']);

        Flux::modal('formJurusan')->show();
    }

    public function updateJurusan(): void
    {
        $this->validate([
            'data.nama_jurusan' => 'required',
            'data.inisial_jurusan' => 'required',
        ], [
            "required" => "Field wajib di isi.",
        ]);

        $saveData = Arr::only($this->data, ['nama_jurusan', 'inisial_jurusan']);

        jurusanM::findOrFail($this->idjurusan)->update($saveData);
        $this->reset('idjurusan', 'data');
        Flux::modals()->close();
        LivewireAlert::title('Success')->success()->show();
    }

    public function confirmDeleteJurusan($idjurusan): void
    {
        $this->idjurusan = $idjurusan;

        LivewireAlert::title('Hapus data?')
            ->withConfirmButton('Delete')
            ->question()
            ->withCancelButton('Cancel')
            ->onConfirm('deleteItem', ['idjurusan' => $this->idjurusan])
            ->show();
    }

    public function deleteItem(array $data): void
    {
        jurusanM::whereKey($data['idjurusan'])->delete();
        $this->reset('idjurusan', 'data');
        LivewireAlert::title('Success')->success()->show();
    }
}
