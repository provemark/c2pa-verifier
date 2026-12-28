<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Cli\Command;
use Provemark\C2paVerifier\Report\ValidationStatus;
use Provemark\C2paVerifier\Tests\Support\Corpus;
use Provemark\C2paVerifier\Trust\TrustException;
use Provemark\C2paVerifier\Trust\TrustSettings;
use Provemark\C2paVerifier\Verifier\VerificationReport;
use Provemark\C2paVerifier\Verifier\Verifier;

/*
 * SPEC-095 AC19 (amendment 16, step 654): a status list credential the caller gives, under the URL the caller
 * names, through TrustSettings::withStatusLists() and --status-list <url>=<path>. ica-status.png's credential names
 * https://example.org/status/1 (RFC 2606), index 94567; its two lists, signed by its issuer, are made beside it by
 * bin/make-ica-variants.php, the bit unset and set. Nothing is fetched.
 */

/** Inside every certificate's validity, and a day or more after any file's making */
const SPEC095_SF_AT = '2030-01-01T00:00:00Z';
const SPEC095_SF_URL = 'https://example.org/status/1';

function spec095SfPath(string $name): string
{
    return Corpus::fixtures().'/ica/'.$name;
}

function spec095SfSettings(): TrustSettings
{
    return TrustSettings::fromJson((string) file_get_contents(spec095SfPath('ica-listed.settings.json')));
}

function spec095SfList(string $which): string
{
    return (string) file_get_contents(spec095SfPath("ica-status-{$which}.list.cose"));
}

function spec095SfReport(TrustSettings $settings): VerificationReport
{
    $stream = fopen(spec095SfPath('ica-status.png'), 'rb');
    assert($stream !== false);

    return (new Verifier)->verify($stream, $settings, new DateTimeImmutable(SPEC095_SF_AT));
}

/** @return list<string> the cawg.* codes, sorted */
function spec095SfCodes(VerificationReport $report): array
{
    $codes = array_values(array_filter(array_map(static fn (ValidationStatus $s): string => $s->code->value, $report->result->statuses), static fn (string $c): bool => str_starts_with($c, 'cawg.')));
    sort($codes);

    return $codes;
}

function spec095SfRefusal(mixed $lists): string
{
    try {
        assert(is_array($lists));
        spec095SfSettings()->withStatusLists($lists);
    } catch (TrustException $e) {
        return $e->getMessage();
    }

    return 'accepted';
}

/** @return array{int, string, string} exit status, stdout, stderr */
function spec095SfRun(string ...$arguments): array
{
    $out = fopen('php://memory', 'w+b');
    $err = fopen('php://memory', 'w+b');
    assert($out !== false && $err !== false);
    $status = (new Command(new Verifier))->run(array_values($arguments), $out, $err);
    rewind($out);
    rewind($err);

    return [$status, (string) stream_get_contents($out), (string) stream_get_contents($err)];
}

it('AC19: the list with the bit unset, given under its URL, is not_revoked and the file Trusted', function (): void {
    $report = spec095SfReport(spec095SfSettings()->withStatusLists([SPEC095_SF_URL => spec095SfList('good')]));

    expect($report->result->state->value)->toBe('Trusted')
        ->and(spec095SfCodes($report))->toBe(['cawg.ica.credential.not_revoked', 'cawg.ica.credential_valid', 'cawg.identity.trusted']);
})->group('SPEC-095');

it('AC19: the list with the bit set is revoked and the file Invalid', function (): void {
    $report = spec095SfReport(spec095SfSettings()->withStatusLists([SPEC095_SF_URL => spec095SfList('revoked')]));

    expect($report->result->state->value)->toBe('Invalid')
        ->and(spec095SfCodes($report))->toBe(['cawg.ica.credential.revoked', 'cawg.identity.credential_revoked']);
})->group('SPEC-095');

it('AC19: without a list, or with one under another URL, the status is unavailable and the file Invalid', function (): void {
    expect(spec095SfCodes(spec095SfReport(spec095SfSettings())))->toBe(['cawg.ica.revocation.unavailable', 'cawg.identity.network_traffic_blocked'])   // amendment 27
        ->and(spec095SfCodes(spec095SfReport(spec095SfSettings()->withStatusLists(['https://example.org/status/2' => spec095SfList('good')]))))->toBe(['cawg.ica.revocation.unavailable', 'cawg.identity.network_traffic_blocked']);
})->group('SPEC-095');

it('AC19: withStatusLists() keeps the DID documents, and withDidDocuments() the lists', function (): void {
    $document = '{"id":"did:web:example.org"}';
    $a = spec095SfSettings()->withDidDocuments([$document])->withStatusLists([SPEC095_SF_URL => 'x']);
    $b = spec095SfSettings()->withStatusLists([SPEC095_SF_URL => 'x'])->withDidDocuments([$document]);

    expect($a->didDocuments)->toBe(['did:web:example.org' => $document])
        ->and($a->statusLists)->toBe([SPEC095_SF_URL => 'x'])
        ->and($b->didDocuments)->toBe(['did:web:example.org' => $document])
        ->and($b->statusLists)->toBe([SPEC095_SF_URL => 'x'])
        // an empty map gives none
        ->and($a->withStatusLists([])->statusLists)->toBe([]);
})->group('SPEC-095');

