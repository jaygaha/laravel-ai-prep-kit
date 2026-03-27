<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Data\ClassInfo;
use JayGaha\AiPrepKit\Guidelines\Detectors\ArchitecturePatternDetector;

test('ArchitecturePatternDetector detects Service classes', function () {
    $detector = new ArchitecturePatternDetector;
    $classInfos = [
        new ClassInfo(
            filePath: '/app/Services/PostService.php',
            className: 'PostService',
            namespace: 'App\Services',
        ),
    ];

    $result = $detector->detect(__DIR__, $classInfos);

    $servicePattern = collect($result->patterns)->firstWhere('name', 'Service Classes');

    expect($servicePattern)->not->toBeNull()
        ->and($result->guidelines)->toContain('Place business logic in Service classes under app/Services/ — keep controllers thin.');
});

test('ArchitecturePatternDetector detects FormRequest classes', function () {
    $detector = new ArchitecturePatternDetector;
    $classInfos = [
        new ClassInfo(
            filePath: '/app/Http/Requests/StorePostRequest.php',
            className: 'StorePostRequest',
            namespace: 'App\Http\Requests',
            parentClass: 'FormRequest',
        ),
    ];

    $result = $detector->detect(__DIR__, $classInfos);

    $formRequestPattern = collect($result->patterns)->firstWhere('name', 'Form Requests');

    expect($formRequestPattern)->not->toBeNull()
        ->and($result->guidelines)->toContain('Use FormRequest classes for validation — define rules() and authorize() methods.');
});

test('ArchitecturePatternDetector detects Controllers', function () {
    $detector = new ArchitecturePatternDetector;
    $classInfos = [
        new ClassInfo(
            filePath: '/app/Http/Controllers/PostController.php',
            className: 'PostController',
            namespace: 'App\Http\Controllers',
            parentClass: 'Controller',
        ),
    ];

    $result = $detector->detect(__DIR__, $classInfos);

    $controllerPattern = collect($result->patterns)->firstWhere('name', 'Controllers');

    expect($controllerPattern)->not->toBeNull();
});

test('ArchitecturePatternDetector detects Eloquent Models with traits', function () {
    $detector = new ArchitecturePatternDetector;
    $classInfos = [
        new ClassInfo(
            filePath: '/app/Models/Post.php',
            className: 'Post',
            namespace: 'App\Models',
            parentClass: 'Model',
            traits: ['HasFactory', 'SoftDeletes'],
        ),
    ];

    $result = $detector->detect(__DIR__, $classInfos);

    $modelPattern = collect($result->patterns)->firstWhere('name', 'Eloquent Models');

    expect($modelPattern)->not->toBeNull()
        ->and($modelPattern->description)->toContain('HasFactory')
        ->and($modelPattern->description)->toContain('SoftDeletes');
});

test('ArchitecturePatternDetector returns empty result for no classes', function () {
    $detector = new ArchitecturePatternDetector;

    $result = $detector->detect(__DIR__, []);

    expect($result->key)->toBe('architecture')
        ->and($result->patterns)->toBeEmpty()
        ->and($result->guidelines)->toBeEmpty();
});
