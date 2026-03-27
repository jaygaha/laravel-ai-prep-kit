<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Fixers\PatternEnforcerFixer;
use JayGaha\AiPrepKit\Guidelines\ProjectScanner;
use JayGaha\AiPrepKit\Rules\PatternEnforcer;
use JayGaha\AiPrepKit\Rules\UseGatesForAuthRule;
use JayGaha\AiPrepKit\Rules\UseMailablesForMailRule;

test('PatternEnforcerFixer runs through pipeline and generates scaffolds', function () {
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

    $fixer = new PatternEnforcerFixer(new ProjectScanner, $enforcer);
    $result = $fixer->fix($tmpDir, false);

    expect($result->success)->toBeTrue()
        ->and($result->key)->toBe('pattern_enforcement')
        ->and($result->filesChanged)->toBeGreaterThanOrEqual(1)
        ->and(file_exists($tmpDir.'/app/Mail/DirectMailUsageMailable.php'))->toBeTrue();

    exec("rm -rf {$tmpDir}");
});

test('PatternEnforcerFixer dry-run creates no files', function () {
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

    $fixer = new PatternEnforcerFixer(new ProjectScanner, $enforcer);
    $result = $fixer->fix($tmpDir, true);

    expect($result->success)->toBeTrue()
        ->and($result->filesChanged)->toBe(0);

    exec("rm -rf {$tmpDir}");
});

test('PatternEnforcerFixer generates Policy scaffolds', function () {
    $tmpDir = sys_get_temp_dir().'/ai-prep-kit-test-'.uniqid();
    mkdir($tmpDir, 0755, true);
    mkdir($tmpDir.'/app/Models', 0755, true);

    file_put_contents($tmpDir.'/app/Models/Product.php', <<<'PHP'
    <?php
    declare(strict_types=1);
    namespace App\Models;
    use Illuminate\Database\Eloquent\Model;
    class Product extends Model {}
    PHP);

    config()->set('ai-prep-kit.paths', ['app']);
    config()->set('ai-prep-kit.exclude', []);

    $enforcer = new PatternEnforcer;
    $enforcer->addRule(new UseGatesForAuthRule);

    $fixer = new PatternEnforcerFixer(new ProjectScanner, $enforcer);
    $result = $fixer->fix($tmpDir, false);

    expect($result->success)->toBeTrue()
        ->and(file_exists($tmpDir.'/app/Policies/ProductPolicy.php'))->toBeTrue();

    exec("rm -rf {$tmpDir}");
});

test('PatternEnforcerFixer reports no changes when clean', function () {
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

    $fixer = new PatternEnforcerFixer(new ProjectScanner, $enforcer);
    $result = $fixer->fix($tmpDir, false);

    expect($result->success)->toBeTrue()
        ->and($result->filesChanged)->toBe(0);

    exec("rm -rf {$tmpDir}");
});
