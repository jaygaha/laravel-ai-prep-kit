<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Excluded Directories
    |--------------------------------------------------------------------------
    |
    | Directories to skip during audit and fix scans.
    |
    */
    'exclude' => [
        'vendor',
        'node_modules',
        'storage',
        'bootstrap/cache',
    ],

    /*
    |--------------------------------------------------------------------------
    | Scan Paths
    |--------------------------------------------------------------------------
    |
    | Directories to scan (relative to project root). Defaults to app/.
    |
    */
    'paths' => [
        'app',
    ],

    /*
    |--------------------------------------------------------------------------
    | Score Weights
    |--------------------------------------------------------------------------
    |
    | Weight of each analyzer in the composite readiness score (0–100).
    | Weights are normalized, so they don't need to sum to 100.
    |
    */
    'weights' => [
        'typing' => 30,
        'test_coverage' => 25,
        'pint' => 20,
        'larastan' => 25,
        'pattern_enforcement' => 15,
    ],

    /*
    |--------------------------------------------------------------------------
    | Score Thresholds
    |--------------------------------------------------------------------------
    |
    | Minimum scores for pass/warn/fail classification in reports.
    |
    */
    'thresholds' => [
        'pass' => 80,
        'warn' => 50,
    ],

    /*
    |--------------------------------------------------------------------------
    | Report Format
    |--------------------------------------------------------------------------
    |
    | Default output format for audit reports: 'html' or 'json'.
    |
    */
    'report_format' => 'html',

    /*
    |--------------------------------------------------------------------------
    | Report Output Path
    |--------------------------------------------------------------------------
    |
    | Where to write generated reports (relative to project root).
    |
    */
    'report_path' => 'storage/ai-prep-kit',

    /*
    |--------------------------------------------------------------------------
    | Cache Driver
    |--------------------------------------------------------------------------
    |
    | Cache store for incremental audit results. Set to null to disable.
    | Uses Laravel's cache system — any configured driver works.
    |
    */
    'cache' => [
        'enabled' => true,
        'store' => null,
        'ttl' => 3600,
    ],

    /*
    |--------------------------------------------------------------------------
    | Larastan Target Level
    |--------------------------------------------------------------------------
    |
    | PHPStan/Larastan analysis level (0–9). Level 9 is the strictest.
    |
    */
    'larastan_level' => 9,

    /*
    |--------------------------------------------------------------------------
    | Fixers
    |--------------------------------------------------------------------------
    |
    | Enable/disable individual fixers in the --fix pipeline.
    |
    */
    'fixers' => [
        'pint' => true,
        'larastan' => true,
        'rector' => true,
        'test_generator' => true,
        'controller_refactor' => true,
        'pattern_enforcement' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Pattern Rules
    |--------------------------------------------------------------------------
    |
    | Enable/disable pattern enforcement rules.
    |
    */
    'rules' => [
        'use_horizon_for_queues' => true,
        'use_mailables_for_mail' => true,
        'use_gates_for_auth' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Controller Refactoring
    |--------------------------------------------------------------------------
    |
    | Configuration for the controller refactoring fixer.
    | Controls thresholds for "bloated" detection and which generators run.
    |
    */
    'refactors' => [
        'line_threshold' => 20,
        'complexity_threshold' => 5,
        'generate_form_requests' => true,
        'generate_dtos' => true,
        'generate_actions' => true,
        'rewrite_controllers' => false,
    ],

    /*
    |--------------------------------------------------------------------------
    | Guidelines Generator
    |--------------------------------------------------------------------------
    |
    | Configuration for the AGENTS.md guidelines generator (--generate-guidelines).
    |
    */
    'guidelines' => [
        'output_filename' => 'AGENTS.md',
        'detectors' => [
            'queue' => true,
            'mail' => true,
            'auth' => true,
            'architecture' => true,
            'testing' => true,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Git Safety
    |--------------------------------------------------------------------------
    |
    | When true, --fix will refuse to run on a dirty working tree
    | unless --force is passed.
    |
    */
    'git_safety' => true,

    /*
    |--------------------------------------------------------------------------
    | Simulation Mode
    |--------------------------------------------------------------------------
    |
    | Configuration for the AI agent simulation engine (--simulate).
    |
    */
    'simulation' => [
        'output_filename' => 'simulation-report.md',
        'scenarios' => [
            'crud' => true,
            'notification' => true,
            'api_endpoint' => true,
            'test' => true,
            'refactor' => true,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Stubs
    |--------------------------------------------------------------------------
    |
    | Configuration for AI-enhanced stub generation.
    |
    */
    'stubs' => [
        'publish_path' => 'stubs',
    ],

    /*
    |--------------------------------------------------------------------------
    | Plugins
    |--------------------------------------------------------------------------
    |
    | Register plugin classes that contribute analyzers, fixers, rules,
    | detectors, and scenarios to all pipelines. Each entry should be a
    | fully qualified class name implementing the Plugin contract.
    |
    */
    'plugins' => [
        // \JayGaha\AiPrepKit\Plugins\Builtin\FilamentPlugin::class,
        // \JayGaha\AiPrepKit\Plugins\Builtin\InertiaPlugin::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Eloquent Macros
    |--------------------------------------------------------------------------
    |
    | When enabled, AI-friendly macros are registered on Eloquent Builder:
    | whereActive(), whereInactive(), whereBelongsToAuth(), paginateForApi().
    |
    */
    'macros' => [
        'enabled' => false,
    ],

    /*
    |--------------------------------------------------------------------------
    | AI Tool Hooks
    |--------------------------------------------------------------------------
    |
    | Optional AI tool integrations that enhance simulation reports.
    | Each entry should be a fully qualified class name implementing AiToolHook.
    | Hooks gracefully no-op when their underlying package is not installed.
    |
    */
    'hooks' => [
        // \JayGaha\AiPrepKit\Hooks\PrismHook::class,
        // \JayGaha\AiPrepKit\Hooks\NeuronAiHook::class,
    ],

];
