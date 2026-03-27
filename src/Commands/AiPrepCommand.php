<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Commands;

use Illuminate\Console\Command;
use JayGaha\AiPrepKit\Analyzers\CodeScanner;
use JayGaha\AiPrepKit\Analyzers\LarastanAnalyzer;
use JayGaha\AiPrepKit\Analyzers\PatternEnforcerAnalyzer;
use JayGaha\AiPrepKit\Analyzers\PintAnalyzer;
use JayGaha\AiPrepKit\Analyzers\TestCoverageAnalyzer;
use JayGaha\AiPrepKit\Analyzers\TypingAnalyzer;
use JayGaha\AiPrepKit\AuditPipeline;
use JayGaha\AiPrepKit\Contracts\Analyzer;
use JayGaha\AiPrepKit\Contracts\Detector;
use JayGaha\AiPrepKit\Contracts\Fixer;
use JayGaha\AiPrepKit\Contracts\PromptScenario;
use JayGaha\AiPrepKit\Contracts\ReportRenderer;
use JayGaha\AiPrepKit\Data\AnalyzerResult;
use JayGaha\AiPrepKit\Data\DetectorResult;
use JayGaha\AiPrepKit\Data\FixerResult;
use JayGaha\AiPrepKit\Data\SimulationPrompt;
use JayGaha\AiPrepKit\Data\SimulationResult;
use JayGaha\AiPrepKit\Fixers\ControllerRefactorFixer;
use JayGaha\AiPrepKit\Fixers\LarastanFixer;
use JayGaha\AiPrepKit\Fixers\PatternEnforcerFixer;
use JayGaha\AiPrepKit\Fixers\PintFixer;
use JayGaha\AiPrepKit\Fixers\RectorFixer;
use JayGaha\AiPrepKit\Fixers\TestGeneratorFixer;
use JayGaha\AiPrepKit\FixPipeline;
use JayGaha\AiPrepKit\Guidelines\Detectors\ArchitecturePatternDetector;
use JayGaha\AiPrepKit\Guidelines\Detectors\AuthPatternDetector;
use JayGaha\AiPrepKit\Guidelines\Detectors\MailPatternDetector;
use JayGaha\AiPrepKit\Guidelines\Detectors\QueuePatternDetector;
use JayGaha\AiPrepKit\Guidelines\Detectors\TestingPatternDetector;
use JayGaha\AiPrepKit\Guidelines\GuidelinesGenerator;
use JayGaha\AiPrepKit\Guidelines\MarkdownRenderer;
use JayGaha\AiPrepKit\Guidelines\ProjectScanner;
use JayGaha\AiPrepKit\Hooks\HookManager;
use JayGaha\AiPrepKit\Plugins\PluginManager;
use JayGaha\AiPrepKit\Refactors\ControllerInspector;
use JayGaha\AiPrepKit\Reports\HtmlRenderer;
use JayGaha\AiPrepKit\Reports\JsonRenderer;
use JayGaha\AiPrepKit\Rules\PatternEnforcer;
use JayGaha\AiPrepKit\Rules\UseGatesForAuthRule;
use JayGaha\AiPrepKit\Rules\UseHorizonForQueuesRule;
use JayGaha\AiPrepKit\Rules\UseMailablesForMailRule;
use JayGaha\AiPrepKit\Scoring\ReadinessScoreCalculator;
use JayGaha\AiPrepKit\Simulation\Scenarios\ApiEndpointScenario;
use JayGaha\AiPrepKit\Simulation\Scenarios\CrudScenario;
use JayGaha\AiPrepKit\Simulation\Scenarios\NotificationScenario;
use JayGaha\AiPrepKit\Simulation\Scenarios\RefactorScenario;
use JayGaha\AiPrepKit\Simulation\Scenarios\TestScenario;
use JayGaha\AiPrepKit\Simulation\SimulationEngine;
use JayGaha\AiPrepKit\Simulation\SimulationRenderer;
use JayGaha\AiPrepKit\Stubs\StubGenerator;
use JayGaha\AiPrepKit\Support\GitGuard;

