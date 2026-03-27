<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Guidelines\ProjectScanner;

test('ProjectScanner analyzes file and extracts class metadata', function () {
    $scanner = new ProjectScanner;
    $fixturePath = __DIR__.'/../../Fixtures/Guidelines/ModelFixture.php';

    $info = $scanner->analyzeFile($fixturePath);

    expect($info)->not->toBeNull()
        ->and($info->className)->toBe('Post')
        ->and($info->namespace)->toBe('App\Models')
        ->and($info->parentClass)->toBe('Model')
        ->and($info->traits)->toContain('HasFactory')
        ->and($info->traits)->toContain('SoftDeletes');
});

test('ProjectScanner detects interfaces', function () {
    $scanner = new ProjectScanner;
    $fixturePath = __DIR__.'/../../Fixtures/Guidelines/QueueJobFixture.php';

    $info = $scanner->analyzeFile($fixturePath);

    expect($info)->not->toBeNull()
        ->and($info->className)->toBe('QueueJobFixture')
        ->and($info->interfaces)->toContain('ShouldQueue');
});

test('ProjectScanner detects parent class', function () {
    $scanner = new ProjectScanner;
    $fixturePath = __DIR__.'/../../Fixtures/Guidelines/ControllerFixture.php';

    $info = $scanner->analyzeFile($fixturePath);

    expect($info)->not->toBeNull()
        ->and($info->parentClass)->toBe('Controller');
});

test('ProjectScanner detects FormRequest parent', function () {
    $scanner = new ProjectScanner;
    $fixturePath = __DIR__.'/../../Fixtures/Guidelines/FormRequestFixture.php';

    $info = $scanner->analyzeFile($fixturePath);

    expect($info)->not->toBeNull()
        ->and($info->parentClass)->toBe('FormRequest');
});

test('ProjectScanner scans multiple files in a path', function () {
    $scanner = new ProjectScanner;
    $basePath = __DIR__.'/../../Fixtures';

    $results = $scanner->scan($basePath, ['Guidelines']);

    expect($results)->toBeArray()
        ->and(count($results))->toBeGreaterThanOrEqual(5);
});

test('ProjectScanner parses composer.json', function () {
    $scanner = new ProjectScanner;
    $basePath = __DIR__.'/../../Fixtures/Guidelines';

    $packages = $scanner->parseComposerJson($basePath);

    expect($packages)->toBeArray()
        ->and($packages)->toHaveKey('php')
        ->and($packages)->toHaveKey('laravel/framework')
        ->and($packages)->toHaveKey('laravel/horizon')
        ->and($packages)->toHaveKey('pestphp/pest');
});

test('ProjectScanner returns empty array for missing composer.json', function () {
    $scanner = new ProjectScanner;

    $packages = $scanner->parseComposerJson('/nonexistent/path');

    expect($packages)->toBe([]);
});

test('ProjectScanner detects test framework as Pest', function () {
    $scanner = new ProjectScanner;

    $framework = $scanner->detectTestFramework(['pestphp/pest' => '^3.0']);

    expect($framework)->toBe('Pest');
});

test('ProjectScanner detects test framework as PHPUnit', function () {
    $scanner = new ProjectScanner;

    $framework = $scanner->detectTestFramework(['phpunit/phpunit' => '^11.0']);

    expect($framework)->toBe('PHPUnit');
});

test('ProjectScanner returns null for no test framework', function () {
    $scanner = new ProjectScanner;

    $framework = $scanner->detectTestFramework([]);

    expect($framework)->toBeNull();
});

test('ProjectScanner returns null for invalid PHP content', function () {
    $scanner = new ProjectScanner;

    $tmpFile = tempnam(sys_get_temp_dir(), 'php_test_');
    file_put_contents($tmpFile, '<?php this is not valid { php code @@@ class');

    $info = $scanner->analyzeFile($tmpFile);

    expect($info)->toBeNull();

    @unlink($tmpFile);
});
