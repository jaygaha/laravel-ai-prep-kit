<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Data\AnalyzerResult;
use JayGaha\AiPrepKit\Scoring\ReadinessScoreCalculator;

test('calculates weighted average correctly', function () {
    $calculator = new ReadinessScoreCalculator;

    $results = [
        new AnalyzerResult(key: 'typing', label: 'Typing', score: 80.0),
        new AnalyzerResult(key: 'pint', label: 'Pint', score: 100.0),
    ];

    $weights = ['typing' => 3, 'pint' => 1];
    $score = $calculator->calculate($results, $weights);

    // (80*3 + 100*1) / (3+1) = 340/4 = 85
    expect($score)->toBe(85.0);
});

test('uses equal weights when no weights provided', function () {
    $calculator = new ReadinessScoreCalculator;

    $results = [
        new AnalyzerResult(key: 'a', label: 'A', score: 60.0),
        new AnalyzerResult(key: 'b', label: 'B', score: 80.0),
    ];

    $score = $calculator->calculate($results, ['a' => 1, 'b' => 1]);

    expect($score)->toBe(70.0);
});

test('returns 0 for empty results', function () {
    $calculator = new ReadinessScoreCalculator;

    expect($calculator->calculate([]))->toBe(0.0);
});

test('classifies scores correctly', function () {
    $calculator = new ReadinessScoreCalculator;

    // Using default config thresholds (pass=80, warn=50)
    expect($calculator->classify(90.0))->toBe('pass')
        ->and($calculator->classify(80.0))->toBe('pass')
        ->and($calculator->classify(65.0))->toBe('warn')
        ->and($calculator->classify(50.0))->toBe('warn')
        ->and($calculator->classify(30.0))->toBe('fail')
        ->and($calculator->classify(0.0))->toBe('fail');
});
