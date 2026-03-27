# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Released]

## [1.0.0] - 2026-03-27

### Added

#### Audit & Scoring Engine
- `ai:prep --audit` command scans codebases and produces a 0-100 AI-readiness score
- 5 analyzers: TypingAnalyzer, PintAnalyzer, LarastanAnalyzer, TestCoverageAnalyzer, PatternEnforcerAnalyzer
- Configurable scoring weights and pass/warn/fail thresholds
- HTML and JSON report renderers
- `ReadinessScoreCalculator` with weighted aggregation

#### Auto-Fix Pipeline
- `ai:prep --fix` command with 6 fixers: Pint, Larastan, Rector, TestGenerator, ControllerRefactor, PatternEnforcer
- `--dry-run` mode to preview changes without writing files
- `GitGuard` safety checks — blocks fixes on dirty working trees unless `--force` is used
- `FixPipeline` with sequential execution, config toggles, and progress callbacks

#### AGENTS.md Generator
- `ai:prep --generate-guidelines` creates structured AI agent guidelines
- 5 pattern detectors: Queue, Mail, Auth, Architecture, Testing
- `ProjectScanner` for class-level AST metadata, composer.json parsing, directory detection
- `MarkdownRenderer` with sections for overview, architecture, patterns, testing, do's/don'ts

#### Controller Refactoring & Code Generation
- `ControllerInspector` — AST-based analysis for complexity, Eloquent usage, validation patterns
- `FormRequestGenerator` — scaffolds FormRequest classes from inline validation rules
- `DtoGenerator` — generates Spatie Laravel Data DTOs (requires `spatie/laravel-data`)
- `ControllerRefactorer` — extracts bloated methods into Action or Service classes
- Configurable line count and complexity thresholds

#### Pattern Enforcement & Stubs
- 3 enforcement rules: UseHorizonForQueues, UseMailablesForMail, UseGatesForAuth
- `PatternEnforcer` engine with evaluate and auto-fix capabilities
- 9 AI-enhanced stub templates (Model, Controller, Job, Notification, Mailable, Policy, Event, Listener, Middleware)
- `ai:prep --publish-stubs` command and `vendor:publish --tag=ai-prep-kit-stubs`

#### Simulation Mode
- `ai:prep --simulate` predicts AI agent behavior before execution
- 5 scenarios: CRUD, Notification, ApiEndpoint, Test, Refactor
- `--prompt=` option for custom prompts or auto-discovery from codebase
- `SimulationEngine` with scan-once orchestration and config toggles
- Markdown simulation report with actions, obstacles, and recommendations
- 0-100 readiness estimate based on predicted obstacles

#### Plugin System & Integrations
- `Plugin` contract and `AbstractPlugin` base class for extensibility
- `PluginManager` loads plugins from config, aggregates components into all pipelines
- Built-in `FilamentPlugin` with pattern detector and resource scenario
- Built-in `InertiaPlugin` with pattern detector and page scenario
- Eloquent Builder macros: `whereActive()`, `whereInactive()`, `whereBelongsToAuth()`, `paginateForApi()`
- `AiToolHook` contract with `HookManager`, `PrismHook`, and `NeuronAiHook`
- Reusable GitHub Actions workflow (`.github/workflows/ai-prep-check.yml`)

#### Infrastructure
- PHP 8.3+ / Laravel 11+ / 12+ support
- `AiPrepKitServiceProvider` with auto-discovery, config publishing, stub publishing
- Full configuration via `config/ai-prep-kit.php`
- 253 Pest tests with 715 assertions
- Pint (Laravel preset) and Larastan (level 8) compliance
- CI via GitHub Actions

[Unreleased]: https://github.com/jaygaha/laravel-ai-prep-kit/compare/v1.0.0...HEAD
[1.0.0]: https://github.com/jaygaha/laravel-ai-prep-kit/releases/tag/v1.0.0
