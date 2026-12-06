<?php

use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

test('make fitur generates a CRUD feature, model, migration, route, and menu item', function () {
    $originalBasePath = base_path();
    $testRoot = storage_path('framework/testing/make-fitur-'.uniqid());
    File::ensureDirectoryExists($testRoot.'/routes');
    File::ensureDirectoryExists($testRoot.'/config');
    File::put($testRoot.'/routes/web.php', "<?php\n\nuse Illuminate\\Support\\Facades\\Route;\n\nRoute::middleware(['auth', 'verified'])->group(function () {\n    // new fitur\n});\n");
    File::put($testRoot.'/config/menu.php', "<?php\n\nreturn [\n    [\n        'group' => 'Platform',\n        'items' => [\n        ],\n    ],\n];\n");
    app()->setBasePath($testRoot);

    try {
        $this->artisan('make:fitur', ['nama' => 'inventory'])
            ->expectsConfirmation('Apakah fitur ini menggunakan template CRUD?', 'yes')
            ->expectsQuestion('Nama Model yang akan digunakan', 'inventoryM')
            ->expectsQuestion('Nama Model yang akan digunakan', 'InventoryM')
            ->expectsConfirmation('Model InventoryM belum ditemukan. Buat Model dan Migration baru?', 'yes')
            ->expectsQuestion('Nama Primary Key', 'id')
            ->expectsQuestion('Nama atribut/kolom (kosong untuk selesai)', 'name')
            ->expectsQuestion("Tipe data untuk kolom 'name'", 'string')
            ->expectsQuestion('Nama atribut/kolom (kosong untuk selesai)', '')
            ->expectsConfirmation('Apakah fitur ini akan dimasukkan ke dalam Sub-menu?', 'no')
            ->expectsQuestion('Nama icon Heroicons yang akan digunakan?', 'archive-box')
            ->assertExitCode(0);

        expect(File::exists($testRoot.'/app/Http/Controllers/InventoryC.php'))->toBeTrue()
            ->and(File::exists($testRoot.'/app/Livewire/InventoryLive.php'))->toBeTrue()
            ->and(File::exists($testRoot.'/resources/views/livewire/inventory-live.blade.php'))->toBeTrue()
            ->and(File::exists($testRoot.'/resources/views/fitur/layout/inventory.blade.php'))->toBeTrue()
            ->and(File::get($testRoot.'/app/Models/InventoryM.php'))->toContain('class InventoryM extends Model', "protected \$primaryKey = 'id';", "protected \$fillable = ['name'];", '//     return $this->belongsTo')
            ->and(File::get($testRoot.'/app/Livewire/InventoryLive.php'))->toContain('function formTambahInventory', 'function resetFormState', "public array \$data = ['name' => ''];", "\$this->data = ['name' => ''];", 'function tambahInventory', 'function updateInventory', 'function deleteItem')
            ->and(File::get($testRoot.'/app/Livewire/InventoryLive.php'))->not->toContain('formKey')
            ->and(File::get($testRoot.'/resources/views/livewire/inventory-live.blade.php'))->toContain('Search Inventory', '<flux:table', '<flux:modal', 'wire:click="formTambahInventory"', 'grid grid-cols-1 gap-3 sm:flex sm:items-center', 'class="w-full sm:w-auto"', 'class="w-full sm:ml-auto sm:w-md"')
            ->and(File::get($testRoot.'/resources/views/livewire/inventory-live.blade.php'))->not->toContain('wire:key=')
            ->and(File::get($testRoot.'/resources/views/livewire/inventory-live.blade.php'))->not->toContain('@close="modalClosed"')
            ->and(File::get($testRoot.'/routes/web.php'))->toContain('use App\\Http\\Controllers\\InventoryC;', 'InventoryC::class', "->name('fitur.inventory')")
            ->and(File::get($testRoot.'/config/menu.php'))->toContain("'label' => 'Inventory'", "'icon' => 'archive-box'", "'route' => 'fitur.inventory'");

        $migration = File::glob($testRoot.'/database/migrations/*_create_inventory_table.php');

        expect($migration)->toHaveCount(1)
            ->and(File::get($migration[0]))->toContain("\$table->string('name');");

        foreach (array_merge([
            $testRoot.'/app/Models/InventoryM.php',
            $testRoot.'/app/Http/Controllers/InventoryC.php',
            $testRoot.'/app/Livewire/InventoryLive.php',
            $testRoot.'/routes/web.php',
            $testRoot.'/config/menu.php',
        ], $migration) as $phpFile) {
            $process = new Process([PHP_BINARY, '-l', $phpFile]);
            $process->run();

            expect($process->isSuccessful())->toBeTrue($process->getErrorOutput().$process->getOutput());
        }

        foreach ([
            $testRoot.'/resources/views/livewire/inventory-live.blade.php',
            $testRoot.'/resources/views/fitur/layout/inventory.blade.php',
        ] as $bladeFile) {
            expect(app('blade.compiler')->compileString(File::get($bladeFile)))->toBeString();
        }
    } finally {
        app()->setBasePath($originalBasePath);
        File::deleteDirectory($testRoot);
    }
});

