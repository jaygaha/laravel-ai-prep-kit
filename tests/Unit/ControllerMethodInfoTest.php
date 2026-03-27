<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Data\ControllerMethodInfo;
use JayGaha\AiPrepKit\Data\ValidationRuleInfo;

test('isBloated returns true when line count exceeds threshold', function () {
    $info = new ControllerMethodInfo(
        methodName: 'store',
        lineNumber: 10,
        lineCount: 25,
        usesRawRequest: false,
        hasFormRequest: false,
        complexityScore: 1,
        eloquentCallCount: 0,
        validationCallCount: 0,
    );

    expect($info->isBloated(20, 5))->toBeTrue();
});

test('isBloated returns true when complexity exceeds threshold', function () {
    $info = new ControllerMethodInfo(
        methodName: 'store',
        lineNumber: 10,
        lineCount: 10,
        usesRawRequest: false,
        hasFormRequest: false,
        complexityScore: 8,
        eloquentCallCount: 0,
        validationCallCount: 0,
    );

    expect($info->isBloated(20, 5))->toBeTrue();
});

test('isBloated returns false when below thresholds', function () {
    $info = new ControllerMethodInfo(
        methodName: 'index',
        lineNumber: 10,
        lineCount: 5,
        usesRawRequest: false,
        hasFormRequest: false,
        complexityScore: 1,
        eloquentCallCount: 0,
        validationCallCount: 0,
    );

    expect($info->isBloated(20, 5))->toBeFalse();
});

test('needsFormRequest returns true when raw request with validation', function () {
    $info = new ControllerMethodInfo(
        methodName: 'store',
        lineNumber: 10,
        lineCount: 15,
        usesRawRequest: true,
        hasFormRequest: false,
        complexityScore: 1,
        eloquentCallCount: 0,
        validationCallCount: 1,
        inferredRules: [
            new ValidationRuleInfo(field: 'name', rules: 'required|string', source: 'validate_call'),
        ],
    );

    expect($info->needsFormRequest())->toBeTrue();
});

test('needsFormRequest returns false when already has FormRequest', function () {
    $info = new ControllerMethodInfo(
        methodName: 'store',
        lineNumber: 10,
        lineCount: 15,
        usesRawRequest: false,
        hasFormRequest: true,
        complexityScore: 1,
        eloquentCallCount: 0,
        validationCallCount: 0,
    );

    expect($info->needsFormRequest())->toBeFalse();
});

test('needsFormRequest returns false when raw request without validation', function () {
    $info = new ControllerMethodInfo(
        methodName: 'index',
        lineNumber: 10,
        lineCount: 5,
        usesRawRequest: true,
        hasFormRequest: false,
        complexityScore: 1,
        eloquentCallCount: 0,
        validationCallCount: 0,
    );

    expect($info->needsFormRequest())->toBeFalse();
});
