<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Contracts\Auditable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use ReflectionClass;
use Throwable;

use function app;
use function app_path;
use function array_unique;
use function count;
use function dirname;
use function implode;
use function is_string;
use function sprintf;
use function str_replace;
use function usort;

use const DIRECTORY_SEPARATOR;
use const PHP_EOL;

class ListAuditCodesCommand extends Command
{
    /** @var string */
    protected $signature = 'audit:list-codes
    {--ci : Run in CI mode, failing if the audit codes table is outdated},
    {--output : Output the audit codes table in markdown format},
    {--output-table-to=./docs/audit-codes.md : Optional file path to output the audit codes table in markdown format}';

    /** @var string */
    protected $description = 'List all audit event codes for each Auditable model and action combination';

    public function handle(): int
    {
        if (!$this->canRunInCurrentEnvironment()) {
            return self::FAILURE;
        }

        $auditableModelClassNames = $this->discoverAuditableModelClassNames();

        if (empty($auditableModelClassNames)) {
            $this->warn('No auditable models found in the App namespace.');
            return self::FAILURE;
        }

        [$auditCodeRows, $buildErrors] = $this->buildAuditCodeRows($auditableModelClassNames);

        $this->sortAuditCodeRows($auditCodeRows);
        $this->renderAuditCodeTable($auditCodeRows);
        $this->renderBuildErrors($buildErrors);

        if ($this->shouldWriteMarkdownOutput()) {
            if (!$this->writeMarkdownOutput($auditCodeRows)) {
                return self::FAILURE;
            }
        }

        return empty($auditCodeRows) ? self::FAILURE : self::SUCCESS;
    }

    /**
     * @param array<int, class-string> $auditableModelClassNames
     *
     * @return array{0: array<int, array<string, mixed>>, 1: array<int, string>}
     */
    private function buildAuditCodeRows(array $auditableModelClassNames): array
    {
        $auditCodeRows = [];
        $buildErrors = [];
        $auditSegments = [];

        foreach ($auditableModelClassNames as $className) {
            try {
                /** @var Auditable $model */
                $model = app($className);
                $auditSegment = $model->getSegment();
                $routingPrefix = $model->getPrefix();
                $auditSegments[] = $auditSegment;
                $auditEvents = $model->getEventsToAudit();

                foreach ($auditEvents as $event) {
                    $auditEventCode = $auditSegment * 100 + $event->eventActionInt();
                    $routingKey = $routingPrefix . '_' . $event->value;

                    $auditCodeRows[] = [
                        'Model' => $className,
                        'Prefix' => $routingPrefix,
                        'Segment' => $auditSegment,
                        'Event' => $event->value,
                        'Code' => $auditEventCode,
                        'Routing key' => $routingKey,
                    ];
                }
            } catch (Throwable $e) {
                $buildErrors[] = sprintf(
                    '%s: %s',
                    $className,
                    $e->getMessage(),
                );
            }
        }

        $this->ensureUniqueSegments($auditSegments);

        return [$auditCodeRows, $buildErrors];
    }

    /**
     * @return array<int, class-string>
     */
    private function discoverAuditableModelClassNames(): array
    {
        $auditableModelClassNames = [];

        foreach (File::allFiles(app_path()) as $file) {
            /** @var class-string $class */
            $class = $this->resolveClassNameFromPath($file->getRealPath());
            $reflection = new ReflectionClass($class);

            if ($reflection->isAbstract()) {
                continue;
            }

            if (!$reflection->implementsInterface(Auditable::class)) {
                continue;
            }

            $auditableModelClassNames[] = $class;
        }

        return $auditableModelClassNames;
    }

    private function resolveClassNameFromPath(string $filePath): string
    {
        $relativePath = str_replace(app_path() . DIRECTORY_SEPARATOR, '', $filePath);
        $classPath = str_replace([DIRECTORY_SEPARATOR, '.php'], ['\\', ''], $relativePath);

        return 'App\\' . $classPath;
    }