test('make fitur generates a minimal non CRUD feature when no model is created', function () {
    $originalBasePath = base_path();
    $testRoot = storage_path('framework/testing/make-fitur-'.uniqid());
    File::ensureDirectoryExists($testRoot.'/routes');
    File::ensureDirectoryExists($testRoot.'/config');
    File::put($testRoot.'/routes/web.php', "<?php\n\nuse Illuminate\\Support\\Facades\\Route;\n\nRoute::middleware(['auth', 'verified'])->group(function () {\n    // new fitur\n});\n");
    File::put($testRoot.'/config/menu.php', "<?php\n\nreturn [\n    [\n        'group' => 'Platform',\n        'items' => [\n        ],\n    ],\n];\n");
    app()->setBasePath($testRoot);

    try {
        $this->artisan('make:fitur')
            ->expectsQuestion('Nama fitur yang akan dibuat?', 'reports')
            ->expectsConfirmation('Apakah fitur ini menggunakan template CRUD?', 'no')
            ->expectsQuestion('Nama Model yang akan digunakan', 'ReportsM')
            ->expectsConfirmation('Model ReportsM belum ditemukan. Buat Model dan Migration baru?', 'no')
            ->expectsConfirmation('Apakah fitur ini akan dimasukkan ke dalam Sub-menu?', 'no')
            ->expectsQuestion('Nama icon Heroicons yang akan digunakan?', 'document-text')
            ->assertExitCode(0);

        expect(File::get($testRoot.'/app/Http/Controllers/ReportsC.php'))->toContain('class ReportsC extends Controller', "view('fitur.layout.reports'")
            ->and(File::get($testRoot.'/app/Livewire/ReportsLive.php'))->toContain('public function mount(): void')
            ->and(File::get($testRoot.'/resources/views/livewire/reports-live.blade.php'))->toBe("<div></div>\n")
            ->and(File::get($testRoot.'/resources/views/fitur/layout/reports.blade.php'))->toContain('flux:heading', '<livewire:reports-live />')
            ->and(File::exists($testRoot.'/app/Models/ReportsM.php'))->toBeFalse()
            ->and(File::get($testRoot.'/routes/web.php'))->toContain("->name('fitur.reports')");
    } finally {
        app()->setBasePath($originalBasePath);
        File::deleteDirectory($testRoot);
    }
});

