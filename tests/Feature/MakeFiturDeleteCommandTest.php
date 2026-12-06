<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Process\Process;

function makeFiturDeleteTestProject(): array
{
    $originalBasePath = base_path();
    $testRoot = storage_path('framework/testing/make-fitur-delete-'.uniqid());

    foreach ([
        'app/Models',
        'app/Http/Controllers',
        'app/Livewire',
        'config',
        'database/migrations',
        'resources/views/livewire',
        'resources/views/fitur/layout',
        'routes',
    ] as $directory) {
        File::ensureDirectoryExists($testRoot.'/'.$directory);
    }

    app()->setBasePath($testRoot);

    return [$originalBasePath, $testRoot];
}

function restoreMakeFiturDeleteTestProject(string $originalBasePath, string $testRoot): void
{
    app()->setBasePath($originalBasePath);
    File::deleteDirectory($testRoot);
}

test('make fitur-delete removes the user feature only after confirmation', function () {
    [$originalBasePath, $testRoot] = makeFiturDeleteTestProject();
    $menuPath = $testRoot.'/config/menu.php';
    $routesPath = $testRoot.'/routes/web.php';
    $migrationPath = $testRoot.'/database/migrations/0001_01_01_000000_create_users_table.php';

    File::put($testRoot.'/app/Models/userM.php', "<?php\nclass userM { protected \$table = 'users'; }\n");
    File::put($testRoot.'/app/Http/Controllers/userC.php', "<?php\nclass userC {}\n");
    File::put($testRoot.'/app/Http/Controllers/UserC.php', "<?php\nclass UserC {}\n");
    File::put($testRoot.'/app/Livewire/UserLive.php', "<?php\nclass UserLive {}\n");
    File::put($testRoot.'/resources/views/livewire/user-live.blade.php', '<div></div>');
    File::put($testRoot.'/resources/views/fitur/layout/user.blade.php', '<div>User</div>');
    File::put($migrationPath, "<?php\nSchema::create('users', function () {});\n");
    File::put($menuPath, <<<'PHP'
<?php

return [
    [
        'group' => 'Platform',
        'items' => [
            [
                'title' => 'User',
                'route' => '#',
                'pattern' => 'fitur.user.*',
            ],
            [
                'title' => 'Siswa',
                'route' => 'fitur.siswa',
                'pattern' => 'fitur.siswa',
            ],
        ],
    ],
];
PHP);
    File::put($routesPath, <<<'PHP'
<?php

use App\Http\Controllers\userC;
use App\Http\Controllers\UserC;
use App\Http\Controllers\SiswaC;
use Illuminate\Support\Facades\Route;

Route::get('user', [userC::class, 'index'])->name('fitur.user');
Route::get('user-canonical', [UserC::class, 'index'])->name('fitur.user.canonical');
Route::get('siswa', [SiswaC::class, 'index'])->name('fitur.siswa');
PHP);

    try {
        $this->artisan('make:fitur-delete', ['nama' => 'user'])
            ->expectsConfirmation('Apakah Anda yakin ingin menghapus seluruh file dan konfigurasi fitur User? Tindakan ini tidak dapat dibatalkan.', 'yes')
            ->expectsConfirmation('Apakah Anda yakin ingin menghapus Model userM?', 'no')
            ->assertExitCode(0);

        expect(File::exists($testRoot.'/app/Models/userM.php'))->toBeTrue()
            ->and(File::exists($testRoot.'/app/Http/Controllers/userC.php'))->toBeFalse()
            ->and(File::exists($testRoot.'/app/Http/Controllers/UserC.php'))->toBeFalse()
            ->and(File::exists($testRoot.'/app/Livewire/UserLive.php'))->toBeFalse()
            ->and(File::exists($testRoot.'/resources/views/livewire/user-live.blade.php'))->toBeFalse()
            ->and(File::exists($testRoot.'/resources/views/fitur/layout/user.blade.php'))->toBeFalse()
            ->and(File::exists($migrationPath))->toBeTrue()
            ->and(File::get($menuPath))->not->toContain('fitur.user')
            ->and(File::get($menuPath))->toContain('fitur.siswa')
            ->and(File::get($routesPath))->not->toContain('userC', 'UserC', 'fitur.user', 'fitur.user.canonical')
            ->and(File::get($routesPath))->toContain('SiswaC', 'fitur.siswa');

        foreach ([$menuPath, $routesPath] as $phpFile) {
            expect(shell_exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($phpFile).' 2>&1'))->toContain('No syntax errors detected');
        }
    } finally {
        restoreMakeFiturDeleteTestProject($originalBasePath, $testRoot);
    }
});

