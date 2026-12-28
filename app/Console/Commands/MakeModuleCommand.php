<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

/**
 * Generate modul simple end-to-end (archetype: id, name, status, detail_info).
 *
 * Menghasilkan semua layer DDD — Domain, Application, Infrastructure,
 * Presentation — plus migration, feature test, dan wiring otomatis ke:
 *   - RepositoryServiceProvider (binding interface → implementasi)
 *   - routes/api.php (7 endpoint + permission middleware)
 *   - access-map.php (7 permission berbasis role kasir/superadmin)
 *
 * Wiring disisipkan sebelum marker '// [module-generator:*]' di ketiga
 * file tersebut. Jangan hapus marker-marker itu.
 *
 * Contoh: php artisan make:module Customer
 */
final class MakeModuleCommand extends Command
{
    protected $signature = 'make:module {name : Nama modul PascalCase, mis. Customer}';

    protected $description = 'Generate modul simple lengkap semua layer + wiring routes/permissions';

    private string $module;

    private string $snake;

    private string $kebab;

    /**
     * Peta stub → path tujuan (relatif base_path). {module}/{snake}
     * di path diganti sesuai nama modul.
     *
     * @var array<string, string>
     */
    private const FILE_MAP = [
        'entity.stub' => 'app/Domain/{module}/Entity/{module}.php',
        'repository-interface.stub' => 'app/Domain/{module}/Repository/{module}RepositoryInterface.php',
        'domain-service.stub' => 'app/Domain/{module}/Service/{module}DomainService.php',
        'command-create.stub' => 'app/Application/{module}/Command/Create{module}Command.php',
        'command-update.stub' => 'app/Application/{module}/Command/Update{module}Command.php',
        'dto-response.stub' => 'app/Application/{module}/Dto/{module}Response.php',
        'application-service.stub' => 'app/Application/{module}/{module}ApplicationService.php',
        'repository.stub' => 'app/Infrastructure/Persistence/{module}/{module}Repository.php',
        'mdb-schema.stub' => 'app/Infrastructure/Persistence/{module}/Mdb{module}Schema.php',
        'migration.stub' => 'database/migrations/{timestamp}_create_{snake}_table.php',
        'request-create.stub' => 'app/Http/Requests/V1/{module}/Create{module}Request.php',
        'request-update.stub' => 'app/Http/Requests/V1/{module}/Update{module}Request.php',
        'request-search.stub' => 'app/Http/Requests/V1/{module}/Search{module}Request.php',
        'validator.stub' => 'app/Http/Validation/V1/{module}/{module}InputValidator.php',
        'controller-create.stub' => 'app/Http/Controllers/V1/{module}/{module}CreateController.php',
        'controller-update.stub' => 'app/Http/Controllers/V1/{module}/{module}UpdateController.php',
        'controller-view.stub' => 'app/Http/Controllers/V1/{module}/{module}ViewController.php',
        'controller-delete.stub' => 'app/Http/Controllers/V1/{module}/{module}DeleteController.php',
        'controller-restore.stub' => 'app/Http/Controllers/V1/{module}/{module}RestoreController.php',
        'controller-data.stub' => 'app/Http/Controllers/V1/{module}/{module}DataController.php',
        'feature-test.stub' => 'tests/Feature/V1/{module}ApiTest.php',
    ];