test('make fitur adds a submenu to an existing parent and keeps menu syntax valid', function () {
    $originalBasePath = base_path();
    $testRoot = storage_path('framework/testing/make-fitur-submenu-'.uniqid());
    File::ensureDirectoryExists($testRoot.'/routes');
    File::ensureDirectoryExists($testRoot.'/config');
    File::put($testRoot.'/routes/web.php', "<?php\n\nuse Illuminate\\Support\\Facades\\Route;\n\nRoute::middleware(['auth', 'verified'])->group(function () {\n    // new fitur\n});\n");
    File::put($testRoot.'/config/menu.php', <<<'PHP'
<?php

return [
    [
        'group' => 'Platform',
        'items' => [
            [
                'title' => 'Master Data',
                'icon' => 'folder',
                'children' => [
                    [
                        'title' => 'Siswa',
                        'icon' => 'users',
                        'route' => 'fitur.siswa',
                        'pattern' => 'fitur.siswa',
                        'mobile_bottom' => false,
                        'middleware' => ['verified'],
                    ],
                ],
            ],
        ],
    ],
];
PHP);
    app()->setBasePath($testRoot);

    try {
        $this->artisan('make:fitur', ['nama' => 'course'])
            ->expectsConfirmation('Apakah fitur ini menggunakan template CRUD?', 'no')
            ->expectsQuestion('Nama Model yang akan digunakan', 'CourseM')
            ->expectsConfirmation('Model CourseM belum ditemukan. Buat Model dan Migration baru?', 'no')
            ->expectsConfirmation('Apakah fitur ini akan dimasukkan ke dalam Sub-menu?', 'yes')
            ->expectsChoice('Pilih parent menu untuk sub-menu', 'parent-0', [
                'parent-0' => 'Master Data',
                'new' => '+ Buat Parent Menu Baru',
            ])
            ->expectsQuestion('Nama icon Heroicons untuk Sub-menu fitur ini?', 'book-open')
            ->expectsConfirmation('Apakah sub-menu ditampilkan di mobile_bottom?', 'yes')
            ->expectsQuestion('Middleware untuk sub-menu (pisahkan dengan koma)', 'verified,auth')
            ->assertExitCode(0);

        $menu = require $testRoot.'/config/menu.php';
        $items = $menu[0]['items'];
        $children = $items[0]['children'];
        $course = collect($children)->firstWhere('route', 'fitur.course');

        expect($course)->toMatchArray([
            'title' => 'Course',
            'icon' => 'book-open',
            'route' => 'fitur.course',
            'pattern' => 'fitur.course',
            'mobile_bottom' => true,
            'middleware' => ['verified', 'auth'],
        ])->and($children)->toHaveCount(2);

        $process = new Process([PHP_BINARY, '-l', $testRoot.'/config/menu.php']);
        $process->run();

        expect($process->isSuccessful())->toBeTrue($process->getErrorOutput().$process->getOutput());
    } finally {
        app()->setBasePath($originalBasePath);
        File::deleteDirectory($testRoot);
    }
});

test('make fitur adds children to an existing parent that has none', function () {
    $originalBasePath = base_path();
    $testRoot = storage_path('framework/testing/make-fitur-empty-parent-'.uniqid());
    File::ensureDirectoryExists($testRoot.'/routes');
    File::ensureDirectoryExists($testRoot.'/config');
    File::put($testRoot.'/routes/web.php', "<?php\n\nuse Illuminate\\Support\\Facades\\Route;\n\nRoute::middleware(['auth', 'verified'])->group(function () {\n    // new fitur\n});\n");
    File::put($testRoot.'/config/menu.php', <<<'PHP'
<?php

return [
    [
        'group' => 'Platform',
        'items' => [
            [
                'title' => 'Reports',
                'icon' => 'chart-bar',
            ],
        ],
    ],
];
PHP);
    app()->setBasePath($testRoot);

    try {
        $this->artisan('make:fitur', ['nama' => 'schedule'])
            ->expectsConfirmation('Apakah fitur ini menggunakan template CRUD?', 'no')
            ->expectsQuestion('Nama Model yang akan digunakan', 'ScheduleM')
            ->expectsConfirmation('Model ScheduleM belum ditemukan. Buat Model dan Migration baru?', 'no')
            ->expectsConfirmation('Apakah fitur ini akan dimasukkan ke dalam Sub-menu?', 'yes')
            ->expectsChoice('Pilih parent menu untuk sub-menu', 'parent-0', [
                'parent-0' => 'Reports',
                'new' => '+ Buat Parent Menu Baru',
            ])
            ->expectsQuestion('Nama icon Heroicons untuk Sub-menu fitur ini?', 'calendar')
            ->expectsConfirmation('Apakah sub-menu ditampilkan di mobile_bottom?', 'no')
            ->expectsQuestion('Middleware untuk sub-menu (pisahkan dengan koma)', 'verified')
            ->assertExitCode(0);

        $menu = require $testRoot.'/config/menu.php';

        expect($menu[0]['items'][0]['children'][0])->toMatchArray([
            'title' => 'Schedule',
            'icon' => 'calendar',
            'route' => 'fitur.schedule',
            'pattern' => 'fitur.schedule',
            'mobile_bottom' => false,
            'middleware' => ['verified'],
        ]);

        $process = new Process([PHP_BINARY, '-l', $testRoot.'/config/menu.php']);
        $process->run();

        expect($process->isSuccessful())->toBeTrue($process->getErrorOutput().$process->getOutput());
    } finally {
        app()->setBasePath($originalBasePath);
        File::deleteDirectory($testRoot);
    }
});