class AiPrepCommand extends Command
{
    protected $signature = 'ai:prep
        {--audit : Run a codebase scan and generate a readiness report}
        {--fix : Apply automatic fixes to improve AI readiness}
        {--generate-guidelines : Create an MCP-compatible AGENTS.md file}
        {--dry-run : Preview changes without writing files (use with --fix)}
        {--format=html : Report format: html or json (use with --audit)}
        {--force : Skip git safety checks (use with --fix)}
        {--publish-stubs : Publish AI-enhanced stub templates to your project}
        {--simulate : Run AI agent simulation to predict behavior}
        {--prompt= : Custom prompt for simulation (use with --simulate)}';

    protected $description = 'Audit, optimize, and prepare your Laravel codebase for AI agent integration';

    public function handle(): int
    {
        if (! $this->option('audit') && ! $this->option('fix') && ! $this->option('generate-guidelines') && ! $this->option('publish-stubs') && ! $this->option('simulate')) {
            $this->error('Please specify at least one action: --audit, --fix, --generate-guidelines, --publish-stubs, or --simulate');
            $this->newLine();
            $this->line('Usage examples:');
            $this->line('  php artisan ai:prep --audit');
            $this->line('  php artisan ai:prep --fix --dry-run');
            $this->line('  php artisan ai:prep --generate-guidelines');
            $this->line('  php artisan ai:prep --publish-stubs');
            $this->line('  php artisan ai:prep --simulate');
            $this->line('  php artisan ai:prep --simulate --prompt="Add CRUD to OrderController"');

            return self::FAILURE;
        }

        $pluginManager = $this->buildPluginManager();

        if ($this->option('audit')) {
            return $this->runAudit($pluginManager);
        }

        if ($this->option('fix')) {
            return $this->runFix($pluginManager);
        }

        if ($this->option('generate-guidelines')) {
            return $this->runGenerateGuidelines($pluginManager);
        }

        if ($this->option('publish-stubs')) {
            return $this->runPublishStubs();
        }

        if ($this->option('simulate')) {
            return $this->runSimulate($pluginManager);
        }

        return self::SUCCESS;
    }

    protected function runAudit(PluginManager $pluginManager): int
    {
        $this->info('Running AI readiness audit...');
        $this->newLine();

        $basePath = (string) base_path();
        $scanner = new CodeScanner;

        $pipeline = new AuditPipeline(new ReadinessScoreCalculator);
        $pipeline->addAnalyzer(new TypingAnalyzer($scanner));

        if (config('ai-prep-kit.fixers.pint', true)) {
            $pipeline->addAnalyzer(new PintAnalyzer);
        }

        if (config('ai-prep-kit.fixers.larastan', true)) {
            $pipeline->addAnalyzer(new LarastanAnalyzer);
        }

        $pipeline->addAnalyzer(new TestCoverageAnalyzer);

        if (config('ai-prep-kit.fixers.pattern_enforcement', true)) {
            $pipeline->addAnalyzer(new PatternEnforcerAnalyzer(
                new ProjectScanner,
                $this->buildPatternEnforcer(),
            ));
        }

        foreach ($pluginManager->allAnalyzers() as $analyzer) {
            $pipeline->addAnalyzer($analyzer);
        }

        $report = $pipeline->run($basePath, function (Analyzer $analyzer, AnalyzerResult $result): void {
            $icon = match (true) {
                $result->score >= 80 => '<fg=green>PASS</>',
                $result->score >= 50 => '<fg=yellow>WARN</>',
                default => '<fg=red>FAIL</>',
            };

            $this->line("  [{$icon}] {$result->label}: <options=bold>{$result->score}</>/100");
        });

        $this->newLine();

        $scoreColor = match ($report->classification) {
            'pass' => 'green',
            'warn' => 'yellow',
            default => 'red',
        };

        $this->line("  Overall Score: <fg={$scoreColor};options=bold>{$report->overallScore}/100</> [{$report->classification}]");
        $this->newLine();

        // Render report
        /** @var string $format */
        $format = $this->option('format');
        $renderer = $this->getRenderer($format);

        /** @var string $outputPath */
        $outputPath = config('ai-prep-kit.report_path', 'storage/ai-prep-kit');
        $absoluteOutputPath = $basePath.'/'.$outputPath;
        $filePath = $pipeline->renderReport($report, $renderer, $absoluteOutputPath);

        $this->info('Report saved to: '.str_replace(rtrim($basePath, '/').'/', '', $filePath));

        // Show top suggestions
        if (! empty($report->allSuggestions)) {
            $this->newLine();
            $this->line('<fg=yellow>Top suggestions:</>');
            foreach (array_slice($report->allSuggestions, 0, 10) as $suggestion) {
                $this->line("  - {$suggestion}");
            }
        }

        return self::SUCCESS;
    }

