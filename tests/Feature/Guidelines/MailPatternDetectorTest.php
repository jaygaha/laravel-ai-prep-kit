<?php

declare(strict_types=1);

use JayGaha\AiPrepKit\Data\ClassInfo;
use JayGaha\AiPrepKit\Guidelines\Detectors\MailPatternDetector;

test('MailPatternDetector detects Mailable subclasses', function () {
    $detector = new MailPatternDetector;
    $classInfos = [
        new ClassInfo(
            filePath: '/app/Mail/WelcomeEmail.php',
            className: 'WelcomeEmail',
            namespace: 'App\Mail',
            parentClass: 'Mailable',
        ),
    ];

    $result = $detector->detect(__DIR__, $classInfos);

    expect($result->key)->toBe('mail')
        ->and($result->patterns)->not->toBeEmpty()
        ->and($result->patterns[0]->name)->toBe('Mailable Classes')
        ->and($result->guidelines)->toContain('Use dedicated Mailable classes for all emails — never use Mail::raw().');
});

test('MailPatternDetector detects Mail facade usage', function () {
    $detector = new MailPatternDetector;
    $classInfos = [
        new ClassInfo(
            filePath: '/app/Http/Controllers/ContactController.php',
            className: 'ContactController',
            namespace: 'App\Http\Controllers',
            facadeCalls: ['Mail'],
        ),
    ];

    $result = $detector->detect(__DIR__, $classInfos);

    expect($result->guidelines)->toContain('Mail facade usage detected — prefer Mailable classes over inline Mail::send() calls.');
});

test('MailPatternDetector returns guidelines when no patterns found', function () {
    $detector = new MailPatternDetector;

    $result = $detector->detect(__DIR__, []);

    expect($result->guidelines)->toContain('No mail patterns detected. When adding emails, create Mailable classes in app/Mail/.');
});

test('MailPatternDetector detects Notification classes', function () {
    $detector = new MailPatternDetector;
    $classInfos = [
        new ClassInfo(
            filePath: '/app/Notifications/InvoicePaid.php',
            className: 'InvoicePaid',
            namespace: 'App\Notifications',
            parentClass: 'Notification',
        ),
    ];

    $result = $detector->detect(__DIR__, $classInfos);

    $notificationPattern = collect($result->patterns)->firstWhere('name', 'Notification Classes');

    expect($notificationPattern)->not->toBeNull();
});