test('make fitur creates a new parent menu with its submenu', function () {
    $originalBasePath = base_path();
    $testRoot = storage_path('framework/testing/make-fitur-new-parent-'.uniqid());
    File::ensureDirectoryExists($testRoot.'/routes');
    File::ensureDirectoryExists($testRoot.'/config');
    File::put($testRoot.'/routes/web.php', "<?php\n\nuse Illuminate\\Support\\Facades\\Route;\n\nRoute::middleware(['auth', 'verified'])->group(function () {\n    // new fitur\n});\n");
    File::put($testRoot.'/config/menu.php', "<?php\n\nreturn [\n    [\n        'group' => 'Platform',\n        'items' => [\n        ],\n    ],\n];\n");
    app()->setBasePath($testRoot);

    try {
        $this->artisan('make:fitur', ['nama' => 'attendance'])
            ->expectsConfirmation('Apakah fitur ini menggunakan template CRUD?', 'no')
            ->expectsQuestion('Nama Model yang akan digunakan', 'AttendanceM')
            ->expectsConfirmation('Model AttendanceM belum ditemukan. Buat Model dan Migration baru?', 'no')
            ->expectsConfirmation('Apakah fitur ini akan dimasukkan ke dalam Sub-menu?', 'yes')
            ->expectsChoice('Pilih parent menu untuk sub-menu', 'new', [
                'new' => '+ Buat Parent Menu Baru',
            ])
            ->expectsQuestion('Title untuk Parent Menu baru', 'Master Data')
            ->expectsQuestion('Nama icon Heroicons untuk Parent Menu baru?', 'folder')
            ->expectsQuestion('Nama icon Heroicons untuk Sub-menu fitur ini?', 'document-text')
            ->expectsConfirmation('Apakah sub-menu ditampilkan di mobile_bottom?', 'no')
            ->expectsQuestion('Middleware untuk sub-menu (pisahkan dengan koma)', 'verified')
            ->assertExitCode(0);

        $menu = require $testRoot.'/config/menu.php';

        expect($menu[0]['items'][0])->toMatchArray([
            'title' => 'Master Data',
            'icon' => 'folder',
        ])->and($menu[0]['items'][0]['children'][0])->toMatchArray([
            'title' => 'Attendance',
            'icon' => 'document-text',
            'route' => 'fitur.attendance',
            'pattern' => 'fitur.attendance',
            'mobile_bottom' => false,
            'middleware' => ['verified'],
        ]);
    } finally {
        app()->setBasePath($originalBasePath);
        File::deleteDirectory($testRoot);
    }
});

