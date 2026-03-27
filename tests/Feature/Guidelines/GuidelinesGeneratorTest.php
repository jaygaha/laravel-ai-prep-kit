<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Contracts\Detector;
use JayGaha\AiPrepKit\Data\DetectorResult;
use JayGaha\AiPrepKit\Guidelines\Detectors\ArchitecturePatternDetector;
use JayGaha\AiPrepKit\Guidelines\Detectors\QueuePatternDetector;
use JayGaha\AiPrepKit\Guidelines\GuidelinesGenerator;
use JayGaha\AiPrepKit\Guidelines\MarkdownRenderer;
use JayGaha\AiPrepKit\Guidelines\ProjectScanner;

test('GuidelinesGenerator generates AGENTS.md file', function () {
    $tmpDir = sys_get_temp_dir().'/ai-prep-kit-test-'.uniqid();
    mkdir($tmpDir);
    mkdir($tmpDir.'/app');

    // Create a minimal composer.json
    file_put_contents($tmpDir.'/composer.json', json_encode([
        'require' => ['php' => '^8.3', 'laravel/framework' => '^11.0'],
    ]));

    $generator = new GuidelinesGenerator(new ProjectScanner, new MarkdownRenderer);
    $generator->addDetector(new QueuePatternDetector);
    $generator->addDetector(new ArchitecturePatternDetector);

    $filePath = $generator->generate($tmpDir);

    expect($filePath)->toBe($tmpDir.'/AGENTS.md')
        ->and(file_exists($filePath))->toBeTrue();

    $content = file_get_contents($filePath);
    expect($content)->toContain('# AGENTS.md')
        ->and($content)->toContain('## Project Overview')
        ->and($content)->toContain('Laravel ^11.0');

    // Cleanup
    @unlink($filePath);
    @unlink($tmpDir.'/composer.json');
    @rmdir($tmpDir.'/app');
    @rmdir($tmpDir);
});

test('GuidelinesGenerator calls onDetectorComplete callback', function () {
    $tmpDir = sys_get_temp_dir().'/ai-prep-kit-test-'.uniqid();
    mkdir($tmpDir);
    mkdir($tmpDir.'/app');
    file_put_contents($tmpDir.'/composer.json', '{}');

    $generator = new GuidelinesGenerator(new ProjectScanner, new MarkdownRenderer);
    $generator->addDetector(new QueuePatternDetector);

    $callbackCalled = false;
    $generator->generate($tmpDir, function (Detector $detector, DetectorResult $result) use (&$callbackCalled): void {
        $callbackCalled = true;
        expect($detector)->toBeInstanceOf(QueuePatternDetector::class)
            ->and($result)->toBeInstanceOf(DetectorResult::class);
    });

    expect($callbackCalled)->toBeTrue();

    // Cleanup
    @unlink($tmpDir.'/AGENTS.md');
    @unlink($tmpDir.'/composer.json');
    @rmdir($tmpDir.'/app');
    @rmdir($tmpDir);
});

test('GuidelinesGenerator respects config toggles', function () {
    $tmpDir = sys_get_temp_dir().'/ai-prep-kit-test-'.uniqid();
    mkdir($tmpDir);
    mkdir($tmpDir.'/app');
    file_put_contents($tmpDir.'/composer.json', '{}');

    config()->set('ai-prep-kit.guidelines.detectors.queue', false);

    $generator = new GuidelinesGenerator(new ProjectScanner, new MarkdownRenderer);
    $generator->addDetector(new QueuePatternDetector);

    $callbackCalled = false;
    $generator->generate($tmpDir, function () use (&$callbackCalled): void {
        $callbackCalled = true;
    });

    expect($callbackCalled)->toBeFalse();

    // Cleanup
    @unlink($tmpDir.'/AGENTS.md');
    @unlink($tmpDir.'/composer.json');
    @rmdir($tmpDir.'/app');
    @rmdir($tmpDir);
});

test('GuidelinesGenerator uses custom output filename from config', function () {
    $tmpDir = sys_get_temp_dir().'/ai-prep-kit-test-'.uniqid();
    mkdir($tmpDir);
    mkdir($tmpDir.'/app');
    file_put_contents($tmpDir.'/composer.json', '{}');

    config()->set('ai-prep-kit.guidelines.output_filename', 'CUSTOM_AGENTS.md');

    $generator = new GuidelinesGenerator(new ProjectScanner, new MarkdownRenderer);
    $filePath = $generator->generate($tmpDir);

    expect($filePath)->toBe($tmpDir.'/CUSTOM_AGENTS.md')
        ->and(file_exists($filePath))->toBeTrue();

    // Cleanup
    @unlink($filePath);
    @unlink($tmpDir.'/composer.json');
    @rmdir($tmpDir.'/app');
    @rmdir($tmpDir);
});
