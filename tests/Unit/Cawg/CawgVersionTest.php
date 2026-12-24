<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Report\ValidationStatus;
use Provemark\C2paVerifier\Tests\Support\Corpus;
use Provemark\C2paVerifier\Trust\TrustSettings;
use Provemark\C2paVerifier\Verifier\Verifier;

/*
 * SPEC-095 amendment 9 (step 638): CAWG Identity Assertion 1.4 is the version followed. AC12: the url of every
 * cawg.* status is a JUMBF URI reference to the identity assertion (1.4 §7.2). AC13: every explanation that names a
 * CAWG version names 1.4, except the refusal of an expected_* field, whose sections 1.4 no longer has.
 */

/**
 * Every status of every CAWG fixture: the run-time ICA files with their issuer listed, the c2pa-rs images without
 * settings.
 *
 * @return list<ValidationStatus>
 */
function spec095VersionStatuses(): array
{
    $root = Corpus::fixtures();
    $listed = TrustSettings::fromJson((string) file_get_contents($root.'/ica/ica-listed.settings.json'));
    $files = [];
    foreach (glob($root.'/ica/*.{png,jpg}', GLOB_BRACE) ?: [] as $file) {
        $files[$file] = $listed;
    }
    $images = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/cawg-identity', FilesystemIterator::SKIP_DOTS));
    foreach ($images as $image) {
        assert($image instanceof SplFileInfo);
        if ($image->getExtension() === 'jpg') {
            $files[$image->getPathname()] = null;
        }
    }
    $statuses = [];
    foreach ($files as $file => $settings) {
        $stream = fopen($file, 'rb');
        assert($stream !== false);
        array_push($statuses, ...(new Verifier)->verify($stream, $settings, new DateTimeImmutable('2026-12-20T12:00:00Z'))->result->statuses);
        fclose($stream);
    }

    return $statuses;
}

it('AC12 (amendment 9): the url of every cawg.* status is a JUMBF URI reference to the identity assertion (CAWG 1.4 §7.2)', function (): void {
    $cawg = array_values(array_filter(spec095VersionStatuses(), static fn (ValidationStatus $s): bool => str_starts_with($s->code->value, 'cawg.')));
    $wrong = array_values(array_filter($cawg, static fn (ValidationStatus $s): bool => preg_match('~\Aself#jumbf=/c2pa/[^/]+/c2pa\.assertions/cawg\.identity(__\d+)?\z~', $s->url) !== 1));

    expect(count($cawg))->toBeGreaterThan(30)
        ->and(array_map(static fn (ValidationStatus $s): string => $s->code->value.' '.$s->url, $wrong))->toBe([]);
})->group('SPEC-095');

it('AC13 (amendment 9): every explanation that names a CAWG version names 1.4, the expected_* refusal aside', function (): void {
    $named = array_values(array_filter(spec095VersionStatuses(), static fn (ValidationStatus $s): bool => preg_match('/CAWG (Identity Assertion )?\d+\.\d+/', $s->explanation) === 1));
    $other = array_values(array_filter($named, static fn (ValidationStatus $s): bool => ! str_contains($s->explanation, 'CAWG 1.4') && ! str_contains($s->explanation, 'carries expected_')));

    expect(count($named))->toBeGreaterThan(30)
        ->and(array_map(static fn (ValidationStatus $s): string => $s->code->value.': '.$s->explanation, $other))->toBe([]);
})->group('SPEC-095');
