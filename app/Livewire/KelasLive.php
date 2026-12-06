<?php

namespace App\Livewire;

use App\Models\KelasM;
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

class KelasLive extends Component
{
    use WithPagination;

    public string $search = '';

    #[Locked]
    public ?int $idkelas = null;

    /** @var array<string, mixed> */
    public array $data = [];

    public int $formKey = 0;

    public function mount(): void
    {
        $this->resetFormState();
    }

    public function render(): View
    {
        return view('livewire.kelas-live');
    }

    /** @return LengthAwarePaginator<int, KelasM> */
    public function getKelasProperty(): LengthAwarePaginator
    {
        return KelasM::where(function ($query): void {
            $query->where('nama_kelas', 'like', '%'.$this->search.'%');
        })->paginate(10);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    private function resetFormState(): void
    {
        $this->idkelas = null;
        $this->data = [
            'nama_kelas' => '',
        ];
        $this->formKey++;
        $this->resetValidation();
    }

    public function formTambahKelas(): void
    {
        $this->resetFormState();
        Flux::modal('formKelas')->show();
    }

    public function tambahKelas(): void
    {
        $this->validate([
            'data.nama_kelas' => 'required',
        ], [
            'required' => 'Field wajib di isi.',
        ]);

        $saveData = Arr::only($this->data, ['nama_kelas']);

        KelasM::create($saveData);
        $this->resetFormState();
        Flux::modals()->close();
        LivewireAlert::title('Success')->success()->show();
    }

    public function formUpdateKelas(int $idkelas): void
    {
        $this->resetFormState();
        $model = KelasM::findOrFail($idkelas);
        $this->idkelas = (int) $model->getKey();
        $this->data = $model->only(['nama_kelas']);

        Flux::modal('formKelas')->show();
    }

    public function updateKelas(): void
    {
        $this->validate([
            'data.nama_kelas' => 'required',
        ], [
            'required' => 'Field wajib di isi.',
        ]);

        $saveData = Arr::only($this->data, ['nama_kelas']);

        KelasM::findOrFail($this->idkelas)->update($saveData);
        $this->resetFormState();
        Flux::modals()->close();
        LivewireAlert::title('Success')->success()->show();
    }

    public function confirmDeleteKelas(int $id): void
    {
        LivewireAlert::title('Hapus data?')
            ->withConfirmButton('Delete')
            ->question()
            ->withCancelButton('Cancel')
            ->onConfirm('deleteItem', ['idkelas' => $id])
            ->show();
    }

    /** @param array{idkelas: int} $data */
    public function deleteItem(array $data): void
    {
        KelasM::whereKey($data['idkelas'])->delete();
        $this->resetFormState();
        LivewireAlert::title('Success')->success()->show();
    }
}
