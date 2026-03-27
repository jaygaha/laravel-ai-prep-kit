<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Data\ControllerInspection;
use JayGaha\AiPrepKit\Data\ControllerMethodInfo;
use JayGaha\AiPrepKit\Refactors\ControllerInspector;
use JayGaha\AiPrepKit\Refactors\FormRequestGenerator;

test('FormRequestGenerator generates correct class name', function () {
    $generator = new FormRequestGenerator;

    $method = new ControllerMethodInfo(
        methodName: 'store',
        lineNumber: 1,
        lineCount: 10,
        usesRawRequest: true,
        hasFormRequest: false,
        complexityScore: 1,
        eloquentCallCount: 0,
        validationCallCount: 1,
    );

    expect($generator->generateClassName('UserController', $method))->toBe('StoreUserRequest');
});

test('FormRequestGenerator generates correct class name for invokable', function () {
    $generator = new FormRequestGenerator;

    $method = new ControllerMethodInfo(
        methodName: '__invoke',
        lineNumber: 1,
        lineCount: 10,
        usesRawRequest: true,
        hasFormRequest: false,
        complexityScore: 1,
        eloquentCallCount: 0,
        validationCallCount: 1,
        isInvokable: true,
    );

    expect($generator->generateClassName('ImportController', $method))->toBe('ImportRequest');
});

test('FormRequestGenerator maps namespace correctly', function () {
    $generator = new FormRequestGenerator;

    expect($generator->mapNamespace('App\\Http\\Controllers'))->toBe('App\\Http\\Requests')
        ->and($generator->mapNamespace('App\\Http\\Controllers\\Api\\V1'))->toBe('App\\Http\\Requests\\Api\\V1')
        ->and($generator->mapNamespace(null))->toBe('App\\Http\\Requests');
});

test('FormRequestGenerator generates FormRequest with inferred rules', function () {
    $tmpDir = sys_get_temp_dir().'/ai-prep-kit-test-'.uniqid();
    mkdir($tmpDir, 0755, true);
    mkdir($tmpDir.'/app/Http/Controllers', 0755, true);

    // Copy fixture
    copy(__DIR__.'/../../Fixtures/Refactors/RawRequestController.php', $tmpDir.'/app/Http/Controllers/UserController.php');

    $inspector = new ControllerInspector;
    $inspections = $inspector->inspect($tmpDir);

    $generator = new FormRequestGenerator;
    $result = $generator->generate($tmpDir, $inspections, false);

    expect($result['files_created'])->toBeGreaterThanOrEqual(1);

    // Check generated file exists and contains rules
    $storeRequestPath = $tmpDir.'/app/Http/Requests/StoreUserRequest.php';
    expect(file_exists($storeRequestPath))->toBeTrue();

    $content = file_get_contents($storeRequestPath);
    expect($content)->toContain('namespace App\\Http\\Requests')
        ->and($content)->toContain('class StoreUserRequest extends FormRequest')
        ->and($content)->toContain("'name'")
        ->and($content)->toContain("'email'");

    // Cleanup
    exec("rm -rf {$tmpDir}");
});

test('FormRequestGenerator dry-run does not create files', function () {
    $tmpDir = sys_get_temp_dir().'/ai-prep-kit-test-'.uniqid();
    mkdir($tmpDir, 0755, true);
    mkdir($tmpDir.'/app/Http/Controllers', 0755, true);

    copy(__DIR__.'/../../Fixtures/Refactors/RawRequestController.php', $tmpDir.'/app/Http/Controllers/UserController.php');

    $inspector = new ControllerInspector;
    $inspections = $inspector->inspect($tmpDir);

    $generator = new FormRequestGenerator;
    $result = $generator->generate($tmpDir, $inspections, true);

    expect($result['files_created'])->toBe(0)
        ->and($result['changes'])->not->toBeEmpty()
        ->and($result['changes'][0])->toContain('Would create:');

    // Verify no files actually created
    expect(is_dir($tmpDir.'/app/Http/Requests'))->toBeFalse();

    exec("rm -rf {$tmpDir}");
});

test('FormRequestGenerator skips existing FormRequest files', function () {
    $tmpDir = sys_get_temp_dir().'/ai-prep-kit-test-'.uniqid();
    mkdir($tmpDir, 0755, true);
    mkdir($tmpDir.'/app/Http/Controllers', 0755, true);
    mkdir($tmpDir.'/app/Http/Requests', 0755, true);

    copy(__DIR__.'/../../Fixtures/Refactors/RawRequestController.php', $tmpDir.'/app/Http/Controllers/UserController.php');

    // Pre-create one FormRequest
    file_put_contents($tmpDir.'/app/Http/Requests/StoreUserRequest.php', '<?php // existing');

    $inspector = new ControllerInspector;
    $inspections = $inspector->inspect($tmpDir);

    $generator = new FormRequestGenerator;
    $result = $generator->generate($tmpDir, $inspections, false);

    // Should only create the update request, not the store one
    $createdChanges = array_filter($result['changes'], fn ($c) => str_starts_with($c, 'Created:'));
    foreach ($createdChanges as $change) {
        expect($change)->not->toContain('StoreUserRequest');
    }

    exec("rm -rf {$tmpDir}");
});

test('FormRequestGenerator generates empty rules with TODO when no rules inferred', function () {
    $generator = new FormRequestGenerator;

    $method = new ControllerMethodInfo(
        methodName: 'store',
        lineNumber: 1,
        lineCount: 10,
        usesRawRequest: true,
        hasFormRequest: false,
        complexityScore: 1,
        eloquentCallCount: 0,
        validationCallCount: 1,
        inferredRules: [],
    );

    $tmpDir = sys_get_temp_dir().'/ai-prep-kit-test-'.uniqid();
    mkdir($tmpDir, 0755, true);
    mkdir($tmpDir.'/app/Http/Requests', 0755, true);

    $inspection = new ControllerInspection(
        filePath: '/app/Http/Controllers/TestController.php',
        className: 'TestController',
        namespace: 'App\\Http\\Controllers',
        methods: [$method],
    );

    $result = $generator->generate($tmpDir, [$inspection], false);

    $filePath = $tmpDir.'/app/Http/Requests/StoreTestRequest.php';
    expect(file_exists($filePath))->toBeTrue();

    $content = file_get_contents($filePath);
    expect($content)->toContain('TODO');

    exec("rm -rf {$tmpDir}");
});
