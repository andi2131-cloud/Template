<div>
    <flux:modal name="formJurusan" class="md:w-lg">
        <form wire:submit="{{ $this->idjurusan ? 'updateJurusan' : 'tambahJurusan' }}" class="space-y-6">
            <div>
                <flux:heading size="lg">@if (!empty($this->idjurusan)) Edit @else Tambah @endif Jurusan</flux:heading>
                <flux:text class="mt-2">Silahkan lengkapi form dibawah ini.</flux:text>
            </div>

            <flux:input wire:model="data.nama_jurusan" label="Nama Jurusan" :error="$errors->first('data.nama_jurusan')" />
            <flux:input wire:model="data.inisial_jurusan" label="Inisial Jurusan" :error="$errors->first('data.inisial_jurusan')" />

            <div class="flex">
                <flux:spacer />
                <flux:button type="submit" variant="primary">Simpan</flux:button>
            </div>
        </form>
    </flux:modal>

    <div class="space-y-5 mt-5">
        <div class="grid grid-cols-1 gap-3 sm:flex sm:items-center">
            <flux:modal.trigger name="formJurusan">
                <flux:button variant="primary" color="blue" class="w-full sm:w-auto" wire:click="formTambahJurusan">Tambah Jurusan</flux:button>
            </flux:modal.trigger>
            <div class="w-full sm:ml-auto sm:w-md">
                <flux:input icon="magnifying-glass" placeholder="Search Jurusan" class="w-full" wire:model.live.debounce.500ms="search" />
            </div>
        </div>

        <flux:table :paginate="$this->jurusan">
            <flux:table.columns>
                <flux:table.column width="5px">No</flux:table.column>
                <flux:table.column>Nama Jurusan</flux:table.column>
                <flux:table.column>Inisial Jurusan</flux:table.column>
                <flux:table.column>Actions</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @foreach ($this->jurusan as $item)
                    <flux:table.row>
                        <flux:table.cell>{{ $loop->iteration + $this->jurusan->firstItem() - 1 }}</flux:table.cell>
                    <flux:table.cell>{{ $item->nama_jurusan }}</flux:table.cell>
                    <flux:table.cell>{{ $item->inisial_jurusan }}</flux:table.cell>
                        <flux:table.cell>
                            <flux:badge as="button" variant="pill" size="sm" icon="pencil-square" color="sky" wire:click="formUpdateJurusan(@js($item->getKey()))">Edit</flux:badge>
                            <flux:badge as="button" variant="pill" size="sm" icon="trash" color="red" wire:click="confirmDeleteJurusan(@js($item->getKey()))">Delete</flux:badge>
                        </flux:table.cell>
                    </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>
        {{ $this->jurusan->links() }}
    </div>
</div>
