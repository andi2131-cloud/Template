<?php

use App\Models\User;
use App\Support\MenuFilter;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();

    $menuFilter = app(MenuFilter::class);
    $visibleItems = collect($menuFilter->filterGroups(config('menu', [])))
        ->flatMap(fn (array $group): array => $group['items']);
    $submenuParents = $visibleItems->filter(fn (array $item): bool => ! empty($item['children']));

    if ($submenuParents->isNotEmpty()) {
        $this->assertMatchesRegularExpression('/\sdata-flux-sidebar-group-dropdown(?:="[^"]*")?(?:\s|>)/', $response->getContent());
    }

    if ($submenuParents->contains(fn (array $item): bool => ! $menuFilter->hasActiveDescendant($item))) {
        $this->assertDoesNotMatchRegularExpression('/<ui-disclosure\b[^>]*\sopen(?:="[^"]*")?\s[^>]*data-flux-sidebar-group/', $response->getContent());
    }

    $response->assertSee('collapsible="true"', false)
        ->assertSee('Dashboard')
        ->assertSee('Repository')
        ->assertSee('Documentation')
        ->assertDontSee('@if=', false)
        ->assertSee('href="http://localhost:8000/dashboard"', false)
        ->assertSee('wire:navigate', false)
        ->assertSee('target="_blank" rel="noopener noreferrer"', false)
        ->assertSee('data-flux-sidebar-item', false)
        ->assertSee('in-data-flux-sidebar-collapsed-desktop:hidden', false)
        ->assertSee('grid-cols-5', false)
        ->assertSee('pb-20 lg:pb-0', false)
        ->assertSee('data-flux-sidebar-collapse', false)
        ->assertSee('flux-sidebar-toggle', false)
        ->assertSee('data-flux-sidebar-toggle', false);
});
