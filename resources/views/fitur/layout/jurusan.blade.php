<x-layouts::app :title="$judul">
    <div class="space-y-4">
        <flux:heading size="xl" level="1">{{ strtoupper($judul) }}</flux:heading>
        <flux:breadcrumbs>
            <flux:breadcrumbs.item href="{{ route('dashboard') }}">Dashboard</flux:breadcrumbs.item>
            <flux:breadcrumbs.item>{{ $judul }}</flux:breadcrumbs.item>
        </flux:breadcrumbs>

        <flux:separator variant="subtle" />
    </div>

    <livewire:jurusan-live />
</x-layouts::app>
