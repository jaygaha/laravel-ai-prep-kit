<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Fixers;

use JayGaha\AiPrepKit\Contracts\Fixer;
use JayGaha\AiPrepKit\Data\FixerResult;
use JayGaha\AiPrepKit\Data\RefactorSuggestion;
use JayGaha\AiPrepKit\Refactors\ControllerInspector;
use JayGaha\AiPrepKit\Refactors\ControllerRefactorer;
use JayGaha\AiPrepKit\Refactors\DtoGenerator;
use JayGaha\AiPrepKit\Refactors\FormRequestGenerator;

class ControllerRefactorFixer implements Fixer
{
    public function __construct(
        private readonly ControllerInspector $inspector,
    ) {}

    public function key(): string
    {
        return 'controller_refactor';
    }

    public function label(): string
    {
        return 'Controller Refactoring';
    }

    public function fix(string $basePath, bool $dryRun): FixerResult
    {
        $inspections = $this->inspector->inspect($basePath);

        if (empty($inspections)) {
            return new FixerResult(
                key: $this->key(),
                label: $this->label(),
                success: true,
                changes: ['No controllers found to analyze.'],
            );
        }

        $totalFilesCreated = 0;
        $allChanges = [];

        // Generate FormRequests
        /** @var bool $generateFormRequests */
        $generateFormRequests = config('ai-prep-kit.refactors.generate_form_requests', true);
        if ($generateFormRequests) {
            $formRequestGenerator = new FormRequestGenerator;
            $result = $formRequestGenerator->generate($basePath, $inspections, $dryRun);
            $totalFilesCreated += $result['files_created'];
            $allChanges = [...$allChanges, ...$result['changes']];
        }

        // Generate DTOs
        /** @var bool $generateDtos */
        $generateDtos = config('ai-prep-kit.refactors.generate_dtos', true);
        if ($generateDtos) {
            $dtoGenerator = new DtoGenerator;
            if ($dtoGenerator->isAvailable()) {
                $result = $dtoGenerator->generate($basePath, $inspections, $dryRun);
                $totalFilesCreated += $result['files_created'];
                $allChanges = [...$allChanges, ...$result['changes']];
            }
        }

        // Generate Action/Service classes
        /** @var bool $generateActions */
        $generateActions = config('ai-prep-kit.refactors.generate_actions', true);
        if ($generateActions) {
            /** @var int $lineThreshold */
            $lineThreshold = config('ai-prep-kit.refactors.line_threshold', 20);

            /** @var int $complexityThreshold */
            $complexityThreshold = config('ai-prep-kit.refactors.complexity_threshold', 5);

            $refactorer = new ControllerRefactorer;
            $result = $refactorer->generate($basePath, $inspections, $dryRun, $lineThreshold, $complexityThreshold);
            $totalFilesCreated += $result['files_created'];
            $allChanges = [...$allChanges, ...$result['changes']];

            // Add suggestions as changes for visibility
            foreach ($result['suggestions'] as $suggestion) {
                /** @var RefactorSuggestion $suggestion */
                $allChanges[] = "Suggestion: Extract {$suggestion->controllerClass}::{$suggestion->methodName}() → {$suggestion->suggestedClassName} ({$suggestion->type})";
            }
        }

        if (empty($allChanges)) {
            $allChanges[] = 'All controllers are clean — no refactoring needed.';
        }

        return new FixerResult(
            key: $this->key(),
            label: $this->label(),
            success: true,
            filesChanged: $totalFilesCreated,
            changes: $allChanges,
        );
    }
}
