@if (! empty($menuItem['children']))
    <flux:navlist.group
        :heading="__($menuItem['title'])"
        expandable
        :expanded="$menuFilter->hasActiveDescendant($menuItem)"
        class="grid"
    >
        @foreach ($menuItem['children'] as $childMenuItem)
            @include('layouts.app.menu-item', ['menuItem' => $childMenuItem, 'menuFilter' => $menuFilter])
        @endforeach
    </flux:navlist.group>
@else
    @php($isExternal = filter_var($menuItem['route'], FILTER_VALIDATE_URL))
    @php($isPlaceholder = $menuItem['route'] === '#')

    @if ($isExternal)
        <flux:navlist.item
            :icon="$menuItem['icon']"
            :href="$menuItem['route']"
            :current="$menuFilter->isCurrent($menuItem)"
            target="_blank"
            rel="noopener noreferrer"
        >
            {{ __($menuItem['title']) }}
        </flux:navlist.item>
    @elseif ($isPlaceholder)
        <flux:navlist.item
            :icon="$menuItem['icon']"
            :href="$menuItem['route']"
            :current="$menuFilter->isCurrent($menuItem)"
        >
            {{ __($menuItem['title']) }}
        </flux:navlist.item>
    @else
        <flux:navlist.item
            :icon="$menuItem['icon']"
            :href="route($menuItem['route'])"
            :current="$menuFilter->isCurrent($menuItem)"
            wire:navigate
        >
            {{ __($menuItem['title']) }}
        </flux:navlist.item>
    @endif
@endif