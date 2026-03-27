<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Guidelines;

use JayGaha\AiPrepKit\Data\ClassInfo;
use PhpParser\Error;
use PhpParser\Node;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\TraitUse;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitorAbstract;
use PhpParser\ParserFactory;
use Symfony\Component\Finder\Finder;

class ProjectScanner
{
    /**
     * Scan all PHP files and return class-level metadata.
     *
     * @param  array<string>  $paths
     * @param  array<string>  $exclude
     * @return array<ClassInfo>
     */
    public function scan(string $basePath, array $paths, array $exclude = []): array
    {
        $files = $this->findPhpFiles($basePath, $paths, $exclude);
        $results = [];

        foreach ($files as $file) {
            $info = $this->analyzeFile($file->getRealPath());
            if ($info !== null) {
                $results[] = $info;
            }
        }

        return $results;
    }

    public function analyzeFile(string $filePath): ?ClassInfo
    {
        $code = file_get_contents($filePath);
        if ($code === false) {
            return null;
        }

        $parser = (new ParserFactory)->createForNewestSupportedVersion();

        try {
            $ast = $parser->parse($code);
        } catch (Error) {
            return null;
        }

        if ($ast === null) {
            return null;
        }

        $visitor = new class extends NodeVisitorAbstract
        {
            public ?string $className = null;

            public ?string $namespace = null;

            public ?string $parentClass = null;

            /** @var array<string> */
            public array $interfaces = [];

            /** @var array<string> */
            public array $traits = [];

            /** @var array<string> */
            public array $facadeCalls = [];

            public function enterNode(Node $node): ?int
            {
                if ($node instanceof Node\Stmt\Namespace_) {
                    $this->namespace = $node->name?->toString();
                }

                if ($node instanceof Class_) {
                    $this->className = $node->name?->toString();

                    if ($node->extends !== null) {
                        $this->parentClass = $node->extends->getLast();
                    }

                    foreach ($node->implements as $interface) {
                        $this->interfaces[] = $interface->getLast();
                    }
                }

                if ($node instanceof TraitUse) {
                    foreach ($node->traits as $trait) {
                        $this->traits[] = $trait->getLast();
                    }
                }

                if ($node instanceof StaticCall && $node->class instanceof Name) {
                    $name = $node->class->getLast();
                    if (! in_array($name, $this->facadeCalls, true) && $name !== 'self' && $name !== 'static' && $name !== 'parent') {
                        $this->facadeCalls[] = $name;
                    }
                }

                return null;
            }
        };

        $traverser = new NodeTraverser;
        $traverser->addVisitor($visitor);
        $traverser->traverse($ast);

        return new ClassInfo(
            filePath: $filePath,
            className: $visitor->className,
            namespace: $visitor->namespace,
            parentClass: $visitor->parentClass,
            interfaces: $visitor->interfaces,
            traits: $visitor->traits,
            facadeCalls: $visitor->facadeCalls,
        );
    }

    /**
     * Parse composer.json and return package names with version constraints.
     *
     * @return array<string, string>
     */
    public function parseComposerJson(string $basePath): array
    {
        $path = rtrim($basePath, '/').'/composer.json';

        if (! file_exists($path)) {
            return [];
        }

        $content = file_get_contents($path);
        if ($content === false) {
            return [];
        }

        /** @var array{require?: array<string, string>, require-dev?: array<string, string>}|null $data */
        $data = json_decode($content, true);
        if (! is_array($data)) {
            return [];
        }

        $packages = [];

        if (isset($data['require'])) {
            foreach ($data['require'] as $name => $version) {
                $packages[(string) $name] = (string) $version;
            }
        }

        if (isset($data['require-dev'])) {
            foreach ($data['require-dev'] as $name => $version) {
                $packages[(string) $name] = (string) $version;
            }
        }

        return $packages;
    }

    /**
     * Detect existing directories within the app/ folder.
     *
     * @return array<string>
     */
    public function detectDirectories(string $basePath): array
    {
        $appPath = rtrim($basePath, '/').'/app';

        if (! is_dir($appPath)) {
            return [];
        }

        $directories = [];
        $candidates = [
            'Models',
            'Http/Controllers',
            'Http/Requests',
            'Http/Resources',
            'Http/Middleware',
            'Services',
            'Actions',
            'Repositories',
            'Events',
            'Listeners',
            'Jobs',
            'Mail',
            'Notifications',
            'Policies',
            'Providers',
            'Console',
            'Exceptions',
            'Enums',
            'Data',
            'DTOs',
            'Traits',
            'Concerns',
            'Observers',
            'Rules',
            'View/Components',
            'Casts',
        ];

        foreach ($candidates as $dir) {
            if (is_dir("$appPath/$dir")) {
                $directories[] = "app/$dir";
            }
        }

        return $directories;
    }

    /**
     * Detect the test framework in use.
     *
     * @param  array<string, string>  $composerPackages
     */
    public function detectTestFramework(array $composerPackages): ?string
    {
        if (isset($composerPackages['pestphp/pest'])) {
            return 'Pest';
        }

        if (isset($composerPackages['phpunit/phpunit'])) {
            return 'PHPUnit';
        }

        return null;
    }

    /**
     * @param  array<string>  $paths
     * @param  array<string>  $exclude
     */
    protected function findPhpFiles(string $basePath, array $paths, array $exclude): Finder
    {
        $absolutePaths = array_map(
            fn (string $path) => "$basePath/".ltrim($path, '/'),
            $paths,
        );

        $existingPaths = array_filter($absolutePaths, fn (string $p) => is_dir($p));

        if (empty($existingPaths)) {
            return (new Finder)->in($basePath)->name('*.php')->depth(0)->files();
        }

        $finder = (new Finder)
            ->in($existingPaths)
            ->name('*.php')
            ->files();

        foreach ($exclude as $dir) {
            $finder->notPath($dir);
        }

        return $finder;
    }
}
