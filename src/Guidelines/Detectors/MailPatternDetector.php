<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Guidelines\Detectors;

use JayGaha\AiPrepKit\Contracts\Detector;
use JayGaha\AiPrepKit\Data\ClassInfo;
use JayGaha\AiPrepKit\Data\DetectedPattern;
use JayGaha\AiPrepKit\Data\DetectorResult;

class MailPatternDetector implements Detector
{
    public function key(): string
    {
        return 'mail';
    }

    public function label(): string
    {
        return 'Mail & Notifications';
    }

    /**
     * @param  array<ClassInfo>  $classInfos
     */
    public function detect(string $basePath, array $classInfos): DetectorResult
    {
        $patterns = [];
        $guidelines = [];

        // Detect Mailable subclasses
        $mailables = array_filter(
            $classInfos,
            fn (ClassInfo $c) => $c->parentClass === 'Mailable',
        );

        if (! empty($mailables)) {
            $patterns[] = new DetectedPattern(
                name: 'Mailable Classes',
                description: 'Dedicated Mailable classes for transactional emails.',
                examples: array_map(fn (ClassInfo $c) => $c->fqcn() ?? $c->filePath, array_slice($mailables, 0, 5)),
            );
            $guidelines[] = 'Use dedicated Mailable classes for all emails — never use Mail::raw().';
        }

        // Detect Notification classes
        $notifications = array_filter(
            $classInfos,
            fn (ClassInfo $c) => $c->parentClass === 'Notification',
        );

        if (! empty($notifications)) {
            $patterns[] = new DetectedPattern(
                name: 'Notification Classes',
                description: 'Laravel Notification classes for multi-channel messaging.',
                examples: array_map(fn (ClassInfo $c) => $c->fqcn() ?? $c->filePath, array_slice($notifications, 0, 5)),
            );
            $guidelines[] = 'Use Notification classes for multi-channel messaging (mail, SMS, Slack, database).';
        }

        // Detect Mail facade usage
        $mailFacadeUsers = array_filter(
            $classInfos,
            fn (ClassInfo $c) => in_array('Mail', $c->facadeCalls, true),
        );

        if (! empty($mailFacadeUsers)) {
            $guidelines[] = 'Mail facade usage detected — prefer Mailable classes over inline Mail::send() calls.';
        }

        if (empty($patterns) && empty($mailFacadeUsers)) {
            $guidelines[] = 'No mail patterns detected. When adding emails, create Mailable classes in app/Mail/.';
        }

        return new DetectorResult(
            key: $this->key(),
            label: $this->label(),
            patterns: $patterns,
            guidelines: $guidelines,
        );
    }
}
