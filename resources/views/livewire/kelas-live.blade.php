<div>
    <flux:modal name="formKelas" class="md:w-lg">
        <form wire:key="form-kelas-{{ $formKey }}" wire:submit="{{ $this->idkelas ? 'updateKelas' : 'tambahKelas' }}" class="space-y-6">
            <div>
                <flux:heading size="lg">@if (!empty($this->idkelas)) Edit @else Tambah @endif Kelas</flux:heading>
                <flux:text class="mt-2">Silahkan lengkapi form dibawah ini.</flux:text>
            </div>

            <flux:input wire:model="data.nama_kelas" label="Nama Kelas" :error="$errors->first('data.nama_kelas')" />

            <div class="flex">
                <flux:spacer />
                <flux:button type="submit" variant="primary">Simpan</flux:button>
            </div>
        </form>
    </flux:modal>

    <div class="space-y-5 mt-5">
        <div class="grid grid-cols-1 gap-3 sm:flex sm:items-center">
            <flux:button variant="primary" color="blue" class="w-full sm:w-auto" wire:click="formTambahKelas">Tambah Kelas</flux:button>
            <div class="w-full sm:ml-auto sm:w-md">
                <flux:input icon="magnifying-glass" placeholder="Search Kelas" class="w-full" wire:model.live.debounce.500ms="search" />
            </div>
        </div>

        <flux:table :paginate="$this->kelas">
            <flux:table.columns>
                <flux:table.column width="5px">No</flux:table.column>
                <flux:table.column>Nama Kelas</flux:table.column>
                <flux:table.column>Actions</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @foreach ($this->kelas as $item)
                    <flux:table.row>
                        <flux:table.cell>{{ $loop->iteration + $this->kelas->firstItem() - 1 }}</flux:table.cell>
                    <flux:table.cell>{{ $item->nama_kelas }}</flux:table.cell>
                        <flux:table.cell>
                            <flux:badge as="button" variant="pill" size="sm" icon="pencil-square" color="sky" wire:click="formUpdateKelas(@js($item->getKey()))">Edit</flux:badge>
                            <flux:badge as="button" variant="pill" size="sm" icon="trash" color="red" wire:click="confirmDeleteKelas(@js($item->getKey()))">Delete</flux:badge>
                        </flux:table.cell>
                    </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>
        {{ $this->kelas->links() }}
    </div>
</div>