    protected function runFix(PluginManager $pluginManager): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $force = (bool) $this->option('force');
        $basePath = (string) base_path();

        // Git safety check
        $gitGuard = new GitGuard;
        $guardResult = $gitGuard->ensureSafeToFix($basePath, $force);

        if ($guardResult->warning !== null) {
            $this->warn($guardResult->warning);
        }

        if ($guardResult->blocked) {
            return self::FAILURE;
        }

        if ($dryRun) {
            $this->info('Running fixes in dry-run mode (no files will be modified)...');
        } else {
            $this->info('Applying automatic fixes...');
        }

        $this->newLine();

        $pipeline = new FixPipeline;

        if (config('ai-prep-kit.fixers.pint', true)) {
            $pipeline->addFixer(new PintFixer);
        }

        if (config('ai-prep-kit.fixers.larastan', true)) {
            $pipeline->addFixer(new LarastanFixer);
        }

        if (config('ai-prep-kit.fixers.rector', true)) {
            $pipeline->addFixer(new RectorFixer);
        }

        if (config('ai-prep-kit.fixers.test_generator', true)) {
            $pipeline->addFixer(new TestGeneratorFixer(new CodeScanner));
        }

        if (config('ai-prep-kit.fixers.controller_refactor', true)) {
            $pipeline->addFixer(new ControllerRefactorFixer(new ControllerInspector));
        }

        if (config('ai-prep-kit.fixers.pattern_enforcement', true)) {
            $pipeline->addFixer(new PatternEnforcerFixer(
                new ProjectScanner,
                $this->buildPatternEnforcer(),
            ));
        }

        foreach ($pluginManager->allFixers() as $fixer) {
            $pipeline->addFixer($fixer);
        }

        $report = $pipeline->run($basePath, $dryRun, function (Fixer $fixer, FixerResult $result): void {
            if ($result->skipped) {
                $this->line("  [<fg=yellow>SKIP</>] {$result->label}: {$result->skipReason}");

                return;
            }

            $icon = $result->success ? '<fg=green>DONE</>' : '<fg=red>FAIL</>';
            $this->line("  [{$icon}] {$result->label}: {$result->filesChanged} file(s) changed");

            foreach (array_slice($result->errors, 0, 5) as $error) {
                $this->line("         <fg=red>{$error}</>");
            }
        });

        $this->newLine();
        $this->line("  Fixers run: <options=bold>{$report->fixersRun}</>, Skipped: {$report->fixersSkipped}, Failed: {$report->fixersFailed}");
        $this->line("  Total files changed: <options=bold>{$report->totalFilesChanged}</>");

        if (! empty($report->allChanges)) {
            $this->newLine();
            $this->line('<fg=green>Changes:</>');
            foreach (array_slice($report->allChanges, 0, 20) as $change) {
                $this->line("  - {$change}");
            }
        }

        if (! empty($report->allErrors)) {
            $this->newLine();
            $this->line('<fg=red>Errors:</>');
            foreach (array_slice($report->allErrors, 0, 10) as $error) {
                $this->line("  - {$error}");
            }
        }

