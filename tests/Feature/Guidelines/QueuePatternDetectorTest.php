<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Data\ClassInfo;
use JayGaha\AiPrepKit\Guidelines\Detectors\QueuePatternDetector;

test('QueuePatternDetector detects ShouldQueue implementations', function () {
    $detector = new QueuePatternDetector;
    $classInfos = [
        new ClassInfo(
            filePath: '/app/Jobs/SendEmail.php',
            className: 'SendEmail',
            namespace: 'App\Jobs',
            interfaces: ['ShouldQueue'],
        ),
    ];

    $result = $detector->detect(__DIR__.'/../../Fixtures/Guidelines', $classInfos);

    expect($result->key)->toBe('queue')
        ->and($result->patterns)->not->toBeEmpty()
        ->and($result->patterns[0]->name)->toBe('Queueable Jobs')
        ->and($result->guidelines)->toContain('All background jobs must implement the ShouldQueue interface.');
});

test('QueuePatternDetector detects Horizon from composer.json', function () {
    $detector = new QueuePatternDetector;

    $result = $detector->detect(__DIR__.'/../../Fixtures/Guidelines', []);

    $horizonPattern = collect($result->patterns)->firstWhere('name', 'Laravel Horizon');

    expect($horizonPattern)->not->toBeNull();
});

test('QueuePatternDetector returns guidelines when no patterns found', function () {
    $detector = new QueuePatternDetector;

    $result = $detector->detect(sys_get_temp_dir(), []);

    expect($result->guidelines)->toContain('No queue patterns detected. When adding jobs, implement ShouldQueue interface.');
});
