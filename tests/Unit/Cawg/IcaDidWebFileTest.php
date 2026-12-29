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
 * SPEC-095 AC4, AC5, AC9 and amendment 8, SPEC-031 amendment 8, SPEC-019 amendment 5 (step 631): a did:web DID
 * document the caller gives, through TrustSettings::withDidDocuments() and --did-document. The file and its
 * document are made by bin/make-ica-variants.php; the issuer is did:web:example.org (RFC 2606), so nothing
 * real can be fetched for it, and nothing is.
 */

const SPEC095_FILE_DIR = 'ica/';

function spec095FilePath(string $name): string
{
    return Corpus::fixtures().'/'.SPEC095_FILE_DIR.$name;
}

function spec095FileSettings(): TrustSettings
{
    return TrustSettings::fromJson((string) file_get_contents(spec095FilePath('ica-listed.settings.json')));
}

function spec095FileDocument(): string
{
    return (string) file_get_contents(spec095FilePath('ica-did-web.did.json'));
}

function spec095FileReport(TrustSettings $settings): VerificationReport
{
    $stream = fopen(spec095FilePath('ica-did-web.png'), 'rb');
    assert($stream !== false);

    return (new Verifier)->verify($stream, $settings);
}

/** @return list<string> */
function spec095FileFailures(VerificationReport $report): array
{
    return array_values(array_map(static fn (ValidationStatus $s): string => $s->code->value, array_filter($report->result->statuses, static fn (ValidationStatus $s): bool => $s->code->isFailure())));
}

/** @return list<string> */
function spec095FileCodes(VerificationReport $report): array
{
    return array_map(static fn (ValidationStatus $s): string => $s->code->value, $report->result->statuses);
}

function spec095FileRefusal(mixed $documents): string
{
    try {
        assert(is_array($documents));
        spec095FileSettings()->withDidDocuments($documents);
    } catch (TrustException $e) {
        return $e->getMessage();
    }

    return 'accepted';
}

/** @return array{int, string, string} exit status, stdout, stderr */
function spec095FileRun(string ...$arguments): array
{
    $out = fopen('php://memory', 'w+b');
    $err = fopen('php://memory', 'w+b');
    assert($out !== false && $err !== false);
    $status = (new Command(new Verifier))->run(array_values($arguments), $out, $err);
    rewind($out);
    rewind($err);

    return [$status, (string) stream_get_contents($out), (string) stream_get_contents($err)];
}

// ---------------------------------------------------------------------------
// The API

it('AC4: a did:web credential with its document given and its issuer listed is credential_valid, the file Trusted', function (): void {
    $report = spec095FileReport(spec095FileSettings()->withDidDocuments([spec095FileDocument()]));

    expect($report->result->state->value)->toBe('Trusted')
        ->and(spec095FileCodes($report))->toContain('cawg.ica.credential_valid')
        ->and(spec095FileFailures($report))->toBe([]);
})->group('SPEC-095');

it('AC5: the same file without its document is did_unavailable and Invalid; a document of another DID does not stand in', function (): void {
    $other = str_replace('did:web:example.org', 'did:web:example.com', spec095FileDocument());

    foreach ([spec095FileSettings(), spec095FileSettings()->withDidDocuments([$other])] as $settings) {
        $report = spec095FileReport($settings);
        expect($report->result->state->value)->toBe('Invalid')
            ->and(spec095FileFailures($report))->toBe(['cawg.ica.did_unavailable', 'cawg.identity.network_traffic_blocked', 'cawg.ica.untrusted_issuer']);   // amendments 27 and 43
    }
})->group('SPEC-095');

it('amendment 8: withDidDocuments() keeps the rest of the settings, and replaces the documents it held', function (): void {
    $settings = spec095FileSettings();
    $with = $settings->withDidDocuments([spec095FileDocument()]);
    $again = $with->withDidDocuments([]);

    expect($settings->didDocuments)->toBe([])
        ->and(array_keys($with->didDocuments))->toBe(['did:web:example.org'])
        ->and($with->anchorSets)->toBe($settings->anchorSets)
        ->and($with->trustAnchors)->toBe($settings->trustAnchors)
        ->and($with->trustConfig)->toBe($settings->trustConfig)
        ->and($with->allowedList)->toBe($settings->allowedList)
        ->and($with->verifyTrust)->toBe($settings->verifyTrust)
        ->and($again->didDocuments)->toBe([])
        ->and(spec095FileReport($again)->result->state->value)->toBe('Invalid');

    // an allowed list, EKUs and verify_trust false are kept too (SPEC-031)
    $root = TrustSettings::certificatesFromPem((string) file_get_contents(spec095FilePath('ica-root.pem')), 'ica-root.pem', 4);
    $allowed = new TrustSettings($root, $root, ['1.3.6.1.5.5.7.3.36'], false, $settings->anchorSets);
    $allowedWith = $allowed->withDidDocuments([spec095FileDocument()]);
    expect($allowed->allowedList)->not->toBe([])
        ->and($allowedWith->allowedList)->toBe($allowed->allowedList)
        ->and($allowedWith->trustAnchors)->toBe($allowed->trustAnchors)
        ->and($allowedWith->trustConfig)->toBe(['1.3.6.1.5.5.7.3.36'])
        ->and($allowedWith->verifyTrust)->toBeFalse();
})->group('SPEC-095', 'SPEC-031');