test('make fitur generates explicit CRUD code for all supported column types', function () {
    $testRoot = base_path();
    $feature = 'catalog'.strtolower(substr(uniqid(), -6));
    $modelName = ucfirst($feature).'M';
    $menuPath = $testRoot.'/config/menu.php';
    $routesPath = $testRoot.'/routes/web.php';
    $menuContents = File::get($menuPath);
    $routesContents = File::get($routesPath);

    try {
        $command = $this->artisan('make:fitur', ['nama' => $feature])
            ->expectsConfirmation('Apakah fitur ini menggunakan template CRUD?', 'yes')
            ->expectsQuestion('Nama Model yang akan digunakan', $modelName)
            ->expectsConfirmation("Model {$modelName} belum ditemukan. Buat Model dan Migration baru?", 'yes')
            ->expectsQuestion('Nama Primary Key', 'idcatalog');

        foreach ([
            ['title', 'string'],
            ['quantity', 'integer'],
            ['total', 'bigInteger'],
            ['contact_email', 'email'],
            ['gender', 'enum'],
            ['description', 'text'],
            ['notes', 'longText'],
            ['active', 'boolean'],
            ['birth_date', 'date'],
            ['price', 'decimal'],
        ] as [$column, $type]) {
            $command->expectsQuestion('Nama atribut/kolom (kosong untuk selesai)', $column)
                ->expectsQuestion("Tipe data untuk kolom '{$column}'", $type);

            if ($type === 'enum') {
                $command->expectsQuestion("Pilihan enum untuk kolom '{$column}' (pisahkan dengan koma)", 'Laki-laki,Perempuan');
            }
        }

        $command->expectsQuestion('Nama atribut/kolom (kosong untuk selesai)', '')
            ->expectsConfirmation('Apakah fitur ini akan dimasukkan ke dalam Sub-menu?', 'no')
            ->expectsQuestion('Nama icon Heroicons yang akan digunakan?', 'archive-box')
            ->assertExitCode(0)
            ->run();

        $livewire = File::get($testRoot.'/app/Livewire/'.ucfirst($feature).'Live.php');
        $blade = File::get($testRoot.'/resources/views/livewire/'.$feature.'-live.blade.php');
        $migration = File::glob($testRoot.'/database/migrations/*_create_'.$feature.'_table.php');

        expect($migration)->toHaveCount(1)
            ->and(File::get($migration[0]))
            ->toContain("\$table->string('contact_email');", "\$table->enum('gender', ['Laki-laki', 'Perempuan']);", "\$table->text('description');", "\$table->longText('notes');")
            ->and($livewire)
            ->toContain('use Livewire\\Attributes\\Locked;', '#[Locked]', 'public ?int $id'.$feature.' = null;', '/** @var array<string, mixed> */', "public array \$data = ['title' => '', 'quantity' => '', 'total' => '', 'contact_email' => '', 'gender' => '', 'description' => '', 'notes' => '', 'active' => '', 'birth_date' => '', 'price' => ''];", 'public function render(): View', 'public function get'.ucfirst($feature).'Property(): LengthAwarePaginator', 'public function formUpdate'.ucfirst($feature).'(int $id'.$feature.')', 'public function updatedSearch(): void', '$this->resetPage();', "'data.contact_email' => 'required|email'", "'data.gender' => 'required|in:Laki-laki,Perempuan'", "'data.active' => 'boolean'", "Arr::only(\$this->data, ['title', 'quantity', 'total', 'contact_email', 'gender', 'description', 'notes', 'active', 'birth_date', 'price'])", "{$modelName}::findOrFail(\$this->id{$feature})->update(\$saveData)", "{$modelName}::whereKey(\$data['id{$feature}'])->delete()", "Flux::modal('form".ucfirst($feature)."')->show()")
            ->not->toContain('Schema::getColumnListing', 'getFieldsProperty', 'getRecordsProperty', 'forceFill')
            ->and($blade)
            ->toContain('@foreach ($this->'.$feature.' as $item)', '{{ $this->'.$feature.'->links() }}', '<flux:radio.group wire:model="data.gender"', '<flux:radio value="Laki-laki" label="Laki-laki" />', '<flux:textarea wire:model="data.description"', '<flux:textarea wire:model="data.notes"', '<flux:input type="email" wire:model="data.contact_email"', '<flux:input type="date" wire:model="data.birth_date"', '<flux:switch wire:model="data.active"', '<flux:input type="number" wire:model="data.quantity"');

        foreach (array_merge([
            $testRoot.'/app/Models/'.$modelName.'.php',
            $testRoot.'/app/Http/Controllers/'.ucfirst($feature).'C.php',
            $testRoot.'/app/Livewire/'.ucfirst($feature).'Live.php',
        ], $migration) as $phpFile) {
            $process = new Process([PHP_BINARY, '-l', $phpFile]);
            $process->run();

            expect($process->isSuccessful())->toBeTrue($process->getErrorOutput().$process->getOutput());
        }

        foreach ([
            $testRoot.'/resources/views/livewire/'.$feature.'-live.blade.php',
            $testRoot.'/resources/views/fitur/layout/'.$feature.'.blade.php',
        ] as $bladeFile) {
            expect(app('blade.compiler')->compileString(File::get($bladeFile)))->toBeString();
        }
    } finally {
        File::put($menuPath, $menuContents);
        File::put($routesPath, $routesContents);
        File::delete([
            $testRoot.'/app/Models/'.$modelName.'.php',
            $testRoot.'/app/Http/Controllers/'.ucfirst($feature).'C.php',
            $testRoot.'/app/Livewire/'.ucfirst($feature).'Live.php',
            $testRoot.'/resources/views/livewire/'.$feature.'-live.blade.php',
            $testRoot.'/resources/views/fitur/layout/'.$feature.'.blade.php',
        ]);

        foreach (File::glob($testRoot.'/database/migrations/*_create_'.$feature.'_table.php') as $migrationPath) {
            File::delete($migrationPath);
        }
    }
});