test('make fitur-delete leaves all targets unchanged when the main confirmation is declined', function () {
    [$originalBasePath, $testRoot] = makeFiturDeleteTestProject();
    $controllerPath = $testRoot.'/app/Http/Controllers/ReportsC.php';
    $menuPath = $testRoot.'/config/menu.php';
    $routesPath = $testRoot.'/routes/web.php';

    File::put($controllerPath, "<?php\nclass ReportsC {}\n");
    File::put($menuPath, "<?php\nreturn [['items' => [['route' => 'fitur.reports', 'pattern' => 'fitur.reports']]]];\n");
    File::put($routesPath, "<?php\nuse App\\Http\\Controllers\\ReportsC;\nRoute::get('reports', [ReportsC::class, 'index'])->name('fitur.reports');\n");

    try {
        $this->artisan('make:fitur-delete', ['nama' => 'reports'])
            ->expectsConfirmation('Apakah Anda yakin ingin menghapus seluruh file dan konfigurasi fitur Reports? Tindakan ini tidak dapat dibatalkan.', 'no')
            ->assertExitCode(0);

        expect(File::exists($controllerPath))->toBeTrue()
            ->and(File::get($menuPath))->toContain('fitur.reports')
            ->and(File::get($routesPath))->toContain('ReportsC', 'fitur.reports');
    } finally {
        restoreMakeFiturDeleteTestProject($originalBasePath, $testRoot);
    }
});

test('make fitur-delete rolls back and deletes confirmed migration and model files', function () {
    [$originalBasePath, $testRoot] = makeFiturDeleteTestProject();
    $modelPath = $testRoot.'/app/Models/InventoryM.php';
    $migrationPath = $testRoot.'/database/migrations/2026_12_06_100001_create_inventory_items_table.php';

    File::put($modelPath, "<?php\nclass InventoryM { protected \$table = 'inventory_items'; }\n");
    File::put($migrationPath, <<<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_items', function (Blueprint $table): void {
            $table->id();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_items');
    }
};
PHP);
    File::put($testRoot.'/config/menu.php', "<?php\nreturn [];\n");
    File::put($testRoot.'/routes/web.php', "<?php\n");

    try {
        $this->artisan('migrate', [
            '--path' => 'database/migrations/2026_12_06_100001_create_inventory_items_table.php',
            '--force' => true,
        ])->assertExitCode(0);

        expect(Schema::hasTable('inventory_items'))->toBeTrue()
            ->and(DB::table('migrations')->where('migration', '2026_12_06_100001_create_inventory_items_table')->exists())->toBeTrue();

        $this->artisan('make:fitur-delete', ['nama' => 'inventory'])
            ->expectsConfirmation('Apakah Anda yakin ingin menghapus seluruh file dan konfigurasi fitur Inventory? Tindakan ini tidak dapat dibatalkan.', 'yes')
            ->expectsConfirmation('Apakah Anda ingin menghapus file migration dan menghilangkan tabelnya dari database?', 'yes')
            ->expectsConfirmation('Apakah Anda yakin ingin menghapus Model InventoryM?', 'yes')
            ->assertExitCode(0);

        expect(File::exists($modelPath))->toBeFalse()
            ->and(File::exists($migrationPath))->toBeFalse()
            ->and(Schema::hasTable('inventory_items'))->toBeFalse()
            ->and(DB::table('migrations')->where('migration', '2026_12_06_100001_create_inventory_items_table')->exists())->toBeFalse();
    } finally {
        restoreMakeFiturDeleteTestProject($originalBasePath, $testRoot);
    }
});

