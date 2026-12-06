<div>
    <flux:modal name="formSiswa" class="md:w-lg">
        <form wire:key="form-siswa-{{ $formKey }}" wire:submit="{{ $this->idsiswa ? 'updateSiswa' : 'tambahSiswa' }}" class="space-y-6">
            <div>
                <flux:heading size="lg">@if (!empty($this->idsiswa)) Edit @else Tambah @endif Siswa</flux:heading>
                <flux:text class="mt-2">Silahkan lengkapi form dibawah ini.</flux:text>
            </div>

            <flux:input wire:model="data.nama_siswa" label="Nama Siswa"  />
            <flux:radio.group wire:model="data.jk" label="Jk">
                <flux:radio value="L" label="L" />
                <flux:radio value="P" label="P" />
            </flux:radio.group>
            <flux:input wire:model="data.alamat" label="Alamat" :error="$errors->first('data.alamat')" />

            <div class="flex">
                <flux:spacer />
                <flux:button type="submit" variant="primary">Simpan</flux:button>
            </div>
        </form>
    </flux:modal>

    <div class="space-y-5 mt-5">
        <div class="grid grid-cols-1 gap-3 sm:flex sm:items-center">
            <flux:button variant="primary" color="blue" class="w-full sm:w-auto" wire:click="formTambahSiswa">Tambah Siswa</flux:button>
            <div class="w-full sm:ml-auto sm:w-md">
                <flux:input icon="magnifying-glass" placeholder="Search Siswa" class="w-full" wire:model.live.debounce.500ms="search" />
            </div>
        </div>

        <flux:table :paginate="$this->siswa">
            <flux:table.columns>
                <flux:table.column width="5px">No</flux:table.column>
                <flux:table.column>Nama Siswa</flux:table.column>
                <flux:table.column>Jk</flux:table.column>
                <flux:table.column>Alamat</flux:table.column>
                <flux:table.column>Actions</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @foreach ($this->siswa as $item)
                    <flux:table.row>
                        <flux:table.cell>{{ $loop->iteration + $this->siswa->firstItem() - 1 }}</flux:table.cell>
                    <flux:table.cell>{{ $item->nama_siswa }}</flux:table.cell>
                    <flux:table.cell>{{ $item->jk }}</flux:table.cell>
                    <flux:table.cell>{{ $item->alamat }}</flux:table.cell>
                        <flux:table.cell>
                            <flux:badge as="button" variant="pill" size="sm" icon="pencil-square" color="sky" wire:click="formUpdateSiswa(@js($item->getKey()))">Edit</flux:badge>
                            <flux:badge as="button" variant="pill" size="sm" icon="trash" color="red" wire:click="confirmDeleteSiswa(@js($item->getKey()))">Delete</flux:badge>
                        </flux:table.cell>
                    </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>
        {{ $this->siswa->links() }}
    </div>
</div>
