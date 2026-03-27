<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Rules;

use JayGaha\AiPrepKit\Contracts\Rule;
use JayGaha\AiPrepKit\Data\ClassInfo;
use JayGaha\AiPrepKit\Data\FixerResult;
use JayGaha\AiPrepKit\Data\RuleResult;
use JayGaha\AiPrepKit\Data\RuleViolation;

class PatternEnforcer
{
    /** @var array<Rule> */
    private array $rules = [];

    public function addRule(Rule $rule): self
    {
        $this->rules[] = $rule;

        return $this;
    }

    /**
     * Run all enabled rules against the scanned classes.
     *
     * @param  array<ClassInfo>  $classInfos
     * @return array<RuleResult>
     */
    public function enforce(string $basePath, array $classInfos): array
    {
        $results = [];

        foreach ($this->rules as $rule) {
            /** @var bool $enabled */
            $enabled = config("ai-prep-kit.rules.{$rule->key()}", true);
            if (! $enabled) {
                continue;
            }

            $results[] = $rule->evaluate($basePath, $classInfos);
        }

        return $results;
    }

    /**
     * Run auto-fix for all violations from enabled, fixable rules.
     *
     * @param  array<ClassInfo>  $classInfos
     */
    public function fix(string $basePath, array $classInfos, bool $dryRun): FixerResult
    {
        $ruleResults = $this->enforce($basePath, $classInfos);

        $totalFilesCreated = 0;
        $allChanges = [];
        $allErrors = [];
        $nonFixable = [];

        foreach ($this->rules as $rule) {
            /** @var bool $enabled */
            $enabled = config("ai-prep-kit.rules.{$rule->key()}", true);
            if (! $enabled) {
                continue;
            }

            $ruleResult = $this->findResultForRule($ruleResults, $rule->key());
            if ($ruleResult === null || $ruleResult->passed()) {
                continue;
            }

            if (! $rule->canAutoFix()) {
                foreach ($ruleResult->violations as $violation) {
                    $nonFixable[] = $violation->message;
                }

                continue;
            }

            $fixableViolations = array_filter(
                $ruleResult->violations,
                fn (RuleViolation $v) => $v->autoFixable,
            );

            $nonFixableViolations = array_filter(
                $ruleResult->violations,
                fn (RuleViolation $v) => ! $v->autoFixable,
            );

            foreach ($nonFixableViolations as $violation) {
                $nonFixable[] = $violation->message;
            }

            if (empty($fixableViolations)) {
                continue;
            }

            $fixResult = $rule->fix($basePath, array_values($fixableViolations), $dryRun);
            $totalFilesCreated += $fixResult->filesChanged;
            $allChanges = [...$allChanges, ...$fixResult->changes];
            $allErrors = [...$allErrors, ...$fixResult->errors];
        }

        // Add non-fixable as info changes
        foreach ($nonFixable as $message) {
            $allChanges[] = "[manual] {$message}";
        }

        return new FixerResult(
            key: 'pattern_enforcement',
            label: 'Pattern Enforcement',
            success: true,
            filesChanged: $totalFilesCreated,
            changes: $allChanges,
            errors: $allErrors,
        );
    }

    /**
     * @param  array<RuleResult>  $results
     */
    private function findResultForRule(array $results, string $key): ?RuleResult
    {
        foreach ($results as $result) {
            if ($result->key === $key) {
                return $result;
            }
        }

        return null;
    }
}
