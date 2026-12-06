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

    $this->actingAs(User::factory()->unverified()->make());

    expect(app(MenuFilter::class)->filterGroups($menu))->toBe([]);

    $this->actingAs(User::factory()->make());

    $visibleMenu = app(MenuFilter::class)->filterGroups($menu);

    expect($visibleMenu)->toHaveCount(2)
        ->and($visibleMenu[1]['items'])->toHaveCount(1)
        ->and($visibleMenu[1]['items'][0]['children'][0]['title'])->toBe('Verified report');
});

test('sidebar expands active nested items and bottom bar excludes submenu entries', function () {
    $this->actingAs(User::factory()->make());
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
                    'title' => 'Settings',
                    'icon' => 'cog',
                    'children' => [
                        [
                            'title' => 'Profile',
                            'icon' => 'user',
                            'route' => 'profile.edit',
                            'pattern' => 'profile.edit',
                            'mobile_bottom' => false,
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

    preg_match_all('/<ui-disclosure\\b([^>]*)>/', $response->getContent(), $disclosures);

    expect($disclosures[1])->toHaveCount(2)
        ->and($disclosures[1][0])->toContain('open')
        ->and($disclosures[1][1])->not->toContain('open');

    $mobileNavigation = substr($response->getContent(), strpos($response->getContent(), 'aria-label="Mobile navigation"'));

    expect($mobileNavigation)->toContain('Home')->not->toContain('Analytics');
});