test('make fitur-delete rolls back a feature migration outside the latest batch', function () {
    [$originalBasePath, $testRoot] = makeFiturDeleteTestProject();
    $modelPath = $testRoot.'/app/Models/InventoryM.php';
    $migrationPath = $testRoot.'/database/migrations/2026_12_06_100003_create_inventory_items_table.php';
    $laterMigrationPath = $testRoot.'/database/migrations/2026_12_06_100004_create_audit_logs_table.php';
    $migrationName = basename($migrationPath, '.php');
    $laterMigrationName = basename($laterMigrationPath, '.php');

    File::put($modelPath, "<?php\nclass InventoryM { protected \$table = 'inventory_items'; }\n");
    File::put($migrationPath, <<<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_items', function (Blueprint $table): void {
            $table->id();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_items');
    }
};
PHP);
    File::put($laterMigrationPath, <<<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
PHP);
    File::put($testRoot.'/config/menu.php', "<?php\nreturn [];\n");
    File::put($testRoot.'/routes/web.php', "<?php\n");

    try {
        $this->artisan('migrate', [
            '--path' => 'database/migrations/'.basename($migrationPath),
            '--force' => true,
        ])->assertExitCode(0);
        $this->artisan('migrate', [
            '--path' => 'database/migrations/'.basename($laterMigrationPath),
            '--force' => true,
        ])->assertExitCode(0);

        expect(DB::table('migrations')->where('migration', $migrationName)->value('batch'))
            ->toBeLessThan(DB::table('migrations')->where('migration', $laterMigrationName)->value('batch'));

        $this->artisan('make:fitur-delete', ['nama' => 'inventory'])
            ->expectsConfirmation('Apakah Anda yakin ingin menghapus seluruh file dan konfigurasi fitur Inventory? Tindakan ini tidak dapat dibatalkan.', 'yes')
            ->expectsConfirmation('Apakah Anda ingin menghapus file migration dan menghilangkan tabelnya dari database?', 'yes')
            ->expectsConfirmation('Apakah Anda yakin ingin menghapus Model InventoryM?', 'yes')
            ->assertExitCode(0);

        expect(File::exists($migrationPath))->toBeFalse()
            ->and(Schema::hasTable('inventory_items'))->toBeFalse()
            ->and(DB::table('migrations')->where('migration', $migrationName)->exists())->toBeFalse()
            ->and(Schema::hasTable('audit_logs'))->toBeTrue()
            ->and(DB::table('migrations')->where('migration', $laterMigrationName)->exists())->toBeTrue();
    } finally {
        Schema::dropIfExists('inventory_items');
        Schema::dropIfExists('audit_logs');
        DB::table('migrations')->whereIn('migration', [$migrationName, $laterMigrationName])->delete();
        restoreMakeFiturDeleteTestProject($originalBasePath, $testRoot);
    }
});

test('make fitur-delete drops an existing feature table when its migration is pending', function () {
    [$originalBasePath, $testRoot] = makeFiturDeleteTestProject();
    $modelPath = $testRoot.'/app/Models/InventoryM.php';
    $migrationPath = $testRoot.'/database/migrations/2026_12_06_100002_create_inventory_items_table.php';
    $migrationName = basename($migrationPath, '.php');

    File::put($modelPath, "<?php\nclass InventoryM\n{\n    protected \$table = 'inventory_items';\n}\n");
    File::put($migrationPath, <<<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_items', function (Blueprint $table): void {
            $table->id();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_items');
    }
};
PHP);
    File::put($testRoot.'/config/menu.php', "<?php\nreturn [];\n");
    File::put($testRoot.'/routes/web.php', "<?php\n");
    Schema::create('inventory_items', function (Blueprint $table): void {
        $table->id();
    });

    try {
        expect(DB::table('migrations')->where('migration', $migrationName)->exists())->toBeFalse();

        $this->artisan('make:fitur-delete', ['nama' => 'inventory'])
            ->expectsConfirmation('Apakah Anda yakin ingin menghapus seluruh file dan konfigurasi fitur Inventory? Tindakan ini tidak dapat dibatalkan.', 'yes')
            ->expectsConfirmation('Apakah Anda ingin menghapus file migration dan menghilangkan tabelnya dari database?', 'yes')
            ->expectsConfirmation('Apakah Anda yakin ingin menghapus Model InventoryM?', 'yes')
            ->assertExitCode(0);

        expect(File::exists($migrationPath))->toBeFalse()
            ->and(Schema::hasTable('inventory_items'))->toBeFalse()
            ->and(DB::table('migrations')->where('migration', $migrationName)->exists())->toBeFalse();
    } finally {
        Schema::dropIfExists('inventory_items');
        restoreMakeFiturDeleteTestProject($originalBasePath, $testRoot);
    }
});

