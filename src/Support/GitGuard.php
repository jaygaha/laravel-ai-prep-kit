<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Support;

use JayGaha\AiPrepKit\Data\GitGuardResult;
use Symfony\Component\Process\Process;

class GitGuard
{
    public function isGitRepository(string $basePath): bool
    {
        $process = new Process(['git', 'rev-parse', '--is-inside-work-tree'], $basePath, timeout: 10);
        $process->run();

        return $process->isSuccessful();
    }

    public function isDirty(string $basePath): bool
    {
        $process = new Process(['git', 'status', '--porcelain'], $basePath, timeout: 10);
        $process->run();

        return trim($process->getOutput()) !== '';
    }

    public function ensureSafeToFix(string $basePath, bool $force = false): GitGuardResult
    {
        /** @var bool $gitSafetyEnabled */
        $gitSafetyEnabled = config('ai-prep-kit.git_safety', true);

        if (! $gitSafetyEnabled) {
            return new GitGuardResult(safe: true);
        }

        if (! $this->isGitRepository($basePath)) {
            return new GitGuardResult(
                safe: true,
                warning: 'Not a git repository — changes cannot be easily reverted.',
            );
        }

        if ($this->isDirty($basePath) && ! $force) {
            return new GitGuardResult(
                safe: false,
                blocked: true,
                warning: 'Working tree has uncommitted changes. Commit or stash them first, or use --force to skip this check.',
            );
        }

        return new GitGuardResult(safe: true);
    }
}
