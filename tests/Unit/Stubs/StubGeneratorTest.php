<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Stubs\StubGenerator;

test('StubGenerator returns all available types', function () {
    $generator = new StubGenerator;
    $types = $generator->getAvailableTypes();

    expect($types)->toContain('model')
        ->and($types)->toContain('controller')
        ->and($types)->toContain('job')
        ->and($types)->toContain('notification')
        ->and($types)->toContain('mailable')
        ->and($types)->toContain('policy')
        ->and($types)->toContain('event')
        ->and($types)->toContain('listener')
        ->and($types)->toContain('middleware')
        ->and($types)->toHaveCount(9);
});

test('StubGenerator generates each stub type with correct placeholders', function () {
    $generator = new StubGenerator;

    foreach ($generator->getAvailableTypes() as $type) {
        $result = $generator->generate($type, 'TestClass');

        expect($result['content'])->toContain('declare(strict_types=1)')
            ->and($result['content'])->toContain('TestClass')
            ->and($result['content'])->not->toContain('{{ class }}')
            ->and($result['content'])->not->toContain('{{ namespace }}')
            ->and($result['path'])->toEndWith('TestClass.php');
    }
});

test('StubGenerator accepts custom namespace', function () {
    $generator = new StubGenerator;
    $result = $generator->generate('model', 'Product', 'App\\Domain\\Models');

    expect($result['content'])->toContain('App\\Domain\\Models');
});

test('StubGenerator throws on unknown type', function () {
    $generator = new StubGenerator;
    $generator->generate('unknown_type', 'Foo');
})->throws(InvalidArgumentException::class, 'Unknown stub type');

test('StubGenerator publish copies stubs to project directory', function () {
    $tmpDir = sys_get_temp_dir().'/ai-prep-kit-test-'.uniqid();
    mkdir($tmpDir, 0755, true);

    $generator = new StubGenerator;
    $result = $generator->publish($tmpDir);

    expect($result['files_created'])->toBe(9)
        ->and(file_exists($tmpDir.'/stubs/ai-model.stub'))->toBeTrue()
        ->and(file_exists($tmpDir.'/stubs/ai-controller.stub'))->toBeTrue()
        ->and(file_exists($tmpDir.'/stubs/ai-job.stub'))->toBeTrue();

    exec("rm -rf {$tmpDir}");
});

test('StubGenerator publish dry-run creates no files', function () {
    $tmpDir = sys_get_temp_dir().'/ai-prep-kit-test-'.uniqid();
    mkdir($tmpDir, 0755, true);

    $generator = new StubGenerator;
    $result = $generator->publish($tmpDir, true);

    expect($result['files_created'])->toBe(0)
        ->and(is_dir($tmpDir.'/stubs'))->toBeFalse();

    exec("rm -rf {$tmpDir}");
});
