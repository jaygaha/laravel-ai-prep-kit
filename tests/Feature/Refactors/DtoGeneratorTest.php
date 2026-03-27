<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Data\ControllerMethodInfo;
use JayGaha\AiPrepKit\Refactors\DtoGenerator;

test('DtoGenerator skips when spatie/laravel-data is not installed', function () {
    $generator = new DtoGenerator;

    // In the test environment, spatie/laravel-data is not installed
    $result = $generator->generate(sys_get_temp_dir(), [], false);

    expect($result['files_created'])->toBe(0)
        ->and($result['changes'][0])->toContain('spatie/laravel-data is not installed');
});

test('DtoGenerator maps validation rules to PHP types', function () {
    $generator = new DtoGenerator;

    expect($generator->mapRuleToType('required|string|max:255'))->toBe('string')
        ->and($generator->mapRuleToType('required|integer'))->toBe('int')
        ->and($generator->mapRuleToType('required|boolean'))->toBe('bool')
        ->and($generator->mapRuleToType('required|array'))->toBe('array')
        ->and($generator->mapRuleToType('nullable|string'))->toBe('?string')
        ->and($generator->mapRuleToType('nullable|integer'))->toBe('?int')
        ->and($generator->mapRuleToType('required|email'))->toBe('string')
        ->and($generator->mapRuleToType('required|float'))->toBe('float');
});

test('DtoGenerator generates correct class name', function () {
    $generator = new DtoGenerator;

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

    expect($generator->generateClassName('UserController', $method))->toBe('UserData')
        ->and($generator->generateClassName('OrderController', $method))->toBe('OrderData');
});
