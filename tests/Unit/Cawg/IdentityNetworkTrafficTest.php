<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Cawg\BitstringStatusList;
use Provemark\C2paVerifier\Report\ValidationStatus;
use Provemark\C2paVerifier\Tests\Support\Corpus;
use Provemark\C2paVerifier\Trust\TrustSettings;
use Provemark\C2paVerifier\Verifier\VerificationReport;
use Provemark\C2paVerifier\Verifier\Verifier;

/*
 * SPEC-095 amendment 27 (step 674): cawg.identity.network_traffic_blocked (CAWG 1.4 §7.2: "can only be validated by
 * downloading related materials from the Internet. The validator has been configured to prohibit some required
 * traffic") is issued beside the code that says what was missing, when a did:web document or a status list the
 * credential needs was not given: this verifier never fetches. Both are failures already; no state moves.
 */

/** @param  (Closure(TrustSettings): TrustSettings)|null  $with */
function spec095NetReport(string $file, ?Closure $with = null): VerificationReport
{
    $settings = TrustSettings::fromJson((string) file_get_contents(Corpus::fixtures().'/ica/ica-listed.settings.json'));
    $stream = fopen(Corpus::fixtures().'/ica/'.$file, 'rb');
    assert($stream !== false);

    return (new Verifier)->verify($stream, $with === null ? $settings : $with($settings), new DateTimeImmutable('2030-01-01T00:00:00Z'));
}

/** @return list<string> */
function spec095NetCodes(VerificationReport $report): array
{
    return array_values(array_map(static fn (ValidationStatus $s): string => $s->code->value, array_filter($report->result->statuses, static fn (ValidationStatus $s): bool => str_starts_with($s->code->value, 'cawg.'))));
}

it('AC5 (amendment 27): a did:web document not given is network traffic blocked, beside did.unavailable', function (): void {
    $codes = spec095NetCodes(spec095NetReport('ica-did-web.png'));

    expect($codes)->toContain('cawg.ica.did_unavailable')
        ->and($codes)->toContain('cawg.identity.network_traffic_blocked');
})->group('SPEC-095');

it('AC5 (amendment 27): the did:web document given, nothing is blocked (the control)', function (): void {
    $codes = spec095NetCodes(spec095NetReport('ica-did-web.png', static fn (TrustSettings $s): TrustSettings => $s->withDidDocuments([(string) file_get_contents(Corpus::fixtures().'/ica/ica-did-web.did.json')])));

    expect($codes)->not->toContain('cawg.identity.network_traffic_blocked')
        ->and($codes)->toContain('cawg.ica.credential_valid');
})->group('SPEC-095');

it('AC17 (amendment 27): a status list not given is network traffic blocked, beside revocation.unavailable', function (): void {
    $codes = spec095NetCodes(spec095NetReport('ica-status.png'));

    expect($codes)->toContain('cawg.ica.revocation.unavailable')
        ->and($codes)->toContain('cawg.identity.network_traffic_blocked');
})->group('SPEC-095');

it('AC18 (amendment 27): the status list given, nothing is blocked (the control)', function (): void {
    $codes = spec095NetCodes(spec095NetReport('ica-status.png', static fn (TrustSettings $s): TrustSettings => $s->withStatusLists(['https://example.org/status/1' => (string) file_get_contents(Corpus::fixtures().'/ica/ica-status-good.list.cose')])));

    expect($codes)->not->toContain('cawg.identity.network_traffic_blocked')
        ->and($codes)->toContain('cawg.ica.credential.not_revoked');
})->group('SPEC-095');

it('AC18 (amendment 27): a given list that does not do is unavailable, not blocked: no download would help', function (): void {
    $codes = spec095NetCodes(spec095NetReport('ica-status.png', static fn (TrustSettings $s): TrustSettings => $s->withStatusLists(['https://example.org/status/1' => 'not a list'])));

    expect($codes)->toContain('cawg.ica.revocation.unavailable')
        ->and($codes)->not->toContain('cawg.identity.network_traffic_blocked');
})->group('SPEC-095');

it('AC17 (amendment 27): an entry whose index does not do is not blocked, though no list was given', function (): void {
    // the list check itself: an entry whose statusListIndex is no number, for a list not given
    $check = new BitstringStatusList;
    $entry = (object) ['type' => 'BitstringStatusListEntry', 'statusPurpose' => 'revocation', 'statusListIndex' => 'x', 'statusListCredential' => 'https://example.org/status/1'];
    [$code, $why] = $check->status($entry, [], 'did:jwk:x', [], 0);

    expect($code->value)->toBe('cawg.ica.revocation.unavailable')
        ->and(str_starts_with($why, BitstringStatusList::NOT_GIVEN))->toBeFalse();
})->group('SPEC-095');
