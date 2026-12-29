<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Cawg\IcaCredentialCheck;
use Provemark\C2paVerifier\Cbor\CborBytes;
use Provemark\C2paVerifier\Cbor\CborDecoder;
use Provemark\C2paVerifier\Cbor\CborTag;
use Provemark\C2paVerifier\Container\PngManifestStoreExtractor;
use Provemark\C2paVerifier\Jumbf\JumbfParser;
use Provemark\C2paVerifier\Manifest\ManifestStore;
use Provemark\C2paVerifier\Report\StatusCode;
use Provemark\C2paVerifier\Report\ValidationStatus;
use Provemark\C2paVerifier\Tests\Support\Corpus;
use Provemark\C2paVerifier\Trust\TrustSettings;
use Provemark\C2paVerifier\Verifier\VerificationReport;
use Provemark\C2paVerifier\Verifier\Verifier;

/*
 * SPEC-095 AC16 (amendment 13, step 651): the identity claims aggregation credential's own time stamp (CAWG
 * Identity Assertion 1.4 §8.1.5.2.5). One sigTst2 token over the COSE_Sign1's signature, from a TSA under a "tsa"
 * anchor, is cawg.ica.time_stamp.validated and its time is compared with validFrom and validUntil (§8.1.5.2.6);
 * anything else is cawg.ica.time_stamp.invalid, a failure, its time used nowhere: a TSA that is not trusted too
 * (strict, where c2pa-rs trusts any TSA). A v1 sigTst is ignored. Files made at run time by
 * bin/make-ica-variants.php; c2patool 0.29.1's answers under tests/Fixtures/c2patool/ica/.
 */

/** Inside every certificate's validity, and a day or more after any file's making */
const SPEC095_TST_AT = '2030-01-01T00:00:00Z';

function spec095TstReport(string $file, string $settings): VerificationReport
{
    $stream = fopen(Corpus::fixtures().'/ica/'.$file, 'rb');
    assert($stream !== false);

    return (new Verifier)->verify(
        $stream,
        TrustSettings::fromJson((string) file_get_contents(Corpus::fixtures()."/ica/ica-{$settings}.settings.json")),
        new DateTimeImmutable(SPEC095_TST_AT),
    );
}

/**
 * @param  list<ValidationStatus>  $statuses
 * @return list<string> the cawg.* codes and general.error, sorted
 */
function spec095TstCodes(array $statuses): array
{
    $codes = [];
    foreach ($statuses as $status) {
        if (str_starts_with($status->code->value, 'cawg.') || $status->code === StatusCode::GeneralError) {
            $codes[] = $status->code->value;
        }
    }
    sort($codes);

    return $codes;
}

/** @param list<ValidationStatus> $statuses */
function spec095TstExplanation(array $statuses, StatusCode $code): string
{
    foreach ($statuses as $status) {
        if ($status->code === $code) {
            return $status->explanation;
        }
    }

    return '';
}

it('AC16: a sound time stamp from a TSA under a "tsa" anchor is time_stamp.validated, the file Trusted', function (): void {
    $report = spec095TstReport('ica-tst.png', 'listed-tsa');

    expect($report->result->state->value)->toBe('Trusted')
        ->and(spec095TstCodes($report->result->statuses))->toBe(['cawg.ica.credential_valid', 'cawg.ica.time_stamp.validated', 'cawg.identity.trusted'])
        ->and(implode(' ', array_map(static fn (ValidationStatus $s): string => (string) $s->url, array_filter($report->result->statuses, static fn (ValidationStatus $s): bool => $s->code === StatusCode::CawgIcaTimeStampValidated))))->toEndWith('/c2pa.assertions/cawg.identity');
})->group('SPEC-095');

it('AC16 (amendment 13, point 1): the same time stamp with no "tsa" anchor is invalid, a failure, the file Invalid, as c2patool does not', function (): void {
    $report = spec095TstReport('ica-tst.png', 'listed');

    expect($report->result->state->value)->toBe('Invalid')
        ->and(spec095TstCodes($report->result->statuses))->toBe(['cawg.ica.time_stamp.invalid'])
        ->and(spec095TstExplanation($report->result->statuses, StatusCode::CawgIcaTimeStampInvalid))->toContain('not used')->toContain('§8.1.5.2.5')->toContain('trust');
    // c2patool 0.29.1 trusts any TSA here (a pass-through trust policy in c2pa-rs)
    $oracle = (string) file_get_contents(Corpus::fixtures().'/c2patool/ica/ica-tst.png--ica-listed--0.29.1.json');
    expect($oracle)->toContain('cawg.ica.time_stamp.validated')->toContain('"validation_state": "Trusted"');
})->group('SPEC-095');

it('AC16: an imprint over other bytes, and two tokens, are invalid, the file Invalid, as c2patool names them', function (string $file, string $why): void {
    $report = spec095TstReport($file, 'listed-tsa');

    expect($report->result->state->value)->toBe('Invalid')
        ->and(spec095TstCodes($report->result->statuses))->toBe(['cawg.ica.time_stamp.invalid'])
        ->and(spec095TstExplanation($report->result->statuses, StatusCode::CawgIcaTimeStampInvalid))->toContain($why)
        ->and((string) file_get_contents(Corpus::fixtures()."/c2patool/ica/{$file}--ica-listed-tsa--0.29.1.json"))->toContain('cawg.ica.time_stamp.invalid');
})->with([
    ['ica-tst-imprint.png', 'imprint'],
    ['ica-tst-two.png', '2 tokens'],
])->group('SPEC-095');

