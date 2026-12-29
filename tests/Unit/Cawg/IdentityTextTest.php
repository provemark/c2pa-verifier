<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Report\StatusCode;
use Provemark\C2paVerifier\Report\ValidationStatus;
use Provemark\C2paVerifier\Tests\Support\Corpus;
use Provemark\C2paVerifier\Trust\TrustSettings;
use Provemark\C2paVerifier\Verifier\IdentityReports;
use Provemark\C2paVerifier\Verifier\Verifier;

/*
 * SPEC-095 amendment 35 (step 687): the explanations of the CAWG identity checks quote what the file carries: a
 * certificate's name, a DID, a URL. Text from the file is untrusted (SPEC-043), and an explanation reaches callers
 * who print it themselves, so control characters (C0, DEL, C1) and the bidirectional overrides become `?` there.
 * The report's data (IdentityReport::$commonName and the rest) stays as the file holds it.
 */

/** x509-es256.png with the leaf's common name "Named Actor" overwritten, at the same length, by terminal escapes */
function spec095EscapedFile(): string
{
    $png = (string) file_get_contents(Corpus::fixtures().'/x509/x509-es256.png');
    $png = str_replace('Named Actor', "\x1b]0;pw\x07\x1b[2J", $png);
    $out = substr($png, 0, 8);
    for ($at = 8; $at < strlen($png);) {
        $length = unpack('N', substr($png, $at, 4));
        assert(is_array($length) && is_int($length[1]));
        $chunk = substr($png, $at + 4, 4 + $length[1]);
        $out .= pack('N', $length[1]).$chunk.pack('N', crc32($chunk));
        $at += 12 + $length[1];
    }

    return $out;
}

it('amendment 35: no control character from the file reaches an explanation of the identity checks; the data keeps it', function (): void {
    $stream = fopen('php://memory', 'w+b');
    assert($stream !== false);
    fwrite($stream, spec095EscapedFile());
    rewind($stream);
    $report = (new Verifier)->verify($stream, TrustSettings::fromJson((string) file_get_contents(Corpus::fixtures().'/x509/x509-cawg.settings.json')), new DateTimeImmutable('2040-01-01T00:00:00Z'));
    $cawg = array_values(array_filter($report->result->statuses, static fn (ValidationStatus $s): bool => str_starts_with($s->code->value, 'cawg.')));
    $text = implode("\n", array_map(static fn (ValidationStatus $s): string => $s->explanation, $cawg));

    expect($cawg)->not->toBe([])
        ->and($text)->toContain('?]0;pw??[2J')
        ->and(preg_match('/[\x00-\x09\x0B-\x1F\x7F]/', $text))->toBe(0)
        ->and($report->identities()[0]->commonName ?? '')->toContain("\x1b]0;pw\x07");
})->group('SPEC-095');

it('amendment 36: an explanation of the identity checks is at most 4,096 bytes, cut on a character, its length named', function (): void {
    $long = new ValidationStatus(StatusCode::CawgIcaUntrustedIssuer, 'u', 'the issuer did:web:'.str_repeat('é', 30_000).' is not listed');
    $shown = IdentityReports::shown($long);
    $short = new ValidationStatus(StatusCode::CawgIcaUntrustedIssuer, 'u', str_repeat('a', 4096));

    expect(strlen($shown->explanation))->toBeLessThanOrEqual(4096)
        ->and(mb_check_encoding($shown->explanation, 'UTF-8'))->toBeTrue()
        ->and($shown->explanation)->toStartWith('the issuer did:web:é')
        ->and($shown->explanation)->toContain('60,033 bytes')
        ->and(IdentityReports::shown($short))->toBe($short);
})->group('SPEC-095');
