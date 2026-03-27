<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Analyzers\CodeScanner;
use JayGaha\AiPrepKit\Data\FileAnalysis;
use JayGaha\AiPrepKit\Fixers\TestGeneratorFixer;
use Symfony\Component\Process\Process;

test('TestGeneratorFixer maps controller to Feature test path', function () {
    $fixer = new TestGeneratorFixer(new CodeScanner);

    $file = new FileAnalysis(
        filePath: '/project/app/Http/Controllers/UserController.php',
        className: 'UserController',
        namespace: 'App\\Http\\Controllers',
    );

    $testPath = $fixer->mapToTestPath('/project', $file);

    expect($testPath)->toBe('/project/tests/Feature/Http/Controllers/UserControllerTest.php');
});

test('TestGeneratorFixer maps nested controller path', function () {
    $fixer = new TestGeneratorFixer(new CodeScanner);

    $file = new FileAnalysis(
        filePath: '/project/app/Http/Controllers/Api/V1/PostController.php',
        className: 'PostController',
        namespace: 'App\\Http\\Controllers\\Api\\V1',
    );

    $testPath = $fixer->mapToTestPath('/project', $file);

    expect($testPath)->toBe('/project/tests/Feature/Http/Controllers/Api/V1/PostControllerTest.php');
});

test('TestGeneratorFixer maps service to Unit test path', function () {
    $fixer = new TestGeneratorFixer(new CodeScanner);

    $file = new FileAnalysis(
        filePath: '/project/app/Services/PaymentService.php',
        className: 'PaymentService',
        namespace: 'App\\Services',
    );

    $testPath = $fixer->mapToTestPath('/project', $file);

    expect($testPath)->toBe('/project/tests/Unit/Services/PaymentServiceTest.php');
});

test('TestGeneratorFixer generates test stubs in dry-run mode', function () {
    $tempDir = sys_get_temp_dir().'/ai-prep-kit-test-'.uniqid();
    mkdir($tempDir.'/app/Services', 0755, true);

    file_put_contents($tempDir.'/app/Services/FooService.php', <<<'PHP'
<?php

declare(strict_types=1);

namespace App\Services;

class FooService
{
    public function execute(): void {}
    public function process(string $input): string { return $input; }
}
PHP);

    config()->set('ai-prep-kit.paths', ['app']);
    config()->set('ai-prep-kit.exclude', []);

    $fixer = new TestGeneratorFixer(new CodeScanner);
    $result = $fixer->fix($tempDir, dryRun: true);

    expect($result->success)->toBeTrue()
        ->and($result->filesChanged)->toBe(0)
        ->and($result->changes)->not->toBeEmpty()
        ->and($result->changes[0])->toContain('Would create');

    // Verify no file was actually written
    expect(is_file($tempDir.'/tests/Unit/Services/FooServiceTest.php'))->toBeFalse();

    // Cleanup
    (new Process(['rm', '-rf', $tempDir]))->run();
});

test('TestGeneratorFixer creates test files when not in dry-run', function () {
    $tempDir = sys_get_temp_dir().'/ai-prep-kit-test-'.uniqid();
    mkdir($tempDir.'/app/Services', 0755, true);

    file_put_contents($tempDir.'/app/Services/BarService.php', <<<'PHP'
<?php

declare(strict_types=1);

namespace App\Services;

class BarService
{
    public function run(): bool { return true; }
}
PHP);

    config()->set('ai-prep-kit.paths', ['app']);
    config()->set('ai-prep-kit.exclude', []);

    $fixer = new TestGeneratorFixer(new CodeScanner);
    $result = $fixer->fix($tempDir, dryRun: false);

    expect($result->success)->toBeTrue()
        ->and($result->filesChanged)->toBe(1);

    $testFile = $tempDir.'/tests/Unit/Services/BarServiceTest.php';
    expect(is_file($testFile))->toBeTrue();

    $content = file_get_contents($testFile);
    expect($content)->toContain('declare(strict_types=1)')
        ->and($content)->toContain('BarService::run');

    // Cleanup
    (new Process(['rm', '-rf', $tempDir]))->run();
});

test('TestGeneratorFixer skips classes that already have tests', function () {
    $tempDir = sys_get_temp_dir().'/ai-prep-kit-test-'.uniqid();
    mkdir($tempDir.'/app/Services', 0755, true);
    mkdir($tempDir.'/tests/Unit/Services', 0755, true);

    file_put_contents($tempDir.'/app/Services/ExistingService.php', <<<'PHP'
<?php

declare(strict_types=1);

namespace App\Services;

class ExistingService
{
    public function handle(): void {}
}
PHP);

    // Pre-create the test file
    file_put_contents($tempDir.'/tests/Unit/Services/ExistingServiceTest.php', '<?php // existing test');

    config()->set('ai-prep-kit.paths', ['app']);
    config()->set('ai-prep-kit.exclude', []);

    $fixer = new TestGeneratorFixer(new CodeScanner);
    $result = $fixer->fix($tempDir, dryRun: false);

    expect($result->success)->toBeTrue()
        ->and($result->filesChanged)->toBe(0)
        ->and($result->changes[0])->toContain('already have test files');

    // Cleanup
    (new Process(['rm', '-rf', $tempDir]))->run();
});
