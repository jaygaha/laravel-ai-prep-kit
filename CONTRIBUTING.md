# Contributing to Laravel AI Prep Kit

Thank you for considering contributing to Laravel AI Prep Kit! This guide will help you get started.

## Development Setup

### Requirements

- PHP 8.3+
- Composer 2.x

### Installation

```bash
git clone https://github.com/jaygaha/laravel-ai-prep-kit.git
cd laravel-ai-prep-kit
composer install
```

### Running Tests

```bash
# All tests
vendor/bin/pest

# Single test file
vendor/bin/pest tests/Feature/Plugins/PluginManagerTest.php

# Single test by name
vendor/bin/pest --filter="PluginManager loads plugins from config"
```

### Code Style

This project uses [Laravel Pint](https://laravel.com/docs/pint) with the Laravel preset:

```bash
# Check for violations
vendor/bin/pint --test

# Auto-fix
vendor/bin/pint
```

### Static Analysis

[Larastan](https://github.com/larastan/larastan) at level 8:

```bash
vendor/bin/phpstan analyse --configuration=phpstan.neon.dist --memory-limit=512M
```

## Quality Gates

All contributions must pass these checks before merging:

1. **All Pest tests green** — no skipped or failing tests
2. **Pint clean** — zero code style violations
3. **Larastan level 8** — zero static analysis errors
4. **New code has tests** — aim for comprehensive coverage of new functionality

## Coding Standards

- All files must include `declare(strict_types=1)`
- Follow existing patterns — look at similar files before creating new ones
- Use PHP 8.3+ features (readonly properties, enums, match expressions, named arguments)
- Prefer value objects (`src/Data/`) over associative arrays
- Keep classes focused — one responsibility per class

### Contracts

New extensibility points should follow the existing contract pattern:

```php
interface MyContract
{
    public function key(): string;
    public function label(): string;
    // ... domain-specific methods
}
```

### Testing

- Feature tests go in `tests/Feature/` (use Orchestra Testbench via `TestCase`)
- Unit tests go in `tests/Unit/` (plain Pest, no Laravel app)
- Use fixture files in `tests/Fixtures/` for test data
- Test naming: describe the behavior, not the method name

```php
// Good
test('PluginManager skips classes that do not implement Plugin', function () { ... });

// Avoid
test('testLoadFromConfigWithInvalidClass', function () { ... });
```

## Pull Request Process

1. **Fork** the repository and create a feature branch from `main`
2. **Write tests** for your changes before or alongside the implementation
3. **Run all checks** locally:
   ```bash
   vendor/bin/pest
   vendor/bin/pint --test
   vendor/bin/phpstan analyse --configuration=phpstan.neon.dist --memory-limit=512M
   ```
4. **Submit a PR** with a clear description of what and why
5. PRs require all CI checks to pass before review

### PR Title Format

Use conventional commit style:

- `feat: Add new analyzer for X`
- `fix: Handle edge case in PatternEnforcer`
- `docs: Update configuration reference`
- `refactor: Simplify PluginManager loading`
- `test: Add tests for InertiaPlugin detector`

## Architecture Overview

### Entry Point

Single Artisan command `ai:prep` dispatches to pipelines via flags (`--audit`, `--fix`, `--generate-guidelines`, `--publish-stubs`, `--simulate`).

### Key Directories

```
src/
├── Analyzers/          # Audit analyzers (implement Analyzer contract)
├── Commands/           # Artisan command
├── Contracts/          # Interfaces (Analyzer, Fixer, Rule, Detector, PromptScenario, Plugin, AiToolHook)
├── Data/               # Value objects / DTOs
├── Fixers/             # Auto-fix implementations (implement Fixer contract)
├── Guidelines/         # AGENTS.md generator, detectors, scanner
├── Hooks/              # AI tool hook integrations
├── Macros/             # Eloquent Builder macros
├── Plugins/            # Plugin system (AbstractPlugin, PluginManager, built-in plugins)
├── Refactors/          # Controller inspection and code generation
├── Reports/            # HTML/JSON report renderers
├── Rules/              # Pattern enforcement rules (implement Rule contract)
├── Scoring/            # Readiness score calculation
├── Simulation/         # Simulation engine, scenarios, renderer
├── Stubs/              # Stub generator
└── Support/            # Git safety, utilities
```

### Adding a New Plugin

1. Create a class extending `AbstractPlugin` in `src/Plugins/Builtin/`
2. Override the methods for the component types you contribute (`detectors()`, `scenarios()`, etc.)
3. Create your detector/scenario/analyzer classes following existing patterns
4. Add tests in `tests/Feature/Plugins/`
5. Document in README.md

## Reporting Issues

Use [GitHub Issues](https://github.com/jaygaha/laravel-ai-prep-kit/issues) with:

- A clear, descriptive title
- Steps to reproduce (if a bug)
- Expected vs actual behavior
- PHP version, Laravel version, package version

## License

By contributing, you agree that your contributions will be licensed under the MIT License.
