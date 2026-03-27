<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Data\ControllerInspection;
use JayGaha\AiPrepKit\Data\ControllerMethodInfo;
use JayGaha\AiPrepKit\Refactors\ControllerRefactorer;

test('ControllerRefactorer generates Action for single bloated method', function () {
    $tmpDir = sys_get_temp_dir().'/ai-prep-kit-test-'.uniqid();
    mkdir($tmpDir, 0755, true);

    $inspection = new ControllerInspection(
        filePath: '/app/Http/Controllers/OrderController.php',
        className: 'OrderController',
        namespace: 'App\\Http\\Controllers',
        methods: [
            new ControllerMethodInfo(
                methodName: 'store',
                lineNumber: 10,
                lineCount: 30,
                usesRawRequest: true,
                hasFormRequest: false,
                complexityScore: 8,
                eloquentCallCount: 5,
                validationCallCount: 1,
            ),
        ],
    );

    $refactorer = new ControllerRefactorer;
    $result = $refactorer->generate($tmpDir, [$inspection], false, 20, 5);

    expect($result['files_created'])->toBe(1)
        ->and($result['suggestions'])->toHaveCount(1)
        ->and($result['suggestions'][0]->type)->toBe('action')
        ->and($result['suggestions'][0]->suggestedClassName)->toContain('StoreOrderAction');

    $actionPath = $tmpDir.'/app/Actions/StoreOrderAction.php';
    expect(file_exists($actionPath))->toBeTrue();

    $content = file_get_contents($actionPath);
    expect($content)->toContain('namespace App\\Actions')
        ->and($content)->toContain('class StoreOrderAction')
        ->and($content)->toContain('OrderController::store()');

    exec("rm -rf {$tmpDir}");
});

test('ControllerRefactorer generates Service for multiple bloated methods', function () {
    $tmpDir = sys_get_temp_dir().'/ai-prep-kit-test-'.uniqid();
    mkdir($tmpDir, 0755, true);

    $inspection = new ControllerInspection(
        filePath: '/app/Http/Controllers/OrderController.php',
        className: 'OrderController',
        namespace: 'App\\Http\\Controllers',
        methods: [
            new ControllerMethodInfo(
                methodName: 'store',
                lineNumber: 10,
                lineCount: 30,
                usesRawRequest: true,
                hasFormRequest: false,
                complexityScore: 8,
                eloquentCallCount: 5,
                validationCallCount: 1,
            ),
            new ControllerMethodInfo(
                methodName: 'cancel',
                lineNumber: 50,
                lineCount: 25,
                usesRawRequest: true,
                hasFormRequest: false,
                complexityScore: 6,
                eloquentCallCount: 4,
                validationCallCount: 1,
            ),
        ],
    );

    $refactorer = new ControllerRefactorer;
    $result = $refactorer->generate($tmpDir, [$inspection], false, 20, 5);

    expect($result['files_created'])->toBe(1)
        ->and($result['suggestions'])->toHaveCount(2);

    foreach ($result['suggestions'] as $suggestion) {
        expect($suggestion->type)->toBe('service')
            ->and($suggestion->suggestedClassName)->toContain('OrderService');
    }

    $servicePath = $tmpDir.'/app/Services/OrderService.php';
    expect(file_exists($servicePath))->toBeTrue();

    $content = file_get_contents($servicePath);
    expect($content)->toContain('namespace App\\Services')
        ->and($content)->toContain('class OrderService');

    exec("rm -rf {$tmpDir}");
});

test('ControllerRefactorer respects thresholds', function () {
    $inspection = new ControllerInspection(
        filePath: '/app/Http/Controllers/SmallController.php',
        className: 'SmallController',
        namespace: 'App\\Http\\Controllers',
        methods: [
            new ControllerMethodInfo(
                methodName: 'index',
                lineNumber: 10,
                lineCount: 5,
                usesRawRequest: false,
                hasFormRequest: false,
                complexityScore: 1,
                eloquentCallCount: 0,
                validationCallCount: 0,
            ),
        ],
    );

    $refactorer = new ControllerRefactorer;
    $result = $refactorer->generate(sys_get_temp_dir(), [$inspection], false, 20, 5);

    expect($result['files_created'])->toBe(0)
        ->and($result['suggestions'])->toBeEmpty();
});

test('ControllerRefactorer dry-run does not create files', function () {
    $tmpDir = sys_get_temp_dir().'/ai-prep-kit-test-'.uniqid();
    mkdir($tmpDir, 0755, true);

    $inspection = new ControllerInspection(
        filePath: '/app/Http/Controllers/OrderController.php',
        className: 'OrderController',
        namespace: 'App\\Http\\Controllers',
        methods: [
            new ControllerMethodInfo(
                methodName: 'store',
                lineNumber: 10,
                lineCount: 30,
                usesRawRequest: true,
                hasFormRequest: false,
                complexityScore: 8,
                eloquentCallCount: 5,
                validationCallCount: 1,
            ),
        ],
    );

    $refactorer = new ControllerRefactorer;
    $result = $refactorer->generate($tmpDir, [$inspection], true, 20, 5);

    expect($result['files_created'])->toBe(0)
        ->and($result['changes'][0])->toContain('Would create:');

    expect(is_dir($tmpDir.'/app/Actions'))->toBeFalse();

    exec("rm -rf {$tmpDir}");
});

test('ControllerRefactorer generates Action for invokable controller', function () {
    $tmpDir = sys_get_temp_dir().'/ai-prep-kit-test-'.uniqid();
    mkdir($tmpDir, 0755, true);

    $inspection = new ControllerInspection(
        filePath: '/app/Http/Controllers/ImportController.php',
        className: 'ImportController',
        namespace: 'App\\Http\\Controllers',
        methods: [
            new ControllerMethodInfo(
                methodName: '__invoke',
                lineNumber: 10,
                lineCount: 25,
                usesRawRequest: true,
                hasFormRequest: false,
                complexityScore: 6,
                eloquentCallCount: 2,
                validationCallCount: 1,
                isInvokable: true,
            ),
        ],
    );

    $refactorer = new ControllerRefactorer;
    $result = $refactorer->generate($tmpDir, [$inspection], false, 20, 5);

    expect($result['files_created'])->toBe(1);

    $actionPath = $tmpDir.'/app/Actions/ImportAction.php';
    expect(file_exists($actionPath))->toBeTrue();

    exec("rm -rf {$tmpDir}");
});
