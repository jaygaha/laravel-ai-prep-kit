<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Analyzers\CodeScanner;
use JayGaha\AiPrepKit\Analyzers\TypingAnalyzer;

test('scores a fully typed codebase at 100', function () {
    $scanner = new CodeScanner;
    $analyzer = new TypingAnalyzer($scanner);

    $files = [
        $scanner->analyzeFile(__DIR__.'/../Fixtures/FullyTypedClass.php'),
    ];

    $result = $analyzer->calculateScore(array_filter($files));

    expect($result->key)->toBe('typing')
        ->and($result->score)->toBe(100.0)
        ->and($result->details['total_methods'])->toBe(3);
});

test('scores an untyped codebase at 0', function () {
    $scanner = new CodeScanner;
    $analyzer = new TypingAnalyzer($scanner);

    $files = [
        $scanner->analyzeFile(__DIR__.'/../Fixtures/UntypedClass.php'),
    ];

    $result = $analyzer->calculateScore(array_filter($files));

    expect($result->score)->toBe(0.0)
        ->and($result->suggestions)->not->toBeEmpty();
});

test('scores a mixed codebase between 0 and 100', function () {
    $scanner = new CodeScanner;
    $analyzer = new TypingAnalyzer($scanner);

    $files = array_filter([
        $scanner->analyzeFile(__DIR__.'/../Fixtures/FullyTypedClass.php'),
        $scanner->analyzeFile(__DIR__.'/../Fixtures/PartiallyTypedClass.php'),
        $scanner->analyzeFile(__DIR__.'/../Fixtures/UntypedClass.php'),
    ]);

    $result = $analyzer->calculateScore($files);

    expect($result->score)->toBeGreaterThan(0.0)
        ->and($result->score)->toBeLessThan(100.0);
});

test('handles empty file list with score 100', function () {
    $scanner = new CodeScanner;
    $analyzer = new TypingAnalyzer($scanner);

    $result = $analyzer->calculateScore([]);

    expect($result->score)->toBe(100.0);
});

test('generates suggestions for untyped methods', function () {
    $scanner = new CodeScanner;
    $analyzer = new TypingAnalyzer($scanner);

    $files = [
        $scanner->analyzeFile(__DIR__.'/../Fixtures/UntypedClass.php'),
    ];

    $result = $analyzer->calculateScore(array_filter($files));

    expect($result->suggestions)->not->toBeEmpty()
        ->and($result->suggestions[0])->toContain('return type');
});
