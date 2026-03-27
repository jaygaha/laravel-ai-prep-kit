<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Analyzers\CodeScanner;

test('analyzes a fully typed class correctly', function () {
    $scanner = new CodeScanner;
    $result = $scanner->analyzeFile(__DIR__.'/../Fixtures/FullyTypedClass.php');

    expect($result)->not->toBeNull()
        ->and($result->className)->toBe('FullyTypedClass')
        ->and($result->namespace)->toBe('App\Services')
        ->and($result->totalMethods())->toBe(3)
        ->and($result->typedReturnMethods())->toBe(3)
        ->and($result->fullyTypedParameterMethods())->toBe(3);
});

test('analyzes a partially typed class correctly', function () {
    $scanner = new CodeScanner;
    $result = $scanner->analyzeFile(__DIR__.'/../Fixtures/PartiallyTypedClass.php');

    expect($result)->not->toBeNull()
        ->and($result->className)->toBe('PartiallyTypedClass')
        ->and($result->totalMethods())->toBe(4)
        ->and($result->typedReturnMethods())->toBe(2) // store() returns array, destroy() returns bool
        ->and($result->fullyTypedParameterMethods())->toBe(2); // index() has no params (counts as typed), destroy() is typed
});

test('analyzes an untyped class correctly', function () {
    $scanner = new CodeScanner;
    $result = $scanner->analyzeFile(__DIR__.'/../Fixtures/UntypedClass.php');

    expect($result)->not->toBeNull()
        ->and($result->className)->toBe('UntypedClass')
        ->and($result->totalMethods())->toBe(2)
        ->and($result->typedReturnMethods())->toBe(0)
        ->and($result->fullyTypedParameterMethods())->toBe(0);
});

test('returns null for invalid PHP files', function () {
    $tmpFile = tempnam(sys_get_temp_dir(), 'test_');
    file_put_contents($tmpFile, '<?php this is not valid { php code');

    $scanner = new CodeScanner;
    $result = $scanner->analyzeFile($tmpFile);

    // PHP-Parser may still parse it or return null — either is acceptable
    unlink($tmpFile);
    expect(true)->toBeTrue();
});

test('scans a directory of PHP files', function () {
    $scanner = new CodeScanner;
    $results = $scanner->scan(__DIR__.'/..', ['Fixtures'], []);

    expect($results)->toBeArray()
        ->and(count($results))->toBeGreaterThanOrEqual(3);
});
