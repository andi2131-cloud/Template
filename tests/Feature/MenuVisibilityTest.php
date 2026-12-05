<?php

use App\Models\User;
use App\Support\MenuFilter;
use Illuminate\Support\Facades\Gate;
use Tests\Fixtures\VerifiedMenuAccessChecker;

test('menu filters evaluate aliases and abilities and hide empty parents and groups', function () {
    app('router')->aliasMiddleware('GerbangVerifikasi', VerifiedMenuAccessChecker::class);
    Gate::define('view-reports', fn (User $user): bool => true);
    Gate::define('manage-reports', fn (User $user): bool => false);

    $menu = [
        [
            'group' => 'Restricted group',
            'middleware' => ['GerbangVerifikasi'],
            'items' => [
                ['title' => 'Restricted link', 'route' => 'dashboard'],
            ],
        ],
        [
            'group' => 'Reports',
            'items' => [
                [
                    'title' => 'Reports parent',
                    'can' => 'view-reports',
                    'children' => [
                        ['title' => 'Verified report', 'route' => 'dashboard', 'middleware' => 'GerbangVerifikasi'],
                    ],
                ],
                [
                    'title' => 'Admin parent',
                    'can' => 'manage-reports',
                    'children' => [
                        ['title' => 'Admin report', 'route' => 'dashboard'],
                    ],
                ],
            ],
        ],
    ];

    $this->actingAs(User::factory()->unverified()->create());

    expect(app(MenuFilter::class)->filterGroups($menu))->toBe([]);

    $this->actingAs(User::factory()->create());

    $visibleMenu = app(MenuFilter::class)->filterGroups($menu);

    expect($visibleMenu)->toHaveCount(2)
        ->and($visibleMenu[1]['items'])->toHaveCount(1)
        ->and($visibleMenu[1]['items'][0]['children'][0]['title'])->toBe('Verified report');
});

test('sidebar expands active nested items and bottom bar excludes submenu entries', function () {
    $this->actingAs(User::factory()->create());
    config(['menu' => [
        [
            'group' => 'Workspace',
            'items' => [
                [
                    'title' => 'Reports',
                    'icon' => 'folder',
                    'children' => [
                        [
                            'title' => 'Analytics',
                            'icon' => 'home',
                            'route' => 'dashboard',
                            'pattern' => 'dashboard',
                            'mobile_bottom' => true,
                        ],
                    ],
                ],
                [
                    'title' => 'Home',
                    'icon' => 'home',
                    'route' => 'dashboard',
                    'pattern' => 'dashboard',
                    'mobile_bottom' => true,
                ],
            ],
        ],
    ]]);

    $response = $this->get(route('dashboard'));

    $response->assertOk()
        ->assertSee('Reports')
        ->assertSee('Analytics')
        ->assertSee('<ui-disclosure', false)
        ->assertSee('open', false);

    $mobileNavigation = substr($response->getContent(), strpos($response->getContent(), 'aria-label="Mobile navigation"'));

    expect($mobileNavigation)->toContain('Home')->not->toContain('Analytics');
});
