<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Guidelines\Detectors\TestingPatternDetector;

test('TestingPatternDetector detects Pest framework', function () {
    $detector = new TestingPatternDetector;
    $basePath = dirname(__DIR__, 3); // project root

    $result = $detector->detect($basePath, []);

    $pestPattern = collect($result->patterns)->firstWhere('name', 'Pest Framework');

    expect($pestPattern)->not->toBeNull()
        ->and($result->guidelines)->toContain('Write tests using Pest syntax: test(\'description\', function () { ... }).');
});

test('TestingPatternDetector detects test directory structure', function () {
    $detector = new TestingPatternDetector;
    $basePath = dirname(__DIR__, 3);

    $result = $detector->detect($basePath, []);

    $dirPattern = collect($result->patterns)->firstWhere('name', 'Test Directory Structure');

    expect($dirPattern)->not->toBeNull()
        ->and($dirPattern->examples)->toContain('tests/Feature')
        ->and($dirPattern->examples)->toContain('tests/Unit');
});

test('TestingPatternDetector returns guidelines when no framework found', function () {
    $detector = new TestingPatternDetector;

    $result = $detector->detect(sys_get_temp_dir(), []);

    expect($result->guidelines)->toContain('No test framework detected. Consider adding Pest or PHPUnit for testing.');
});