    public function handle(): int
    {
        $name = (string) $this->argument('name');

        if (! preg_match('/^[A-Z][a-zA-Z0-9]*$/', $name)) {
            $this->error("Nama modul harus PascalCase alfanumerik (mis. Customer, ProductCategory). Diberikan: {$name}");

            return self::FAILURE;
        }

        $this->module = $name;
        $this->snake = Str::snake($name);
        $this->kebab = Str::kebab($name);

        // ---- Preflight: modul belum ada + semua marker wiring ada ----
        $entityPath = base_path("app/Domain/{$this->module}/Entity/{$this->module}.php");

        if (file_exists($entityPath)) {
            $this->error("Modul {$this->module} sudah ada ({$entityPath}). Hapus dulu bila ingin regenerate.");

            return self::FAILURE;
        }

        foreach ($this->wiringPlan() as $file => $insertions) {
            $path = base_path($file);
            $content = is_file($path) ? file_get_contents($path) : false;

            if ($content === false) {
                $this->error("File wiring tidak ditemukan: {$file}");

                return self::FAILURE;
            }

            foreach ($insertions as $marker => $_) {
                if (! str_contains($content, "// [module-generator:{$marker}]")) {
                    $this->error("Marker '// [module-generator:{$marker}]' tidak ditemukan di {$file}. Kembalikan marker itu lalu coba lagi.");

                    return self::FAILURE;
                }
            }
        }

        // ---- Generate file dari stubs ----
        $written = [];

        foreach (self::FILE_MAP as $stub => $targetTemplate) {
            $stubPath = base_path("stubs/module/{$stub}");

            if (! is_file($stubPath)) {
                $this->error("Stub hilang: stubs/module/{$stub}");

                return self::FAILURE;
            }

            $target = $this->resolvePath($targetTemplate);

            if (file_exists($target)) {
                $this->error("File sudah ada, batal total: {$target}");

                return self::FAILURE;
            }

            $rendered = $this->render((string) file_get_contents($stubPath));

            $dir = dirname($target);
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }

            file_put_contents($target, $rendered);
            $written[] = $target;
        }

        // ---- Wiring insertion ----
        foreach ($this->wiringPlan() as $file => $insertions) {
            $path = base_path($file);
            $content = (string) file_get_contents($path);

            foreach ($insertions as $marker => $snippet) {
                $content = $this->insertBeforeMarker($content, $marker, $snippet);
            }

            file_put_contents($path, $content);
        }

        // ---- Auto-pint: rapikan import ordering di wiring files ----
        // File generated sudah pint-clean dari stub; ini safety net sekaligus
        // perapi insertion use statements di wiring files.
        $pintTargets = array_merge($written, [
            base_path('app/Providers/RepositoryServiceProvider.php'),
            base_path('routes/api.php'),
            base_path('app/Infrastructure/Security/access-map.php'),
        ]);

        Process::path(base_path())->run(
            array_merge([PHP_BINARY, base_path('vendor/bin/pint')], $pintTargets)
        );

        $this->info("Modul {$this->module} tergenerate: ".count($written).' file + wiring di 3 titik.');
        $this->newLine();
        $this->line('Langkah berikutnya:');
        $this->line('  1. php artisan migrate');
        $this->line("  2. ./vendor/bin/phpunit --filter {$this->module}ApiTest");
        $this->newLine();
        $this->line("Endpoint: GET|POST /api/v1/{$this->kebab}[/data], /{id}, /create, /{id}/restore");