test('make fitur reads primary key and fillable attributes from an existing model', function () {
    $testRoot = base_path();
    $feature = 'admissions'.strtolower(substr(uniqid(), -6));
    $modelName = ucfirst($feature).'M';
    $menuPath = $testRoot.'/config/menu.php';
    $routesPath = $testRoot.'/routes/web.php';
    $modelPath = $testRoot.'/app/Models/'.$modelName.'.php';
    $menuContents = File::get($menuPath);
    $routesContents = File::get($routesPath);
    File::put($modelPath, "<?php\n\nnamespace App\\Models;\n\nuse Illuminate\\Database\\Eloquent\\Model;\n\nclass {$modelName} extends Model\n{\n    protected \$primaryKey = 'admission_key';\n\n    // protected \$fillable = ['commented_out'];\n    protected \$fillable = ['admission_key', 'student_name', 'email'];\n}\n");

    try {
        $this->artisan('make:fitur', ['nama' => $feature])
            ->expectsConfirmation('Apakah fitur ini menggunakan template CRUD?', 'yes')
            ->expectsQuestion('Nama Model yang akan digunakan', $modelName)
            ->expectsConfirmation('Apakah fitur ini akan dimasukkan ke dalam Sub-menu?', 'no')
            ->expectsQuestion('Nama icon Heroicons yang akan digunakan?', 'academic-cap')
            ->assertExitCode(0);

        $livewire = File::get($testRoot.'/app/Livewire/'.ucfirst($feature).'Live.php');
        $blade = File::get($testRoot.'/resources/views/livewire/'.$feature.'-live.blade.php');

        expect($livewire)
            ->toContain('public ?int $id'.$feature.' = null;', 'public function get'.ucfirst($feature).'Property(): LengthAwarePaginator', "where('student_name', 'like'", "->orWhere('email', 'like'", "Arr::only(\$this->data, ['student_name', 'email'])", "{$modelName}::findOrFail(\$this->id{$feature})->update(\$saveData)", "{$modelName}::whereKey(\$data['id{$feature}'])->delete()")
            ->not->toContain('admission_key', 'commented_out')
            ->and($blade)
            ->toContain('{{ $item->student_name }}', '{{ $item->email }}', 'wire:model="data.student_name"', 'wire:model="data.email"')
            ->and($livewire)->not->toContain('Schema::getColumnListing', 'forceFill');
    } finally {
        File::put($menuPath, $menuContents);
        File::put($routesPath, $routesContents);
        File::delete([
            $modelPath,
            $testRoot.'/app/Http/Controllers/'.ucfirst($feature).'C.php',
            $testRoot.'/app/Livewire/'.ucfirst($feature).'Live.php',
            $testRoot.'/resources/views/livewire/'.$feature.'-live.blade.php',
            $testRoot.'/resources/views/fitur/layout/'.$feature.'.blade.php',
        ]);
    }
});