it('AC16: a v1 sigTst is ignored, without a code, where c2patool calls it invalid', function (): void {
    $report = spec095TstReport('ica-tst-v1.png', 'listed-tsa');

    expect($report->result->state->value)->toBe('Trusted')
        ->and(spec095TstCodes($report->result->statuses))->toBe(['cawg.ica.credential_valid', 'cawg.identity.trusted'])
        ->and((string) file_get_contents(Corpus::fixtures().'/c2patool/ica/ica-tst-v1.png--ica-listed-tsa--0.29.1.json'))->toContain('cawg.ica.time_stamp.invalid');
})->group('SPEC-095');

it('AC16: a validated time stamp is compared with validFrom (§8.1.5.2.6), one that is not is used nowhere', function (): void {
    $trusted = spec095TstReport('ica-tst-before.png', 'listed-tsa');
    $untrusted = spec095TstReport('ica-tst-before.png', 'listed');

    expect(spec095TstCodes($trusted->result->statuses))->toBe(['cawg.ica.time_stamp.validated', 'cawg.ica.valid_from.invalid'])
        ->and(spec095TstExplanation($trusted->result->statuses, StatusCode::CawgIcaValidFromInvalid))->toContain('time stamp')
        ->and(spec095TstCodes($untrusted->result->statuses))->toBe(['cawg.ica.time_stamp.invalid']);
})->group('SPEC-095');

it('AC8 (amendment 13): a sigTst2 is no longer refused; c2pa-rs\'s images get the time-stamp code instead', function (string $image): void {
    $stream = fopen(Corpus::fixtures().'/cawg-identity/claim_aggregation/ica_validation/'.$image, 'rb');
    assert($stream !== false);
    $statuses = (new Verifier)->verify($stream)->result->statuses;

    expect(spec095TstCodes($statuses))->not->toContain('general.error')
        ->and(spec095TstCodes($statuses))->toContain('cawg.ica.time_stamp.invalid')
        ->and(implode(' ', array_map(static fn (ValidationStatus $s): string => $s->explanation, $statuses)))->not->toContain('sigTst2 time-stamp in its COSE unprotected header');
})->with(['valid_time_stamp.jpg', 'invalid_time_stamp.jpg', 'valid_from_after_time_stamp.jpg'])->group('SPEC-095');

it('AC16 (amendment 39): with a sigTst2 in both headers the protected one is ignored; the unprotected one, over the changed header, is invalid', function (): void {
    $stream = fopen(Corpus::fixtures().'/ica/ica-tst.png', 'rb');
    assert($stream !== false);
    $extracted = (new PngManifestStoreExtractor)->extract($stream);
    assert($extracted !== null);
    $manifest = ManifestStore::fromTree((new JumbfParser)->parse($extracted->bytes))->active;
    $data = $manifest->assertions['cawg.identity']->data;
    assert(is_array($data) && $data['signature'] instanceof CborBytes);
    $cose = (new CborDecoder)->decode($data['signature']->bytes);
    assert($cose instanceof CborTag && is_array($cose->value));
    [$protected, $unprotected, $payload, $signature] = $cose->value;
    assert($protected instanceof CborBytes && $payload instanceof CborBytes && $signature instanceof CborBytes);
    // the protected map {1: alg, 3: "application/vc"} with one more entry, "sigTst2": {} (its signature now broken)
    $head = ord($protected->bytes[0]);
    assert($head >= 0xA0 && $head < 0xB7);   // a map of fewer than 23 entries
    $bstr = static fn (string $b): string => (strlen($b) < 24 ? chr(0x40 | strlen($b)) : (strlen($b) < 256 ? "\x58".chr(strlen($b)) : "\x59".pack('n', strlen($b)))).$b;
    $twice = "\xd2\x84".$bstr(pack('C', $head + 1).substr($protected->bytes, 1)."\x67sigTst2\xa0")
        .substr($data['signature']->bytes, 2 + strlen($bstr($protected->bytes)), -(strlen($bstr($payload->bytes)) + strlen($bstr($signature->bytes))))
        .$bstr($payload->bytes).$bstr($signature->bytes);
    expect($unprotected)->toHaveKey('sigTst2');

    $statuses = (new IcaCredentialCheck)->check('u', 'cawg.identity', IcaCredentialCheck::credentialOf($data)[0] ?? null, $twice, (new DateTimeImmutable(SPEC095_TST_AT))->getTimestamp(), settings: TrustSettings::fromJson((string) file_get_contents(Corpus::fixtures().'/ica/ica-listed-tsa.settings.json')));

    expect(spec095TstCodes($statuses))->toContain('cawg.ica.time_stamp.invalid')
        ->and(spec095TstCodes($statuses))->not->toContain('cawg.ica.time_stamp.validated')
        ->and(spec095TstExplanation($statuses, StatusCode::CawgIcaTimeStampInvalid))->toContain('imprint does not match');
})->group('SPEC-095');
