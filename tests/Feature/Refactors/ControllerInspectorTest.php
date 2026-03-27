<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Refactors\ControllerInspector;

test('ControllerInspector detects raw Request parameter', function () {
    $inspector = new ControllerInspector;
    $fixturePath = __DIR__.'/../../Fixtures/Refactors/RawRequestController.php';

    $inspection = $inspector->inspectFile($fixturePath);

    expect($inspection)->not->toBeNull()
        ->and($inspection->className)->toBe('UserController');

    $storeMethod = collect($inspection->methods)->firstWhere('methodName', 'store');
    expect($storeMethod)->not->toBeNull()
        ->and($storeMethod->usesRawRequest)->toBeTrue()
        ->and($storeMethod->hasFormRequest)->toBeFalse();
});

test('ControllerInspector detects FormRequest parameter', function () {
    $inspector = new ControllerInspector;
    $fixturePath = __DIR__.'/../../Fixtures/Refactors/SimpleController.php';

    $inspection = $inspector->inspectFile($fixturePath);

    $storeMethod = collect($inspection->methods)->firstWhere('methodName', 'store');
    expect($storeMethod)->not->toBeNull()
        ->and($storeMethod->usesRawRequest)->toBeFalse()
        ->and($storeMethod->hasFormRequest)->toBeTrue();
});

test('ControllerInspector extracts inline validation rules', function () {
    $inspector = new ControllerInspector;
    $fixturePath = __DIR__.'/../../Fixtures/Refactors/RawRequestController.php';

    $inspection = $inspector->inspectFile($fixturePath);

    $storeMethod = collect($inspection->methods)->firstWhere('methodName', 'store');
    expect($storeMethod->inferredRules)->toHaveCount(3)
        ->and($storeMethod->validationCallCount)->toBe(1);

    $nameRule = collect($storeMethod->inferredRules)->firstWhere('field', 'name');
    expect($nameRule->rules)->toBe('required|string|max:255');
    expect($nameRule->source)->toBe('validate_call');
});

test('ControllerInspector calculates complexity correctly', function () {
    $inspector = new ControllerInspector;
    $fixturePath = __DIR__.'/../../Fixtures/Refactors/BloatedController.php';

    $inspection = $inspector->inspectFile($fixturePath);

    $storeMethod = collect($inspection->methods)->firstWhere('methodName', 'store');
    // Base 1 + if(product null) + if(stock) + if(quantity > 10)
    expect($storeMethod->complexityScore)->toBeGreaterThanOrEqual(4);
});

test('ControllerInspector counts Eloquent/DB calls', function () {
    $inspector = new ControllerInspector;
    $fixturePath = __DIR__.'/../../Fixtures/Refactors/BloatedController.php';

    $inspection = $inspector->inspectFile($fixturePath);

    $storeMethod = collect($inspection->methods)->firstWhere('methodName', 'store');
    expect($storeMethod->eloquentCallCount)->toBeGreaterThanOrEqual(3);
});

test('ControllerInspector measures line count', function () {
    $inspector = new ControllerInspector;
    $fixturePath = __DIR__.'/../../Fixtures/Refactors/BloatedController.php';

    $inspection = $inspector->inspectFile($fixturePath);

    $storeMethod = collect($inspection->methods)->firstWhere('methodName', 'store');
    expect($storeMethod->lineCount)->toBeGreaterThan(20);
});

test('ControllerInspector detects invokable controller', function () {
    $inspector = new ControllerInspector;
    $fixturePath = __DIR__.'/../../Fixtures/Refactors/InvokableController.php';

    $inspection = $inspector->inspectFile($fixturePath);

    expect($inspection->methods)->toHaveCount(1)
        ->and($inspection->methods[0]->isInvokable)->toBeTrue()
        ->and($inspection->methods[0]->usesRawRequest)->toBeTrue()
        ->and($inspection->methods[0]->inferredRules)->toHaveCount(2);
});

test('ControllerInspector skips __construct', function () {
    $inspector = new ControllerInspector;
    $fixturePath = __DIR__.'/../../Fixtures/Refactors/AlreadyCleanController.php';

    $inspection = $inspector->inspectFile($fixturePath);

    $methodNames = array_map(fn ($m) => $m->methodName, $inspection->methods);
    expect($methodNames)->not->toContain('__construct')
        ->and($methodNames)->toContain('store');
});

test('ControllerInspector returns null for invalid file', function () {
    $inspector = new ControllerInspector;

    $tmpFile = tempnam(sys_get_temp_dir(), 'php_test_');
    file_put_contents($tmpFile, '<?php this is not valid { code');

    $inspection = $inspector->inspectFile($tmpFile);

    expect($inspection)->toBeNull();

    @unlink($tmpFile);
});

test('ControllerInspector scans directory of controllers', function () {
    $inspector = new ControllerInspector;
    $basePath = __DIR__.'/../../Fixtures';

    $inspections = $inspector->inspect($basePath, ['Refactors']);

    expect($inspections)->toBeArray()
        ->and(count($inspections))->toBeGreaterThanOrEqual(4);
});

test('ControllerInspection methodsNeedingFormRequest filters correctly', function () {
    $inspector = new ControllerInspector;
    $fixturePath = __DIR__.'/../../Fixtures/Refactors/RawRequestController.php';

    $inspection = $inspector->inspectFile($fixturePath);

    $needingFormRequest = $inspection->methodsNeedingFormRequest();
    expect($needingFormRequest)->toHaveCount(2);
});

test('ControllerInspection bloatedMethods filters correctly', function () {
    $inspector = new ControllerInspector;
    $fixturePath = __DIR__.'/../../Fixtures/Refactors/BloatedController.php';

    $inspection = $inspector->inspectFile($fixturePath);

    $bloated = $inspection->bloatedMethods(20, 5);
    expect($bloated)->not->toBeEmpty();
});
