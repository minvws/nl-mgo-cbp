<?php

declare(strict_types=1);

namespace Tests\Feature\Console;

use App\Console\Commands\ListAuditCodesCommand;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Symfony\Component\Console\Command\Command as SymfonyCommand;
use Tests\Feature\Console\Stubs\App\Models\AbstractAuditableModel;
use Tests\Feature\Console\Stubs\App\Models\AnotherAuditableModel;
use Tests\Feature\Console\Stubs\App\Models\DuplicateSegmentAuditableModel;
use Tests\Feature\Console\Stubs\App\Models\FailingAuditableModel;
use Tests\Feature\Console\Stubs\App\Models\PlainModel;
use Tests\Feature\Console\Stubs\App\Models\TestAuditableModel;
use Tests\TestCase;

use function app_path;
use function class_alias;
use function class_exists;
use function dirname;
use function storage_path;

class ListAuditCodesCommandTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->aliasModel(TestAuditableModel::class, 'App\\Models\\TestAuditableModel');
    }

    public function testCommandListsAuditCodes(): void
    {
        File::shouldReceive('allFiles')
            ->once()
            ->andReturn([
                new class {
                    public function getRealPath(): string
                    {
                        return app_path('Models/TestAuditableModel.php');
                    }
                },
            ]);

        $exitCode = Artisan::call('audit:list-codes');
        $output = Artisan::output();

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('App\\Models\\TestAuditableModel', $output);
        $this->assertStringContainsString('client_C', $output);
        $this->assertStringContainsString('10101', $output);
    }

    public function testCommandWarnsWhenNoAuditableModelsFound(): void
    {
        File::shouldReceive('allFiles')
            ->once()
            ->andReturn([]);

        $exitCode = Artisan::call('audit:list-codes');
        $output = Artisan::output();

        $this->assertSame(ListAuditCodesCommand::FAILURE, $exitCode);
        $this->assertStringContainsString('No auditable models found in the App namespace.', $output);
    }

    public function testCommandStopsInNonLocalNonTestingEnvironment(): void
    {
        $originalEnv = $this->app->env;
        $this->app->instance('env', 'production');

        $exitCode = Artisan::call('audit:list-codes');

        $this->assertSame(ListAuditCodesCommand::FAILURE, $exitCode);
        $this->assertStringContainsString(
            'This command should only be run in the local environment.',
            Artisan::output(),
        );

        $this->app->instance('env', $originalEnv);
    }

    public function testCommandFailsWhenSegmentsAreDuplicated(): void
    {
        $this->aliasModel(DuplicateSegmentAuditableModel::class, 'App\\Models\\DuplicateSegmentAuditableModel');

        File::shouldReceive('allFiles')
            ->once()
            ->andReturn([
                $this->fakeFile('TestAuditableModel'),
                $this->fakeFile('DuplicateSegmentAuditableModel'),
            ]);

        $exitCode = Artisan::call('audit:list-codes');
        $output = Artisan::output();

        $this->assertSame(ListAuditCodesCommand::FAILURE, $exitCode);
        $this->assertStringContainsString('Duplicate segments detected among auditable models.', $output);
    }

    public function testCommandReportsErrorsButStillListsValidModels(): void
    {
        $this->aliasModel(FailingAuditableModel::class, 'App\\Models\\FailingAuditableModel');

        File::shouldReceive('allFiles')
            ->once()
            ->andReturn([
                $this->fakeFile('TestAuditableModel'),
                $this->fakeFile('FailingAuditableModel'),
            ]);

        $exitCode = Artisan::call('audit:list-codes');
        $output = Artisan::output();

        $this->assertSame(SymfonyCommand::SUCCESS, $exitCode);
        $this->assertStringContainsString('App\\Models\\TestAuditableModel', $output);
        $this->assertStringContainsString('Some models were skipped due to errors:', $output);
        $this->assertStringContainsString('App\\Models\\FailingAuditableModel: Failed to resolve segment', $output);
    }

    public function testCommandWritesMarkdownOutputAndDetectsUpToDate(): void
    {
        $outputPath = storage_path('app/audit-codes-test.md');
        File::delete($outputPath);
        File::ensureDirectoryExists(dirname($outputPath));

        File::partialMock()
            ->shouldReceive('allFiles')
            ->times(2)
            ->andReturn([
                $this->fakeFile('TestAuditableModel'),
            ]);

        $exitCode = Artisan::call('audit:list-codes', [
            '--output' => true,
            '--output-table-to' => $outputPath,
        ]);

        $firstRunOutput = Artisan::output();

        $this->assertSame(SymfonyCommand::SUCCESS, $exitCode);
        $this->assertStringContainsString('Audit codes table written to: ' . $outputPath, $firstRunOutput);
        $this->assertStringContainsString(
            '| App\\Models\\TestAuditableModel | client | 101 | C | 10101 | client_C |',
            File::get($outputPath),
        );

        $secondExitCode = Artisan::call('audit:list-codes', [
            '--output' => true,
            '--output-table-to' => $outputPath,
        ]);

        $this->assertSame(SymfonyCommand::SUCCESS, $secondExitCode);
        $this->assertStringContainsString('Audit codes table is up to date in: ' . $outputPath, Artisan::output());
    }

    public function testCommandFailsInCiWhenAuditTableIsOutdated(): void
    {
        $outputPath = storage_path('app/audit-codes-ci.md');
        File::delete($outputPath);
        File::ensureDirectoryExists(dirname($outputPath));
        File::put($outputPath, 'old');

        File::partialMock()
            ->shouldReceive('allFiles')
            ->once()
            ->andReturn([
                $this->fakeFile('TestAuditableModel'),
            ]);

        $exitCode = Artisan::call('audit:list-codes', [
            '--ci' => true,
            '--output-table-to' => $outputPath,
        ]);

        $output = Artisan::output();

        $this->assertSame(ListAuditCodesCommand::FAILURE, $exitCode);
        $this->assertStringContainsString('Audit codes table is outdated.', $output);
        $this->assertSame('old', File::get($outputPath));
    }

    public function testCommandFailsWhenOutputDirectoryIsMissing(): void
    {
        $missingDirectory = storage_path('missing-dir');
        File::deleteDirectory($missingDirectory);
        $outputPath = $missingDirectory . '/audit-codes.md';

        File::partialMock()
            ->shouldReceive('allFiles')
            ->once()
            ->andReturn([
                $this->fakeFile('TestAuditableModel'),
            ]);

        $exitCode = Artisan::call('audit:list-codes', [
            '--output' => true,
            '--output-table-to' => $outputPath,
        ]);

        $output = Artisan::output();

        $this->assertSame(ListAuditCodesCommand::FAILURE, $exitCode);
        $this->assertStringContainsString('The directory for the output file does not exist', $output);
    }

    public function testCommandSkipsRenderingTableWhenAllModelsFail(): void
    {
        $this->aliasModel(FailingAuditableModel::class, 'App\\Models\\FailingAuditableModel');

        File::shouldReceive('allFiles')
            ->once()
            ->andReturn([
                $this->fakeFile('FailingAuditableModel'),
            ]);

        $exitCode = Artisan::call('audit:list-codes');
        $output = Artisan::output();

        $this->assertSame(ListAuditCodesCommand::FAILURE, $exitCode);
        $this->assertStringContainsString('Some models were skipped due to errors:', $output);
        $this->assertStringNotContainsString('| Model | Prefix | Segment | Event | Code | Routing key |', $output);
    }

    public function testCommandFailsWhenOutputPathIsEmpty(): void
    {
        File::shouldReceive('allFiles')
            ->once()
            ->andReturn([
                $this->fakeFile('TestAuditableModel'),
            ]);

        $exitCode = Artisan::call('audit:list-codes', [
            '--output' => true,
            '--output-table-to' => '',
        ]);

        $output = Artisan::output();

        $this->assertSame(ListAuditCodesCommand::FAILURE, $exitCode);
        $this->assertStringContainsString('The --output-table-to option must be a valid file path.', $output);
    }

    public function testCommandSkipsAbstractAndNonAuditableClasses(): void
    {
        $this->aliasModel(AbstractAuditableModel::class, 'App\\Models\\AbstractAuditableModel');
        $this->aliasModel(PlainModel::class, 'App\\Models\\PlainModel');
        $this->aliasModel(AnotherAuditableModel::class, 'App\\Models\\AnotherAuditableModel');

        File::shouldReceive('allFiles')
            ->once()
            ->andReturn([
                $this->fakeFile('AbstractAuditableModel'),
                $this->fakeFile('PlainModel'),
                $this->fakeFile('AnotherAuditableModel'),
            ]);

        $exitCode = Artisan::call('audit:list-codes');
        $output = Artisan::output();

        $this->assertSame(SymfonyCommand::SUCCESS, $exitCode);
        $this->assertStringNotContainsString('AbstractAuditableModel', $output);
        $this->assertStringNotContainsString('PlainModel', $output);
        $this->assertStringContainsString('App\\Models\\AnotherAuditableModel', $output);
        $this->assertStringContainsString('another_U', $output);
    }

    private function aliasModel(string $class, string $alias): void
    {
        if (!class_exists($alias, false)) {
            class_alias($class, $alias);
        }
    }

    private function fakeFile(string $basename): object
    {
        return new class ($basename)
        {
            public function __construct(private string $basename)
            {
            }

            public function getRealPath(): string
            {
                return app_path('Models/' . $this->basename . '.php');
            }
        };
    }
}
