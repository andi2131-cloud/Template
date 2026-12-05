@props([
    'expandable' => false,
    'expanded' => true,
    'heading' => null,
    'icon' => null,
])

<?php if ($expandable && $heading) { ?>

<ui-disclosure
    {{ $attributes->class('group/disclosure') }}
    @if ($expanded === true) open @endif
    data-flux-navlist-group
>
    <button
        type="button"
        class="group/disclosure-button mb-[2px] flex h-10 w-full items-center rounded-lg text-zinc-500 hover:bg-zinc-800/5 hover:text-zinc-800 lg:h-8 dark:text-white/80 dark:hover:bg-white/[7%] dark:hover:text-white in-data-flux-sidebar-collapsed-desktop:w-10 in-data-flux-sidebar-collapsed-desktop:justify-center"
    >
        @if ($icon)
            <div class="ps-3 pe-3 in-data-flux-sidebar-collapsed-desktop:ps-0 in-data-flux-sidebar-collapsed-desktop:pe-0">
                <flux:icon :$icon class="size-4! in-data-flux-sidebar-collapsed-desktop:size-5!" />
            </div>
        @endif

        <div class="ps-3 pe-4 in-data-flux-sidebar-collapsed-desktop:hidden">
            <flux:icon.chevron-down class="hidden size-3! group-data-open/disclosure-button:block" />
            <flux:icon.chevron-right class="block size-3! group-data-open/disclosure-button:hidden" />
        </div>

        <span class="text-sm font-medium leading-none in-data-flux-sidebar-collapsed-desktop:hidden">{{ $heading }}</span>
    </button>

    <div class="relative hidden space-y-[2px] ps-7 data-open:block in-data-flux-sidebar-collapsed-desktop:ps-0" @if ($expanded === true) data-open @endif>
        <div class="absolute inset-y-[3px] start-0 ms-4 w-px bg-zinc-200 dark:bg-white/30 in-data-flux-sidebar-collapsed-desktop:hidden"></div>

        {{ $slot }}
    </div>
</ui-disclosure>

<?php } elseif ($heading) { ?>

<div {{ $attributes->class('block space-y-[2px]') }}>
    <div class="px-1 py-2 in-data-flux-sidebar-collapsed-desktop:hidden">
        <div class="text-xs leading-none text-zinc-400">{{ $heading }}</div>
    </div>

    <div>
        {{ $slot }}
    </div>
</div>

<?php } else { ?>

<div {{ $attributes->class('block space-y-[2px]') }}>
    {{ $slot }}
</div>

<?php } ?>
