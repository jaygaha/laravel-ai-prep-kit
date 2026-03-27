<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Analyzers;

use JayGaha\AiPrepKit\Data\FileAnalysis;
use JayGaha\AiPrepKit\Data\MethodAnalysis;
use PhpParser\Error;
use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitorAbstract;
use PhpParser\ParserFactory;
use Symfony\Component\Finder\Finder;

class CodeScanner
{
    /**
     * Scan all PHP files in the given paths and return file analyses.
     *
     * @param  array<string>  $paths
     * @param  array<string>  $exclude
     * @return array<FileAnalysis>
     */
    public function scan(string $basePath, array $paths, array $exclude = []): array
    {
        $files = $this->findPhpFiles($basePath, $paths, $exclude);
        $results = [];

        foreach ($files as $file) {
            $analysis = $this->analyzeFile($file->getRealPath());
            if ($analysis !== null) {
                $results[] = $analysis;
            }
        }

        return $results;
    }

    public function analyzeFile(string $filePath): ?FileAnalysis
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

            /** @var array<MethodAnalysis> */
            public array $methods = [];

            public function enterNode(Node $node): ?int
            {
                if ($node instanceof Node\Stmt\Namespace_) {
                    $this->namespace = $node->name?->toString();
                }

                if ($node instanceof Class_) {
                    $this->className = $node->name?->toString();
                }

                if ($node instanceof ClassMethod) {
                    $hasReturnType = $node->returnType !== null;
                    $paramCount = count($node->params);
                    $typedParams = count(array_filter(
                        $node->params,
                        fn (Node\Param $p) => $p->type !== null,
                    ));

                    $this->methods[] = new MethodAnalysis(
                        name: $node->name->toString(),
                        hasReturnType: $hasReturnType,
                        parameterCount: $paramCount,
                        typedParameterCount: $typedParams,
                        allParametersTyped: $paramCount === 0 || $typedParams === $paramCount,
                        lineNumber: $node->getStartLine(),
                    );
                }

                return null;
            }
        };

        $traverser = new NodeTraverser;
        $traverser->addVisitor($visitor);
        $traverser->traverse($ast);

        return new FileAnalysis(
            filePath: $filePath,
            className: $visitor->className,
            namespace: $visitor->namespace,
            methods: $visitor->methods,
        );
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

        // Filter to only existing directories
        $existingPaths = array_filter($absolutePaths, is_dir(...));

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