        return self::SUCCESS;
    }

    protected function runGenerateGuidelines(PluginManager $pluginManager): int
    {
        $this->info('Generating AGENTS.md guidelines...');
        $this->newLine();

        $basePath = (string) base_path();

        $generator = new GuidelinesGenerator(new ProjectScanner, new MarkdownRenderer);

        if (config('ai-prep-kit.guidelines.detectors.queue', true)) {
            $generator->addDetector(new QueuePatternDetector);
        }

        if (config('ai-prep-kit.guidelines.detectors.mail', true)) {
            $generator->addDetector(new MailPatternDetector);
        }

        if (config('ai-prep-kit.guidelines.detectors.auth', true)) {
            $generator->addDetector(new AuthPatternDetector);
        }

        if (config('ai-prep-kit.guidelines.detectors.architecture', true)) {
            $generator->addDetector(new ArchitecturePatternDetector);
        }

        if (config('ai-prep-kit.guidelines.detectors.testing', true)) {
            $generator->addDetector(new TestingPatternDetector);
        }

        foreach ($pluginManager->allDetectors() as $detector) {
            $generator->addDetector($detector);
        }

        $filePath = $generator->generate($basePath, function (Detector $detector, DetectorResult $result): void {
            $patternCount = count($result->patterns);
            $icon = $patternCount > 0 ? '<fg=green>FOUND</>' : '<fg=yellow>NONE</>';
            $this->line("  [{$icon}] {$result->label}: {$patternCount} pattern(s) detected");
        });

        $this->newLine();
        $this->info('AGENTS.md saved to: '.str_replace(rtrim($basePath, '/').'/', '', $filePath));

        return self::SUCCESS;
    }

    protected function runPublishStubs(): int
    {
        $this->info('Publishing AI-enhanced stub templates...');
        $this->newLine();

        $basePath = (string) base_path();
        $generator = new StubGenerator;
        $result = $generator->publish($basePath);

        foreach ($result['changes'] as $change) {
            $this->line("  - {$change}");
        }

        $this->newLine();
        $this->info("Published {$result['files_created']} stub(s) to stubs/ directory.");

        return self::SUCCESS;
    }

    protected function runSimulate(PluginManager $pluginManager): int
    {
        $this->info('Running AI agent simulation...');
        $this->newLine();

        $basePath = (string) base_path();

        $engine = new SimulationEngine(
            new ProjectScanner,
            new ControllerInspector,
            $this->buildPatternEnforcer(),
        );
        if (config('ai-prep-kit.simulation.scenarios.crud', true)) {
            $engine->addScenario(new CrudScenario);
        }

        if (config('ai-prep-kit.simulation.scenarios.notification', true)) {
            $engine->addScenario(new NotificationScenario);
        }

        if (config('ai-prep-kit.simulation.scenarios.api_endpoint', true)) {
            $engine->addScenario(new ApiEndpointScenario);
        }

        if (config('ai-prep-kit.simulation.scenarios.test', true)) {
            $engine->addScenario(new TestScenario);
        }

        if (config('ai-prep-kit.simulation.scenarios.refactor', true)) {
            $engine->addScenario(new RefactorScenario);
        }

        foreach ($pluginManager->allScenarios() as $scenario) {
            $engine->addScenario($scenario);
        }

        // Build prompts from --prompt option or auto-discover
        $prompts = [];
        /** @var string|null $promptText */
        $promptText = $this->option('prompt');
        if ($promptText !== null) {
            $prompts[] = $this->parsePrompt($promptText);
        }

        $report = $engine->simulate($basePath, $prompts, function (PromptScenario $scenario, SimulationResult $result): void {
            $actionCount = count($result->predictedActions);
            $obstacleCount = count($result->predictedObstacles);
            $icon = $obstacleCount === 0 ? '<fg=green>PASS</>' : ($obstacleCount <= 2 ? '<fg=yellow>WARN</>' : '<fg=red>RISK</>');
            $this->line("  [{$icon}] {$result->label}: {$actionCount} action(s), {$obstacleCount} obstacle(s)");
        });

        // Enhance report with AI tool hooks
        $hookManager = $this->buildHookManager();
        $report = $hookManager->enhanceSimulation($report);

        $this->newLine();
        $this->line("  Scenarios: <options=bold>{$this->countResults($report->results)}</>, Actions: {$report->totalActions}, Obstacles: {$report->totalObstacles}");
        $this->line("  AI Readiness Estimate: <options=bold>{$report->readinessEstimate}/100</>");

        // Render report
        $renderer = new SimulationRenderer;
        $markdown = $renderer->render($report);

        /** @var string $filename */
        $filename = config('ai-prep-kit.simulation.output_filename', 'simulation-report.md');
        $filePath = rtrim($basePath, '/').'/'.$filename;
        file_put_contents($filePath, $markdown);

        $this->newLine();
        $this->info('Simulation report saved to: '.str_replace(rtrim($basePath, '/').'/', '', $filePath));

        return self::SUCCESS;
    }

    protected function parsePrompt(string $text): SimulationPrompt
    {
        // Try to match common patterns
        $text = trim($text);

        // "Add CRUD to XController"
        if (preg_match('/(?:add|create)\s+crud\s+(?:to|for)\s+(\w+)/i', $text, $matches)) {
            return new SimulationPrompt(
                scenarioKey: 'crud',
                description: $text,
                parameters: ['controller' => $matches[1]],
            );
        }

        // "Add email/notification when X"
        if (preg_match('/(?:add|create|send)\s+(?:email|notification|mail)/i', $text)) {
            return new SimulationPrompt(
                scenarioKey: 'notification',
                description: $text,
            );
        }

        // "Add API endpoint for X"
        if (preg_match('/(?:add|create)\s+api\s+(?:endpoint|route)\s+(?:for|to)\s+(\w+)/i', $text, $matches)) {
            return new SimulationPrompt(
                scenarioKey: 'api_endpoint',
                description: $text,
                parameters: ['resource' => $matches[1]],
            );
        }

        // "Write tests for X"
        if (preg_match('/(?:write|create|add|generate)\s+tests?\s+(?:for|to)\s+(\w+)/i', $text, $matches)) {
            return new SimulationPrompt(
                scenarioKey: 'test',
                description: $text,
                parameters: ['class' => $matches[1]],
            );
        }

        // "Refactor X"
        if (preg_match('/refactor\s+(\w+)/i', $text, $matches)) {
            return new SimulationPrompt(
                scenarioKey: 'refactor',
                description: $text,
                parameters: ['class' => $matches[1]],
            );
        }

        // Default to CRUD scenario
        return new SimulationPrompt(
            scenarioKey: 'crud',
            description: $text,
        );
    }

    /**
     * @param  array<SimulationResult>  $results
     */
    protected function countResults(array $results): int
    {
        return count($results);
    }

    protected function buildPluginManager(): PluginManager
    {
        $manager = new PluginManager;

        /** @var array<string, string> $plugins */
        $plugins = config('ai-prep-kit.plugins', []);
        $manager->loadFromConfig($plugins);

        return $manager;
    }

    protected function buildHookManager(): HookManager
    {
        $manager = new HookManager;

        /** @var array<string, string> $hooks */
        $hooks = config('ai-prep-kit.hooks', []);
        $manager->loadFromConfig($hooks);

        return $manager;
    }

    protected function buildPatternEnforcer(): PatternEnforcer
    {
        $enforcer = new PatternEnforcer;

        if (config('ai-prep-kit.rules.use_horizon_for_queues', true)) {
            $enforcer->addRule(new UseHorizonForQueuesRule);
        }

        if (config('ai-prep-kit.rules.use_mailables_for_mail', true)) {
            $enforcer->addRule(new UseMailablesForMailRule);
        }

        if (config('ai-prep-kit.rules.use_gates_for_auth', true)) {
            $enforcer->addRule(new UseGatesForAuthRule);
        }

        return $enforcer;
    }

    protected function getRenderer(string $format): ReportRenderer
    {
        return match ($format) {
            'json' => new JsonRenderer,
            default => new HtmlRenderer,
        };
    }
}
