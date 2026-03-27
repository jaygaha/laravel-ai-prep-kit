<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Analyzers\PatternEnforcerAnalyzer;
use JayGaha\AiPrepKit\Guidelines\ProjectScanner;
use JayGaha\AiPrepKit\Rules\PatternEnforcer;
use JayGaha\AiPrepKit\Rules\UseGatesForAuthRule;
use JayGaha\AiPrepKit\Rules\UseMailablesForMailRule;

test('PatternEnforcerAnalyzer calculates score with violations', function () {
    $tmpDir = sys_get_temp_dir().'/ai-prep-kit-test-'.uniqid();
    mkdir($tmpDir, 0755, true);
    mkdir($tmpDir.'/app/Http/Controllers', 0755, true);

    copy(
        __DIR__.'/../../Fixtures/Rules/DirectMailUsageController.php',
        $tmpDir.'/app/Http/Controllers/DirectMailUsageController.php',
    );

    config()->set('ai-prep-kit.paths', ['app']);
    config()->set('ai-prep-kit.exclude', []);

    $enforcer = new PatternEnforcer;
    $enforcer->addRule(new UseMailablesForMailRule);

    $analyzer = new PatternEnforcerAnalyzer(new ProjectScanner, $enforcer);
    $result = $analyzer->analyze($tmpDir);

    expect($result->key)->toBe('pattern_enforcement')
        ->and($result->score)->toBeLessThan(100)
        ->and($result->suggestions)->not->toBeEmpty();

    exec("rm -rf {$tmpDir}");
});

test('PatternEnforcerAnalyzer returns perfect score when no violations', function () {
    $tmpDir = sys_get_temp_dir().'/ai-prep-kit-test-'.uniqid();
    mkdir($tmpDir, 0755, true);
    mkdir($tmpDir.'/app/Jobs', 0755, true);

    copy(
        __DIR__.'/../../Fixtures/Rules/ProperQueueJob.php',
        $tmpDir.'/app/Jobs/ProperQueueJob.php',
    );

    config()->set('ai-prep-kit.paths', ['app']);
    config()->set('ai-prep-kit.exclude', []);

    $enforcer = new PatternEnforcer;
    $enforcer->addRule(new UseMailablesForMailRule);

    $analyzer = new PatternEnforcerAnalyzer(new ProjectScanner, $enforcer);
    $result = $analyzer->analyze($tmpDir);

    expect($result->score)->toBe(100.0);

    exec("rm -rf {$tmpDir}");
});

test('PatternEnforcerAnalyzer penalty math: errors=10, warnings=5, infos=2', function () {
    $tmpDir = sys_get_temp_dir().'/ai-prep-kit-test-'.uniqid();
    mkdir($tmpDir, 0755, true);
    mkdir($tmpDir.'/app/Http/Controllers', 0755, true);
    mkdir($tmpDir.'/app/Models', 0755, true);

    // Create a model without policy (info -2) and controller with inline auth (warning -5 each)
    copy(
        __DIR__.'/../../Fixtures/Rules/InlineAuthController.php',
        $tmpDir.'/app/Http/Controllers/InlineAuthController.php',
    );

    file_put_contents($tmpDir.'/app/Models/Widget.php', <<<'PHP'
    <?php
    declare(strict_types=1);
    namespace App\Models;
    use Illuminate\Database\Eloquent\Model;
    class Widget extends Model {}
    PHP);

    config()->set('ai-prep-kit.paths', ['app']);
    config()->set('ai-prep-kit.exclude', []);

    $enforcer = new PatternEnforcer;
    $enforcer->addRule(new UseGatesForAuthRule);

    $analyzer = new PatternEnforcerAnalyzer(new ProjectScanner, $enforcer);
    $result = $analyzer->analyze($tmpDir);

    // 2 inline auth warnings (-10) + 1 missing policy info (-2) = 88
    expect($result->score)->toBe(88.0);

    exec("rm -rf {$tmpDir}");
});

test('PatternEnforcerAnalyzer includes details per rule', function () {
    $tmpDir = sys_get_temp_dir().'/ai-prep-kit-test-'.uniqid();
    mkdir($tmpDir, 0755, true);
    mkdir($tmpDir.'/app/Http/Controllers', 0755, true);

    copy(
        __DIR__.'/../../Fixtures/Rules/DirectMailUsageController.php',
        $tmpDir.'/app/Http/Controllers/DirectMailUsageController.php',
    );

    config()->set('ai-prep-kit.paths', ['app']);
    config()->set('ai-prep-kit.exclude', []);

    $enforcer = new PatternEnforcer;
    $enforcer->addRule(new UseMailablesForMailRule);

    $analyzer = new PatternEnforcerAnalyzer(new ProjectScanner, $enforcer);
    $result = $analyzer->analyze($tmpDir);

    expect($result->details)->toHaveKey('use_mailables_for_mail')
        ->and($result->details['use_mailables_for_mail']['passed'])->toBeFalse()
        ->and($result->details['use_mailables_for_mail']['errors'])->toBeGreaterThan(0);

    exec("rm -rf {$tmpDir}");
});