it('AC9: documents of the wrong shape refuse the settings, before any file is read', function (mixed $documents, string $reason): void {
    expect(spec095FileRefusal($documents))->toContain($reason);
})->with([
    'more than sixteen' => [array_fill(0, TrustSettings::MAX_DID_DOCUMENTS + 1, '{"id":"did:web:example.org"}'), 'at most 16'],
    'keyed, not a list' => [['a' => '{"id":"did:web:example.org"}'], 'not a list'],
    'not text' => [[42], 'not text'],
    'empty' => [[''], 'not text'],
    'over the bound' => [['{"id":"did:web:example.org","x":"'.str_repeat('x', TrustSettings::MAX_DID_DOCUMENT_BYTES).'"}'], 'not text of 1 to 65536 bytes'],
    'not JSON' => [['{"id":'], 'not JSON'],
    'a JSON list' => [['["did:web:example.org"]'], 'whose id is a did:web'],
    'no id' => [['{"assertionMethod":[]}'], 'whose id is a did:web'],
    'a did:jwk' => [['{"id":"did:jwk:eyJrdHkiOiJPS1AifQ"}'], 'needs no document'],
    'one id twice' => [['{"id":"did:web:example.org"}', '{"id":"did:web:example.org"}'], 'share the id'],
])->group('SPEC-095', 'SPEC-031');

// ---------------------------------------------------------------------------
// The command line

it('AC16: a DID document on the command line', function (): void {
    $settings = spec095FilePath('ica-listed.settings.json');
    $file = spec095FilePath('ica-did-web.png');
    [$status, $out, $err] = spec095FileRun('--settings', $settings, '--did-document', spec095FilePath('ica-did-web.did.json'), $file);
    $report = json_decode($out, true, 512, JSON_THROW_ON_ERROR);
    assert(is_array($report));

    expect($status)->toBe(0)
        ->and($err)->toBe('')
        ->and($report['validation_state'] ?? null)->toBe('Trusted')
        ->and($out)->toContain('cawg.ica.credential_valid');
    // the same with the = form, and without the document: Invalid, exit 1
    expect(spec095FileRun('--settings', $settings, '--did-document='.spec095FilePath('ica-did-web.did.json'), $file)[0])->toBe(0)
        ->and(spec095FileRun('--settings', $settings, $file)[0])->toBe(1);
})->group('SPEC-019');

it('AC16: --did-document without --settings, without a path, over the bound, unreadable or of the wrong shape is exit 2', function (Closure $arguments, string $reason): void {
    /** @var list<string> $list */
    $list = $arguments();
    [$status, $out, $err] = spec095FileRun(...$list);

    expect($status)->toBe(2)
        ->and($out)->toBe('')
        ->and($err)->toContain($reason);
})->with([
    'without --settings' => [static fn (): array => ['--did-document', spec095FilePath('ica-did-web.did.json'), spec095FilePath('ica-did-web.png')], 'needs --settings'],
    'without a path' => [static fn (): array => ['--settings', spec095FilePath('ica-listed.settings.json'), spec095FilePath('ica-did-web.png'), '--did-document'], 'needs a path'],
    'over the bound' => [static fn (): array => ['--settings', spec095FilePath('ica-listed.settings.json'), '--did-document', spec095FilePath('ica-es256.jpg'), spec095FilePath('ica-did-web.png')], 'over the 65536'],
    'a missing file' => [static fn (): array => ['--settings', spec095FilePath('ica-listed.settings.json'), '--did-document', spec095FilePath('no-such.did.json'), spec095FilePath('ica-did-web.png')], 'cannot read DID document'],
    'not JSON' => [static fn (): array => ['--settings', spec095FilePath('ica-listed.settings.json'), '--did-document', spec095FilePath('ica-root.pem'), spec095FilePath('ica-did-web.png')], '--did-document: DID document 0 is not JSON'],
])->group('SPEC-019');

it('AC16: --help names --did-document', function (): void {
    expect(spec095FileRun('--help')[1])->toContain('--did-document <path>');
})->group('SPEC-019');