test('make fitur-delete removes a submenu and keeps its non-empty parent', function () {
    [$originalBasePath, $testRoot] = makeFiturDeleteTestProject();
    $menuPath = $testRoot.'/config/menu.php';
    File::put($menuPath, <<<'PHP'
<?php

return [
    [
        'group' => 'Platform',
        'items' => [
            [
                'title' => 'Master Data',
                'icon' => 'folder',
                'children' => [
                    ['title' => 'Course', 'route' => 'fitur.course', 'pattern' => 'fitur.course*'],
                    ['title' => 'Siswa', 'route' => 'fitur.siswa', 'pattern' => 'fitur.siswa*'],
                ],
            ],
        ],
    ],
];
PHP);
    File::put($testRoot.'/routes/web.php', "<?php\n");

    try {
        $this->artisan('make:fitur-delete', ['nama' => 'course'])
            ->expectsConfirmation('Apakah Anda yakin ingin menghapus seluruh file dan konfigurasi fitur Course? Tindakan ini tidak dapat dibatalkan.', 'yes')
            ->assertExitCode(0);

        $menu = require $menuPath;

        expect($menu[0]['items'][0]['title'])->toBe('Master Data')
            ->and($menu[0]['items'][0]['children'])->toHaveCount(1)
            ->and($menu[0]['items'][0]['children'][0]['route'])->toBe('fitur.siswa');

        $process = new Process([PHP_BINARY, '-l', $menuPath]);
        $process->run();

        expect($process->isSuccessful())->toBeTrue($process->getErrorOutput().$process->getOutput());
    } finally {
        restoreMakeFiturDeleteTestProject($originalBasePath, $testRoot);
    }
});

test('make fitur-delete prompts before removing an empty parent menu', function () {
    [$originalBasePath, $testRoot] = makeFiturDeleteTestProject();
    $menuPath = $testRoot.'/config/menu.php';
    File::put($menuPath, <<<'PHP'
<?php

return [
    [
        'group' => 'Platform',
        'items' => [
            [
                'title' => 'Master Data',
                'icon' => 'folder',
                'children' => [
                    ['title' => 'Course', 'route' => 'fitur.course', 'pattern' => 'fitur.course*'],
                ],
            ],
        ],
    ],
];
PHP);
    File::put($testRoot.'/routes/web.php', "<?php\n");

    try {
        $this->artisan('make:fitur-delete', ['nama' => 'course'])
            ->expectsConfirmation('Apakah Anda yakin ingin menghapus seluruh file dan konfigurasi fitur Course? Tindakan ini tidak dapat dibatalkan.', 'yes')
            ->expectsConfirmation("Sub-menu pada parent 'Master Data' akan kosong. Apakah parent menu tersebut ikut dihapus?", 'no')
            ->assertExitCode(0);

        $menu = require $menuPath;

        expect($menu[0]['items'][0]['title'])->toBe('Master Data')
            ->and($menu[0]['items'][0]['children'])->toBe([]);

        $process = new Process([PHP_BINARY, '-l', $menuPath]);
        $process->run();

        expect($process->isSuccessful())->toBeTrue($process->getErrorOutput().$process->getOutput());
    } finally {
        restoreMakeFiturDeleteTestProject($originalBasePath, $testRoot);
    }
});

test('make fitur-delete removes an empty parent menu when confirmed', function () {
    [$originalBasePath, $testRoot] = makeFiturDeleteTestProject();
    $menuPath = $testRoot.'/config/menu.php';
    File::put($menuPath, <<<'PHP'
<?php

return [
    [
        'group' => 'Platform',
        'items' => [
            [
                'title' => 'Master Data',
                'icon' => 'folder',
                'children' => [
                    ['title' => 'Course', 'route' => 'fitur.course', 'pattern' => 'fitur.course*'],
                ],
            ],
            ['title' => 'Dashboard', 'route' => 'dashboard', 'pattern' => 'dashboard'],
        ],
    ],
];
PHP);
    File::put($testRoot.'/routes/web.php', "<?php\n");

    try {
        $this->artisan('make:fitur-delete', ['nama' => 'course'])
            ->expectsConfirmation('Apakah Anda yakin ingin menghapus seluruh file dan konfigurasi fitur Course? Tindakan ini tidak dapat dibatalkan.', 'yes')
            ->expectsConfirmation("Sub-menu pada parent 'Master Data' akan kosong. Apakah parent menu tersebut ikut dihapus?", 'yes')
            ->assertExitCode(0);

        $menu = require $menuPath;

        expect($menu[0]['items'])->toHaveCount(1)
            ->and($menu[0]['items'][0]['title'])->toBe('Dashboard');

        $process = new Process([PHP_BINARY, '-l', $menuPath]);
        $process->run();

        expect($process->isSuccessful())->toBeTrue($process->getErrorOutput().$process->getOutput());
    } finally {
        restoreMakeFiturDeleteTestProject($originalBasePath, $testRoot);
    }
});
