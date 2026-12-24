<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Report\StatusCode;
use Provemark\C2paVerifier\Report\ValidationState;
use Provemark\C2paVerifier\Report\ValidationStatus;
use Provemark\C2paVerifier\Tests\Support\Corpus;
use Provemark\C2paVerifier\Trust\TrustSettings;
use Provemark\C2paVerifier\Verifier\VerificationReport;
use Provemark\C2paVerifier\Verifier\Verifier;

/*
 * SPEC-096 (step 644): files whose identity assertion is a cawg.x509.cose credential, written by c2patool 0.29.1
 * itself (its cawg_x509_signer setting) with two throw-away hierarchies, none of their keys kept: one for the C2PA
 * signer, one for the named actor (EKU id-kp-documentSigning). Made by bin/make-x509-identity-variants.php;
 * c2patool's answers are under tests/Fixtures/c2patool/x509/. This step only makes them: the verifier still refuses
 * every cawg.x509.cose assertion (SPEC-095 AC8), and the later steps of SPEC-096 move that.
 */

const SPEC096_FILES = ['x509-es256.png', 'x509-es256.jpg', 'x509-ed25519.png'];

/**
 * c2patool 0.29.1's state and cawg.* codes on the active manifest, as "kind code".
 *
 * @return array{0: string, 1: list<string>}
 */
function spec096FixtureOracle(string $file, string $settings): array
{
    $oracle = json_decode((string) file_get_contents(Corpus::fixtures()."/c2patool/x509/{$file}--x509-{$settings}--0.29.1.json"), true, 64, JSON_THROW_ON_ERROR);
    assert(is_array($oracle) && is_string($oracle['validation_state'] ?? null) && is_array($oracle['validation_results'] ?? null));
    $active = $oracle['validation_results']['activeManifest'] ?? null;
    assert(is_array($active));
    $codes = [];
    foreach (['success', 'failure', 'informational'] as $kind) {
        foreach ((array) ($active[$kind] ?? []) as $entry) {
            assert(is_array($entry) && is_string($entry['code']));
            if (str_starts_with($entry['code'], 'cawg.')) {
                $codes[] = $kind.' '.$entry['code'];
            }
        }
    }
    sort($codes);

    return [$oracle['validation_state'], $codes];
}

function spec096FixtureReport(string $file, string $settings): VerificationReport
{
    $stream = fopen(Corpus::fixtures().'/x509/'.$file, 'rb');
    assert($stream !== false);

    return (new Verifier)->verify($stream, TrustSettings::fromJson((string) file_get_contents(Corpus::fixtures()."/x509/x509-{$settings}.settings.json")));
}

it('c2patool calls each file Trusted under the "cawg" anchor, with a validated, trusted X.509 identity', function (string $file): void {
    expect(spec096FixtureOracle($file, 'cawg'))->toBe(['Trusted', [
        'success cawg.identity.well-formed',
        'success cawg.x509.credential.trusted',
        'success cawg.x509.signature.validated',
    ]]);
})->with(SPEC096_FILES)->group('SPEC-096');

it('c2patool calls each file Valid without it: the X.509 credential untrusted, the identity well-formed', function (string $file): void {
    expect(spec096FixtureOracle($file, 'none'))->toBe(['Valid', [
        'failure cawg.x509.credential.untrusted',
        'success cawg.identity.well-formed',
        'success cawg.x509.signature.validated',
    ]]);
})->with(SPEC096_FILES)->group('SPEC-096');

it('this verifier still refuses each, naming the sig_type, under both settings, without trust or outcome codes (SPEC-095 AC8, until SPEC-096 is built)', function (string $file): void {
    foreach (['cawg', 'none'] as $settings) {
        $report = spec096FixtureReport($file, $settings);
        $refusals = array_values(array_filter($report->result->statuses, static fn (ValidationStatus $s): bool => $s->code === StatusCode::GeneralError));

        expect($report->result->state)->toBe(ValidationState::Invalid)
            ->and($refusals)->not->toBe([])
            ->and($refusals[0]->explanation)->toContain('cawg.x509.cose')
            // step 645 checks the signature (X509SignatureTest); trust and the outcome are not issued yet
            ->and(array_filter($report->result->statuses, static fn (ValidationStatus $s): bool => str_starts_with($s->code->value, 'cawg.x509.credential.') || str_starts_with($s->code->value, 'cawg.identity.trusted') || str_starts_with($s->code->value, 'cawg.identity.well-formed')))->toBe([]);
    }
})->with(SPEC096_FILES)->group('SPEC-096');

it('the two settings differ only in the "cawg" entry, whose anchor is not the C2PA one', function (): void {
    $none = json_decode((string) file_get_contents(Corpus::fixtures().'/x509/x509-none.settings.json'), true, 64, JSON_THROW_ON_ERROR);
    $cawg = json_decode((string) file_get_contents(Corpus::fixtures().'/x509/x509-cawg.settings.json'), true, 64, JSON_THROW_ON_ERROR);
    assert(is_array($none) && is_array($cawg) && is_array($cawg['trust'] ?? null) && is_array($cawg['trust']['anchors'] ?? null));
    $entry = $cawg['trust']['anchors'][0] ?? null;
    assert(is_array($entry) && is_string($entry['trust_anchors'] ?? null) && is_array($none['trust'] ?? null) && is_string($none['trust']['trust_anchors'] ?? null));
    $withoutEntry = $cawg;
    unset($withoutEntry['trust']['anchors']);

    expect($withoutEntry)->toBe($none)
        ->and($entry['trust_kind'] ?? null)->toBe('cawg')
        ->and($entry['trust_anchors'])->toContain('BEGIN CERTIFICATE')
        ->and($entry['trust_anchors'])->not->toBe($none['trust']['trust_anchors']);
})->group('SPEC-096');

it('no private key is kept beside the files', function (): void {
    foreach (glob(Corpus::fixtures().'/x509/*') ?: [] as $path) {
        expect((string) file_get_contents($path))->not->toContain('PRIVATE KEY');
    }
    expect(glob(Corpus::fixtures().'/x509/*') ?: [])->not->toBe([]);
})->group('SPEC-096');
