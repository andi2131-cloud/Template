<?php

return [
    [
        'group' => 'Platform',
        'items' => [
            [
                'title' => 'Siswa',
                'label' => 'Siswa',
                'icon' => 'users',
                'route' => 'fitur.siswa',
                'pattern' => 'fitur.siswa',
                'mobile_bottom' => false,
                'middleware' => ['verified'],
            ],
            [
                'title' => 'Pengaturan',
                'icon' => 'cog-6-tooth',
                'children' => [
                    [
                        'title' => 'Kelas',
                        'icon' => 'document-text',
                        'route' => 'fitur.kelas',
                        'pattern' => 'fitur.kelas',
                        'mobile_bottom' => false,
                        'middleware' => ['verified'],
                    ],
                ],
            ],
            [
                'title' => 'Dashboard',
                'icon' => 'home',
                'route' => 'dashboard',
                'pattern' => 'dashboard',
                'mobile_bottom' => true,
                // Custom aliases such as GerbangVerifikasi must implement MenuAccessChecker for safe evaluation.
                'middleware' => ['verified'],
            ],
            [
                'title' => 'Menu Contoh',
                'icon' => 'folder',
                'children' => [
                    [
                        'title' => 'Sub-menu Contoh',
                        'icon' => 'document-text',
                        'route' => '#',
                        'pattern' => '',
                        'mobile_bottom' => false,
                        'middleware' => ['verified', 'testing'],
                    ],
                    [
                        'title' => 'Sub-menu Contoh 2',
                        'icon' => 'document-text',
                        'route' => '#',
                        'pattern' => '',
                        'mobile_bottom' => false,
                        'middleware' => ['verified'],
                    ],
                ],
            ],
        ],
    ],
    [
        'group' => 'Resources',
        'items' => [
            [
                'title' => 'Repository',
                'icon' => 'folder-git-2',
                'route' => 'https://github.com/laravel/livewire-starter-kit',
                'pattern' => '',
                'mobile_bottom' => false,
            ],
            [
                'title' => 'Documentation',
                'icon' => 'book-open-text',
                'route' => 'https://laravel.com/docs/starter-kits#livewire',
                'pattern' => '',
                'mobile_bottom' => false,
            ],
        ],
    ],
];