        return self::SUCCESS;
    }

    /**
     * Ganti placeholder path {module}/{snake}/{timestamp} menjadi path riil.
     */
    private function resolvePath(string $template): string
    {
        $resolved = str_replace(
            ['{module}', '{snake}', '{timestamp}'],
            [$this->module, $this->snake, date('Y_m_d_His')],
            $template
        );

        return base_path($resolved);
    }

    /**
     * Render stub: ganti placeholder {{ module }}/{{ snake }}/{{ kebab }}.
     */
    private function render(string $stubContent): string
    {
        return str_replace(
            ['{{ module }}', '{{ snake }}', '{{ kebab }}'],
            [$this->module, $this->snake, $this->kebab],
            $stubContent
        );
    }

    /**
     * Sisipkan snippet tepat sebelum baris marker. Marker tetap di tempat
     * sehingga modul berikutnya bisa disisipkan setelahnya.
     *
     * Untuk marker top-level (imports): blank line pemisah yang ditambahkan
     * pint sebelum marker diserap, sehingga use statements generated menyatu
     * dalam satu blok dengan use statements yang sudah ada — bukan menjadi
     * grup terpisah yang tidak bisa digabung ordered_imports.
     */
    private function insertBeforeMarker(string $content, string $marker, string $snippet): string
    {
        $markerLine = "// [module-generator:{$marker}]";

        // Cari baris marker lengkap dengan indentasinya
        if (! preg_match('/^(?<indent>[ \t]*)'.preg_quote($markerLine, '/').'$/m', $content, $m)) {
            return $content;
        }

        $indent = $m['indent'];
        $fullMarkerLine = $indent.$markerLine;

        // Indentasi snippet mengikuti indentasi marker (marker route/permission
        // berada di dalam blok, marker import di level top)
        $indented = rtrim($this->indentSnippet($snippet, $indent), "\n");

        if ($indent === '') {
            // Serap blank line sebelum marker bila ada (hasil pint sebelumnya)
            $absorbed = preg_replace(
                '/\n[ \t]*\n'.preg_quote($fullMarkerLine, '/').'/',
                "\n{$indented}\n\n{$fullMarkerLine}",
                $content,
                1
            );

            if ($absorbed !== null && $absorbed !== $content) {
                return $absorbed;
            }

            // Marker menempel tanpa blank line (kondisi pre-pint)
            return str_replace(
                $fullMarkerLine,
                "{$indented}\n\n{$fullMarkerLine}",
                $content
            );
        }

        return str_replace(
            $fullMarkerLine,
            $indented."\n".$fullMarkerLine,
            $content
        );
    }

    /**
     * Terapkan indentasi marker ke snippet yang ditulis tanpa indent basis.
     * Baris kosong dibiarkan kosong; baris lain digeser sesuai indent marker
     * ditambah indent relatifnya sendiri.
     */
    private function indentSnippet(string $snippet, string $baseIndent): string
    {
        $lines = explode("\n", $snippet);
        $out = [];

        foreach ($lines as $line) {
            $out[] = trim($line) === '' ? '' : $baseIndent.$line;
        }

        return implode("\n", $out);
    }

    /**
     * Rencana wiring: file → [marker → snippet]. Snippet ditulis dengan
     * indent relatif terhadap posisi marker.
     *
     * @return array<string, array<string, string>>
     */
    private function wiringPlan(): array
    {
        $m = $this->module;
        $k = $this->kebab;

        $controllers = ['Create', 'Update', 'View', 'Delete', 'Restore', 'Data'];
        $routeImports = '';
        foreach ($controllers as $c) {
            $routeImports .= "use App\\Http\\Controllers\\V1\\{$m}\\{$m}{$c}Controller;\n";
        }

        return [
            'app/Providers/RepositoryServiceProvider.php' => [
                'imports' => "use App\\Domain\\{$m}\\Repository\\{$m}RepositoryInterface;\n"
                    ."use App\\Infrastructure\\Persistence\\{$m}\\{$m}Repository;\n",
                'bindings' => "{$m}RepositoryInterface::class => {$m}Repository::class,\n",
            ],
            'routes/api.php' => [
                'imports' => $routeImports,
                'routes' => "\n// {$m}\n"
                    ."Route::get('/{$k}', {$m}DataController::class)\n"
                    ."    ->middleware('permission:{$k}.index');\n"
                    ."Route::post('/{$k}/data', {$m}DataController::class)\n"
                    ."    ->middleware('permission:{$k}.data');\n"
                    ."Route::get('/{$k}/{id}', {$m}ViewController::class)\n"
                    ."    ->whereNumber('id')\n"
                    ."    ->middleware('permission:{$k}.view');\n"
                    ."Route::post('/{$k}/create', {$m}CreateController::class)\n"
                    ."    ->middleware('permission:{$k}.create');\n"
                    ."Route::put('/{$k}/{id}', {$m}UpdateController::class)\n"
                    ."    ->whereNumber('id')\n"
                    ."    ->middleware('permission:{$k}.update');\n"
                    ."Route::delete('/{$k}/{id}', {$m}DeleteController::class)\n"
                    ."    ->whereNumber('id')\n"
                    ."    ->middleware('permission:{$k}.delete');\n"
                    ."Route::post('/{$k}/{id}/restore', {$m}RestoreController::class)\n"
                    ."    ->whereNumber('id')\n"
                    ."    ->middleware('permission:{$k}.restore');\n",
            ],
            'app/Infrastructure/Security/access-map.php' => [
                'permissions' => "\n// {$m} Access Rules\n"
                    ."'{$k}.index' => static fn (Actor \$actor): bool => true,\n"
                    ."'{$k}.data' => [\n"
                    ."    \$isSuperAdmin,\n"
                    ."    \$isKasir,\n"
                    ."],\n"
                    ."'{$k}.view' => \$isKasir,\n"
                    ."'{$k}.create' => \$isKasir,\n"
                    ."'{$k}.update' => \$isKasir,\n"
                    ."'{$k}.delete' => \$isKasir,\n"
                    ."'{$k}.restore' => \$isSuperAdmin,\n",
            ],
        ];
    }
}
