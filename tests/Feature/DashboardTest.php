<?php

use App\Models\User;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
    $this->assertMatchesRegularExpression('/\sdata-flux-sidebar-group-dropdown(?:="[^"]*")?(?:\s|>)/', $response->getContent());
    $this->assertDoesNotMatchRegularExpression('/<ui-disclosure\b[^>]*\sopen(?:="[^"]*")?\s[^>]*data-flux-sidebar-group/', $response->getContent());
    $response->assertSee('collapsible="true"', false)
        ->assertSee('Dashboard')
        ->assertSee('Menu Contoh')
        ->assertSee('Sub-menu Contoh')
        ->assertSee('href="#"', false)
        ->assertSee('Repository')
        ->assertSee('Documentation')
        ->assertDontSee('@if=', false)
        ->assertSee('href="http://localhost:8000/dashboard"', false)
        ->assertSee('wire:navigate', false)
        ->assertSee('target="_blank" rel="noopener noreferrer"', false)
        ->assertSee('data-flux-sidebar-item', false)
        ->assertSee('data-flux-sidebar-group-dropdown', false)
        ->assertSee('in-data-flux-sidebar-collapsed-desktop:hidden', false)
        ->assertSee('grid-cols-5', false)
        ->assertSee('pb-20 lg:pb-0', false)
        ->assertSee('data-flux-sidebar-collapse', false)
        ->assertSee('flux-sidebar-toggle', false)
        ->assertSee('data-flux-sidebar-toggle', false);
});
