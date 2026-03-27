<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Simulation\Scenarios;

use JayGaha\AiPrepKit\Contracts\PromptScenario;
use JayGaha\AiPrepKit\Data\ClassInfo;
use JayGaha\AiPrepKit\Data\ControllerInspection;
use JayGaha\AiPrepKit\Data\PredictedAction;
use JayGaha\AiPrepKit\Data\PredictedObstacle;
use JayGaha\AiPrepKit\Data\SimulationPrompt;
use JayGaha\AiPrepKit\Data\SimulationResult;

class TestScenario implements PromptScenario
{
    public function key(): string
    {
        return 'test';
    }

    public function label(): string
    {
        return 'Test Generation';
    }

    public function simulate(
        string $basePath,
        SimulationPrompt $prompt,
        array $classInfos,
        array $inspections,
        array $ruleResults,
        array $directories,
    ): SimulationResult {
        $target = $prompt->parameters['class'] ?? 'TargetClass';
        $actions = [];
        $obstacles = [];
        $suggestions = [];

        // Detect test framework
        $testFramework = $this->detectTestFramework($basePath);

        // Find target class
        $targetClass = $this->findClassByName($target, $classInfos);
        $targetInspection = $this->findInspection($target, $inspections);

        // Predict test file creation
        $testPath = $this->inferTestPath($target, $testFramework);
        $actions[] = new PredictedAction(
            type: 'create_file',
            description: "Create {$testFramework} test file for {$target}",
            filePath: $testPath,
            confidence: $targetClass !== null ? 'high' : 'medium',
        );

        // Check if target exists
        if ($targetClass === null) {
            $obstacles[] = new PredictedObstacle(
                severity: 'error',
                description: "Class {$target} not found in the codebase — AI agent cannot generate meaningful tests",
                suggestion: "Ensure {$target} exists before requesting test generation",
            );
        }

        // Detect existing test patterns
        $hasExistingTests = $this->hasExistingTests($basePath);
        if (! $hasExistingTests) {
            $obstacles[] = new PredictedObstacle(
                severity: 'warning',
                description: 'No existing tests found — AI agent has no reference patterns to follow',
                suggestion: 'Create a sample test file first to establish testing conventions',
            );
        }

        // Check for controller complexity
        if ($targetInspection !== null) {
            $totalComplexity = 0;
            foreach ($targetInspection->methods as $method) {
                $totalComplexity += $method->complexityScore;

                $actions[] = new PredictedAction(
                    type: 'add_method',
                    description: "Add test for {$target}::{$method->methodName}()",
                    confidence: $method->complexityScore <= 5 ? 'high' : 'medium',
                );
            }

            if ($totalComplexity > 20) {
                $obstacles[] = new PredictedObstacle(
                    severity: 'warning',
                    description: "High overall complexity ({$totalComplexity}) in {$target} — tests may miss edge cases",
                    suggestion: 'Refactor complex methods before generating tests for better coverage',
                );
            }
        }

        // Framework-specific suggestions
        if ($testFramework === 'Pest') {
            $suggestions[] = 'Project uses Pest — test will use function-based syntax with expect()';
        } else {
            $suggestions[] = 'Project uses PHPUnit — test will use class-based syntax with assertX()';
        }

        return new SimulationResult(
            scenarioKey: $this->key(),
            label: $this->label(),
            promptDescription: $prompt->description,
            predictedActions: $actions,
            predictedObstacles: $obstacles,
            suggestions: $suggestions,
        );
    }

    public function builtInPrompts(array $classInfos): array
    {
        $prompts = [];

        // Find controllers that could use tests
        foreach ($classInfos as $info) {
            if ($info->className !== null && str_ends_with($info->className, 'Controller')) {
                $prompts[] = new SimulationPrompt(
                    scenarioKey: $this->key(),
                    description: "Write tests for {$info->className}",
                    parameters: ['class' => $info->className],
                );
            }
        }

        return $prompts;
    }

    protected function detectTestFramework(string $basePath): string
    {
        $composerPath = rtrim($basePath, '/').'/composer.json';
        if (! file_exists($composerPath)) {
            return 'PHPUnit';
        }

        $content = file_get_contents($composerPath);
        if ($content === false) {
            return 'PHPUnit';
        }

        /** @var array<string, mixed> $composer */
        $composer = json_decode($content, true) ?? [];

        $allDeps = array_merge(
            $composer['require'] ?? [],
            $composer['require-dev'] ?? [],
        );

        if (isset($allDeps['pestphp/pest'])) {
            return 'Pest';
        }

        return 'PHPUnit';
    }

    protected function inferTestPath(string $className, string $framework): string
    {
        $baseName = str_replace('Controller', '', $className);
        $testName = $baseName !== '' ? $baseName : $className;

        return "tests/Feature/{$testName}Test.php";
    }

    protected function hasExistingTests(string $basePath): bool
    {
        $testsDir = rtrim($basePath, '/').'/tests';

        return is_dir($testsDir);
    }

    /**
     * @param  array<ClassInfo>  $classInfos
     */
    protected function findClassByName(string $name, array $classInfos): ?ClassInfo
    {
        foreach ($classInfos as $info) {
            if ($info->className === $name) {
                return $info;
            }
        }

        return null;
    }

    /**
     * @param  array<ControllerInspection>  $inspections
     */
    protected function findInspection(string $name, array $inspections): ?ControllerInspection
    {
        foreach ($inspections as $inspection) {
            if ($inspection->className === $name) {
                return $inspection;
            }
        }

        return null;
    }
}