test('make fitur generates explicit CRUD code for a temporary feature and resets search pagination', function () {
    $originalBasePath = base_path();
    $feature = 'featuretest'.strtolower(substr(uniqid(), -6));
    $modelName = ucfirst($feature).'M';
    $testRoot = storage_path('framework/testing/make-fitur-'.$feature);

    foreach ([
        'app/Http/Controllers',
        'app/Livewire',
        'app/Models',
        'config',
        'database/migrations',
        'resources/views/fitur/layout',
        'resources/views/livewire',
        'routes',
    ] as $directory) {
        File::ensureDirectoryExists($testRoot.'/'.$directory);
    }

    File::put($testRoot.'/routes/web.php', "<?php\n\nuse Illuminate\\Support\\Facades\\Route;\n\nRoute::middleware(['auth', 'verified'])->group(function () {\n    // new fitur\n});\n");
    File::put($testRoot.'/config/menu.php', "<?php\n\nreturn [\n    [\n        'group' => 'Platform',\n        'items' => [\n        ],\n    ],\n];\n");
    app()->setBasePath($testRoot);

    try {
        $this->artisan('make:fitur', ['nama' => $feature])
            ->expectsConfirmation('Apakah fitur ini menggunakan template CRUD?', 'yes')
            ->expectsQuestion('Nama Model yang akan digunakan', $modelName)
            ->expectsConfirmation("Model {$modelName} belum ditemukan. Buat Model dan Migration baru?", 'yes')
            ->expectsQuestion('Nama Primary Key', 'id')
            ->expectsQuestion('Nama atribut/kolom (kosong untuk selesai)', 'namasiswa')
            ->expectsQuestion("Tipe data untuk kolom 'namasiswa'", 'string')
            ->expectsQuestion('Nama atribut/kolom (kosong untuk selesai)', 'alamat')
            ->expectsQuestion("Tipe data untuk kolom 'alamat'", 'string')
            ->expectsQuestion('Nama atribut/kolom (kosong untuk selesai)', '')
            ->expectsConfirmation('Apakah fitur ini akan dimasukkan ke dalam Sub-menu?', 'no')
            ->expectsQuestion('Nama icon Heroicons yang akan digunakan?', 'document-text')
            ->assertExitCode(0);

        $livewirePath = $testRoot.'/app/Livewire/'.ucfirst($feature).'Live.php';
        $livewire = File::get($livewirePath);
        $blade = File::get($testRoot.'/resources/views/livewire/'.$feature.'-live.blade.php');
        $className = 'App\\Livewire\\'.ucfirst($feature).'Live';

        require $livewirePath;
        $component = new $className;
        $component->setPage(4);
        $component->updatedSearch();

        expect($livewire)
            ->toContain('use Livewire\\Attributes\\Locked;', 'public ?int $id'.$feature.' = null;', '/** @var array<string, mixed> */', "public array \$data = ['namasiswa' => '', 'alamat' => ''];", 'public function get'.ucfirst($feature).'Property(): LengthAwarePaginator', '/** @return LengthAwarePaginator<int, '.$modelName.'> */', 'public function formUpdate'.ucfirst($feature).'(int $id'.$feature.')', 'public function updatedSearch(): void', '$this->resetPage();', "where('namasiswa', 'like'", "->orWhere('alamat', 'like'", "'data.namasiswa' => 'required'", "'data.alamat' => 'required'", "Arr::only(\$this->data, ['namasiswa', 'alamat'])", "{$modelName}::findOrFail(\$this->id{$feature})->update(\$saveData)", "{$modelName}::whereKey(\$data['id{$feature}'])->delete()", 'private function resetFormState(): void', "\$this->id{$feature} = null;", "\$this->data = ['namasiswa' => '', 'alamat' => ''];", '$this->resetValidation();', "->onConfirm('deleteItem', ['id{$feature}' => \$id])", "Flux::modal('form".ucfirst($feature)."')->show()")
            ->not->toContain('formKey')
            ->not->toContain("\$this->id{$feature} = \$id{$feature};")
            ->not->toContain('Schema::getColumnListing', 'getFieldsProperty', 'getRecordsProperty', 'forceFill');

        $component->{'id'.$feature} = 42;
        $component->data = ['namasiswa' => 'Nilai lama'];
        (new ReflectionMethod($component, 'resetFormState'))->invoke($component);

        expect($component->{'id'.$feature})->toBeNull()
            ->and($component->data)->toBe(['namasiswa' => '', 'alamat' => '']);

        expect(substr_count($livewire, '$this->resetFormState();'))->toBe(6);

        expect($blade)
            ->toContain('@foreach ($this->'.$feature.' as $item)', '{{ $this->'.$feature.'->links() }}', '{{ $item->namasiswa }}', '{{ $item->alamat }}', 'wire:model="data.namasiswa"', 'wire:model="data.alamat"')
            ->not->toContain('@close="modalClosed"', 'modalClosed', 'wire:key=', 'formKey')
            ->not->toContain('<flux:modal.trigger')
            ->and(app('blade.compiler')->compileString($blade))->toBeString()
            ->and($component->paginators['page'])->toBe(1);
    } finally {
        app()->setBasePath($originalBasePath);
        File::deleteDirectory($testRoot);
    }
});
