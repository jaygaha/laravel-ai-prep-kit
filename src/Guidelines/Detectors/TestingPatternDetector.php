<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Guidelines\Detectors;

use JayGaha\AiPrepKit\Contracts\Detector;
use JayGaha\AiPrepKit\Data\ClassInfo;
use JayGaha\AiPrepKit\Data\DetectedPattern;
use JayGaha\AiPrepKit\Data\DetectorResult;

class TestingPatternDetector implements Detector
{
    public function key(): string
    {
        return 'testing';
    }

    public function label(): string
    {
        return 'Testing Approach';
    }

    /**
     * @param  array<ClassInfo>  $classInfos
     */
    public function detect(string $basePath, array $classInfos): DetectorResult
    {
        $patterns = [];
        $guidelines = [];

        // Detect test framework via presence of files
        $hasPestFile = file_exists(rtrim($basePath, '/').'/tests/Pest.php');
        $hasPhpUnitXml = file_exists(rtrim($basePath, '/').'/phpunit.xml')
            || file_exists(rtrim($basePath, '/').'/phpunit.xml.dist');

        if ($hasPestFile) {
            $patterns[] = new DetectedPattern(
                name: 'Pest Framework',
                description: 'Pest is the test framework — use test() function syntax.',
            );
            $guidelines[] = 'Write tests using Pest syntax: test(\'description\', function () { ... }).';
            $guidelines[] = 'Use expect() for assertions instead of $this->assert*().';
        } elseif ($hasPhpUnitXml) {
            $patterns[] = new DetectedPattern(
                name: 'PHPUnit Framework',
                description: 'PHPUnit is the test framework — use class-based test methods.',
            );
            $guidelines[] = 'Write tests as PHPUnit test classes extending TestCase.';
        }

        // Detect test directory structure
        $testDirs = [];
        $testsPath = rtrim($basePath, '/').'/tests';

        if (is_dir($testsPath.'/Feature')) {
            $testDirs[] = 'tests/Feature';
        }
        if (is_dir($testsPath.'/Unit')) {
            $testDirs[] = 'tests/Unit';
        }

        if (! empty($testDirs)) {
            $patterns[] = new DetectedPattern(
                name: 'Test Directory Structure',
                description: 'Tests organized into: '.implode(', ', $testDirs).'.',
                examples: $testDirs,
            );
            $guidelines[] = 'Place feature/integration tests in tests/Feature/ and unit tests in tests/Unit/.';
        }

        // Detect naming conventions from existing test files
        $featureTestPath = $testsPath.'/Feature';
        if (is_dir($featureTestPath)) {
            $testFiles = glob($featureTestPath.'/*Test.php');
            if (! empty($testFiles)) {
                $guidelines[] = 'Follow existing naming convention: {ClassName}Test.php for test files.';
            }
        }

        if (empty($patterns)) {
            $guidelines[] = 'No test framework detected. Consider adding Pest or PHPUnit for testing.';
        }

        return new DetectorResult(
            key: $this->key(),
            label: $this->label(),
            patterns: $patterns,
            guidelines: $guidelines,
        );
    }
}
