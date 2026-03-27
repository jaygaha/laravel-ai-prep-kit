<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Stubs;

class StubGenerator
{
    private const array STUB_MAP = [
        'model' => 'ai-model.stub',
        'controller' => 'ai-controller.stub',
        'job' => 'ai-job.stub',
        'notification' => 'ai-notification.stub',
        'mailable' => 'ai-mailable.stub',
        'policy' => 'ai-policy.stub',
        'event' => 'ai-event.stub',
        'listener' => 'ai-listener.stub',
        'middleware' => 'ai-middleware.stub',
    ];

    private const array DEFAULT_NAMESPACES = [
        'model' => 'App\\Models',
        'controller' => 'App\\Http\\Controllers',
        'job' => 'App\\Jobs',
        'notification' => 'App\\Notifications',
        'mailable' => 'App\\Mail',
        'policy' => 'App\\Policies',
        'event' => 'App\\Events',
        'listener' => 'App\\Listeners',
        'middleware' => 'App\\Http\\Middleware',
    ];

    /**
     * Generate a single stub file.
     *
     * @return array{path: string, content: string}
     */
    public function generate(string $type, string $className, ?string $namespace = null): array
    {
        $stubFile = self::STUB_MAP[$type] ?? null;
        if ($stubFile === null) {
            throw new \InvalidArgumentException("Unknown stub type: {$type}");
        }

        $namespace ??= self::DEFAULT_NAMESPACES[$type] ?? 'App';

        $stubPath = $this->getStubsPath().'/'.$stubFile;
        if (! file_exists($stubPath)) {
            throw new \RuntimeException("Stub file not found: {$stubPath}");
        }

        $content = (string) file_get_contents($stubPath);
        $content = $this->replacePlaceholders($content, $className, $namespace);

        return [
            'path' => $this->buildFilePath($type, $className),
            'content' => $content,
        ];
    }

    /**
     * Publish all AI stubs to the project's stubs/ directory.
     *
     * @return array{files_created: int, changes: array<string>}
     */
    public function publish(string $basePath, bool $dryRun = false): array
    {
        $targetDir = rtrim($basePath, '/').'/stubs';
        $sourcePath = $this->getStubsPath();
        $filesCreated = 0;
        $changes = [];

        foreach (self::STUB_MAP as $type => $stubFile) {
            $source = "$sourcePath/$stubFile";
            $target = "$targetDir/$stubFile";

            if (! file_exists($source)) {
                continue;
            }

            if (file_exists($target)) {
                $changes[] = "{$stubFile} already exists in stubs/, skipping.";

                continue;
            }

            if ($dryRun) {
                $changes[] = "[dry-run] Would publish {$stubFile} to stubs/";

                continue;
            }

            if (! is_dir($targetDir)) {
                mkdir($targetDir, 0755, true);
            }

            copy($source, $target);
            $filesCreated++;
            $changes[] = "Published {$stubFile} to stubs/";
        }

        return [
            'files_created' => $filesCreated,
            'changes' => $changes,
        ];
    }

    /**
     * @return array<string>
     */
    public function getAvailableTypes(): array
    {
        return array_keys(self::STUB_MAP);
    }

    private function getStubsPath(): string
    {
        return dirname(__DIR__, 2).'/stubs';
    }

    private function replacePlaceholders(string $content, string $className, string $namespace): string
    {
        $modelVariable = lcfirst($className);

        return str_replace(
            ['{{ namespace }}', '{{ class }}', '{{ model }}', '{{ modelVariable }}'],
            [$namespace, $className, $className, $modelVariable],
            $content,
        );
    }

    private function buildFilePath(string $type, string $className): string
    {
        $dirMap = [
            'model' => 'app/Models',
            'controller' => 'app/Http/Controllers',
            'job' => 'app/Jobs',
            'notification' => 'app/Notifications',
            'mailable' => 'app/Mail',
            'policy' => 'app/Policies',
            'event' => 'app/Events',
            'listener' => 'app/Listeners',
            'middleware' => 'app/Http/Middleware',
        ];

        $dir = $dirMap[$type] ?? 'app';

        return "$dir/$className.php";
    }
}