it('AC19: lists of the wrong shape are refused before verification', function (mixed $lists, string $reason): void {
    expect(spec095SfRefusal($lists))->toContain($reason);
})->with([
    'a list, not keyed by URL' => [['x'], 'keyed by'],
    'more than MAX_STATUS_LISTS' => [array_combine(array_map(static fn (int $i): string => SPEC095_SF_URL.'/'.$i, range(0, TrustSettings::MAX_STATUS_LISTS)), array_fill(0, TrustSettings::MAX_STATUS_LISTS + 1, 'x')), 'at most 16'],
    'empty bytes' => [[SPEC095_SF_URL => ''], '1 to 1048576 bytes'],
    'over MAX_STATUS_LIST_BYTES' => [[SPEC095_SF_URL => str_repeat('x', TrustSettings::MAX_STATUS_LIST_BYTES + 1)], '1 to 1048576 bytes'],
    'not bytes' => [[SPEC095_SF_URL => 5], '1 to 1048576 bytes'],
    'a relative URL' => [['status/1' => 'x'], 'not an absolute URL'],
    'a URL with a space' => [['https://example.org/a b' => 'x'], 'not an absolute URL'],
    'a URL with a control character' => [["https://example.org/\x07" => 'x'], 'not an absolute URL'],
    'a URL over 2048 bytes' => [['https://example.org/'.str_repeat('a', 2048) => 'x'], 'not an absolute URL'],
])->group('SPEC-095');

it('AC19: exactly MAX_STATUS_LISTS lists are accepted', function (): void {
    $lists = array_combine(array_map(static fn (int $i): string => SPEC095_SF_URL.'/'.$i, range(1, TrustSettings::MAX_STATUS_LISTS)), array_fill(0, TrustSettings::MAX_STATUS_LISTS, 'x'));

    expect(spec095SfRefusal($lists))->toBe('accepted');
})->group('SPEC-095');

// ---------------------------------------------------------------------------
// The command line

it('AC19: --status-list <url>=<path> on the command line', function (): void {
    $settings = spec095SfPath('ica-listed.settings.json');
    $file = spec095SfPath('ica-status.png');
    [$status, $out, $err] = spec095SfRun('--settings', $settings, '--at', SPEC095_SF_AT, '--status-list', SPEC095_SF_URL.'='.spec095SfPath('ica-status-good.list.cose'), $file);
    $report = json_decode($out, true, 512, JSON_THROW_ON_ERROR);
    assert(is_array($report));

    expect($status)->toBe(0)
        ->and($err)->toBe('')
        ->and($report['validation_state'] ?? null)->toBe('Trusted')
        ->and($out)->toContain('cawg.ica.credential.not_revoked');
    // the = form, a URL holding a = itself (split at the last =), and the revoked list
    expect(spec095SfRun('--settings', $settings, '--at', SPEC095_SF_AT, '--status-list='.SPEC095_SF_URL.'='.spec095SfPath('ica-status-good.list.cose'), $file)[0])->toBe(0)
        ->and(spec095SfRun('--settings', $settings, '--at', SPEC095_SF_AT, '--status-list', SPEC095_SF_URL.'?v=1='.spec095SfPath('ica-status-good.list.cose'), $file)[1])->toContain('cawg.ica.revocation.unavailable')
        ->and(spec095SfRun('--settings', $settings, '--at', SPEC095_SF_AT, '--status-list', SPEC095_SF_URL.'='.spec095SfPath('ica-status-revoked.list.cose'), $file)[1])->toContain('cawg.ica.credential.revoked')
        ->and(spec095SfRun('--settings', $settings, '--at', SPEC095_SF_AT, $file)[0])->toBe(1);
})->group('SPEC-019');

it('AC19: --status-list without --settings, without =, without a path, unreadable or of the wrong shape is exit 2', function (Closure $arguments, string $reason): void {
    /** @var list<string> $list */
    $list = $arguments();
    [$status, $out, $err] = spec095SfRun(...$list);

    expect($status)->toBe(2)
        ->and($out)->toBe('')
        ->and($err)->toContain($reason);
})->with([
    'without --settings' => [static fn (): array => ['--status-list', SPEC095_SF_URL.'='.spec095SfPath('ica-status-good.list.cose'), spec095SfPath('ica-status.png')], 'needs --settings'],
    'without =' => [static fn (): array => ['--settings', spec095SfPath('ica-listed.settings.json'), '--status-list', spec095SfPath('ica-status-good.list.cose'), spec095SfPath('ica-status.png')], '<url>=<path>'],
    'without an argument' => [static fn (): array => ['--settings', spec095SfPath('ica-listed.settings.json'), spec095SfPath('ica-status.png'), '--status-list'], '<url>=<path>'],
    'a missing file' => [static fn (): array => ['--settings', spec095SfPath('ica-listed.settings.json'), '--status-list', SPEC095_SF_URL.'='.spec095SfPath('no-such.list.cose'), spec095SfPath('ica-status.png')], 'cannot read status list'],
    'a relative URL' => [static fn (): array => ['--settings', spec095SfPath('ica-listed.settings.json'), '--status-list', 'status/1='.spec095SfPath('ica-status-good.list.cose'), spec095SfPath('ica-status.png')], '--status-list: a status list URL'],
    'one URL twice' => [static fn (): array => ['--settings', spec095SfPath('ica-listed.settings.json'), '--status-list', SPEC095_SF_URL.'='.spec095SfPath('ica-status-good.list.cose'), '--status-list', SPEC095_SF_URL.'='.spec095SfPath('ica-status-revoked.list.cose'), spec095SfPath('ica-status.png')], 'given twice'],
])->group('SPEC-019');

it('AC19: --help names --status-list', function (): void {
    expect(spec095SfRun('--help')[1])->toContain('--status-list <url>=<path>');
})->group('SPEC-019');
