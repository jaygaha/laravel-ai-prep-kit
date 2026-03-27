<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Data\ClassInfo;

test('ClassInfo fqcn() returns fully qualified class name', function () {
    $info = new ClassInfo(
        filePath: '/app/Models/User.php',
        className: 'User',
        namespace: 'App\Models',
    );

    expect($info->fqcn())->toBe('App\Models\User');
});

test('ClassInfo fqcn() returns class name without namespace', function () {
    $info = new ClassInfo(
        filePath: '/User.php',
        className: 'User',
        namespace: null,
    );

    expect($info->fqcn())->toBe('User');
});

test('ClassInfo fqcn() returns null when className is null', function () {
    $info = new ClassInfo(
        filePath: '/script.php',
        className: null,
        namespace: null,
    );

    expect($info->fqcn())->toBeNull();
});

test('ClassInfo stores all properties', function () {
    $info = new ClassInfo(
        filePath: '/app/Models/Post.php',
        className: 'Post',
        namespace: 'App\Models',
        parentClass: 'Model',
        interfaces: ['HasFactory'],
        traits: ['SoftDeletes'],
        facadeCalls: ['Cache'],
    );

    expect($info->filePath)->toBe('/app/Models/Post.php')
        ->and($info->parentClass)->toBe('Model')
        ->and($info->interfaces)->toBe(['HasFactory'])
        ->and($info->traits)->toBe(['SoftDeletes'])
        ->and($info->facadeCalls)->toBe(['Cache']);
});