    /**
     * @param array<int, array<string, string>> $auditCodeRows
     *
     * @return array<int, string>
     */
    private function buildMarkdownTableLines(array $auditCodeRows): array
    {
        $lines = [];
        $lines[] = '| Model | Prefix | Segment | Event | Code | Routing key |';
        $lines[] = '|-------|--------|---------|-------|------|-------------|';

        foreach ($auditCodeRows as $row) {
            $lines[] = sprintf(
                '| %s | %s | %d | %s | %d | %s |',
                $row['Model'],
                $row['Prefix'],
                $row['Segment'],
                $row['Event'],
                $row['Code'],
                $row['Routing key'],
            );
        }

        return $lines;
    }

    private function canRunInCurrentEnvironment(): bool
    {
        if (!app()->isLocal() && !app()->runningUnitTests()) {
            $this->error('This command should only be run in the local environment.');
            return false;
        }

        return true;
    }

    /**
     * @param array<int, array<string, mixed>> $auditCodeRows
     */
    private function sortAuditCodeRows(array &$auditCodeRows): void
    {
        usort($auditCodeRows, static function (array $a, array $b): int {
            return [$a['Model'], $a['Code']] <=> [$b['Model'], $b['Code']];
        });
    }

    /**
     * @param array<int, array<string, mixed>> $auditCodeRows
     */
    private function renderAuditCodeTable(array $auditCodeRows): void
    {
        if (empty($auditCodeRows)) {
            return;
        }

        $this->table(
            ['Model', 'Prefix', 'Segment', 'Event', 'Code', 'Routing key'],
            $auditCodeRows,
        );
    }

    /**
     * @param array<int, string> $buildErrors
     */
    private function renderBuildErrors(array $buildErrors): void
    {
        if (empty($buildErrors)) {
            return;
        }

        $this->warn('Some models were skipped due to errors:');

        foreach ($buildErrors as $error) {
            $this->warn(' - ' . $error);
        }
    }

    private function shouldWriteMarkdownOutput(): bool
    {
        return $this->option('output') === true || $this->option('ci') === true;
    }

    /**
     * @param array<int, array<string, string>> $auditCodeRows
     */
    private function writeMarkdownOutput(array $auditCodeRows): bool
    {
        $outputFilePath = $this->resolveOutputFilePath();

        if ($outputFilePath === null) {
            return false;
        }

        $markdownTableContent = $this->buildMarkdownTableContent($auditCodeRows);
        $currentOutputFileContents = File::exists($outputFilePath) ? File::get($outputFilePath) : null;

        if ($currentOutputFileContents !== $markdownTableContent) {
            if ($this->option('ci')) {
                $this->error(
                    sprintf(
                        'Audit codes table is outdated. Please run the command without --ci to update the file: %s',
                        $outputFilePath,
                    ),
                );
                return false;
            }

            File::put($outputFilePath, $markdownTableContent);
            $this->info('Audit codes table written to: ' . $outputFilePath);
        }

        $this->info('Audit codes table is up to date in: ' . $outputFilePath);

        return true;
    }

    private function resolveOutputFilePath(): ?string
    {
        $outputFilePath = $this->option('output-table-to');

        if (!is_string($outputFilePath) || $outputFilePath === '') {
            $this->error('The --output-table-to option must be a valid file path.');
            return null;
        }

        $outputDirectory = dirname($outputFilePath);

        if (!File::isDirectory($outputDirectory)) {
            $this->error('The directory for the output file does not exist: ' . $outputDirectory);
            return null;
        }

        return $outputFilePath;
    }

    /**
     * @param array<int, array<string, string>> $auditCodeRows
     */
    private function buildMarkdownTableContent(array $auditCodeRows): string
    {
        $markdownTableLines = $this->buildMarkdownTableLines($auditCodeRows);

        return implode(PHP_EOL, $markdownTableLines) . PHP_EOL;
    }

    /**
     * @param array<int, int|string> $auditSegments
     */
    private function ensureUniqueSegments(array $auditSegments): void
    {
        if (count($auditSegments) !== count(array_unique($auditSegments))) {
            $this->fail('Duplicate segments detected among auditable models. Each model must have a unique segment.');
        }
    }
}
