<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Cawg\IcaCredentialCheck;

/*
 * SPEC-095 amendment 45 (step 704): a data model 1.1 credential's issuanceDate and expirationDate are XML Schema 1.1
 * dateTime values (VC 1.1 §4.6, §4.8; XML Schema 1.1 §3.3.7): the time zone optional, an offset from -14:00 to
 * +14:00, 24:00:00 for the end of a day, no leap second. A value without a zone is read at the instant least in the
 * credential's favour: the latest for issuanceDate (bias +1), the earliest for expirationDate (bias -1).
 */

/** The Unix time of a UTC date-time. */
function spec095XmlUtc(string $utc): int
{
    return (new DateTimeImmutable($utc))->getTimestamp();
}

it('amendment 45: a value with a zone is that instant, either way', function (string $value, string $utc): void {
    expect(IcaCredentialCheck::xmlDateTime($value, 1))->toBe(spec095XmlUtc($utc))
        ->and(IcaCredentialCheck::xmlDateTime($value, -1))->toBe(spec095XmlUtc($utc));
})->with([
    ['2025-01-01T12:00:00Z', '2025-01-01T12:00:00Z'],
    ['2025-01-01T12:00:00+14:00', '2024-12-31T22:00:00Z'],
    ['2025-01-01T12:00:00-14:00', '2025-01-02T02:00:00Z'],
    ['2025-01-01T12:00:00-00:00', '2025-01-01T12:00:00Z'],
    'the end of a day' => ['2024-12-31T24:00:00Z', '2025-01-01T00:00:00Z'],
])->group('SPEC-095');

it('amendment 45: a value without a zone is read 14 hours later for issuanceDate, 14 hours earlier for expirationDate', function (): void {
    expect(IcaCredentialCheck::xmlDateTime('2025-01-01T12:00:00', 1))->toBe(spec095XmlUtc('2025-01-02T02:00:00Z'))
        ->and(IcaCredentialCheck::xmlDateTime('2025-01-01T12:00:00', -1))->toBe(spec095XmlUtc('2024-12-31T22:00:00Z'))
        ->and(IcaCredentialCheck::xmlDateTime('2024-12-31T24:00:00', -1))->toBe(spec095XmlUtc('2024-12-31T10:00:00Z'));
})->group('SPEC-095');

it('amendment 45: a fraction of a second moves issuanceDate to the next second', function (): void {
    expect(IcaCredentialCheck::xmlDateTime('2025-01-01T12:00:00.25Z', 1))->toBe(spec095XmlUtc('2025-01-01T12:00:01Z'))
        ->and(IcaCredentialCheck::xmlDateTime('2025-01-01T12:00:00.25Z', -1))->toBe(spec095XmlUtc('2025-01-01T12:00:00Z'))
        ->and(IcaCredentialCheck::xmlDateTime('2025-01-01T12:00:00.000Z', 1))->toBe(spec095XmlUtc('2025-01-01T12:00:00Z'));
})->group('SPEC-095');

it('amendment 45: anything else is no XML Schema dateTime', function (mixed $value): void {
    expect(IcaCredentialCheck::xmlDateTime($value, 1))->toBeNull()
        ->and(IcaCredentialCheck::xmlDateTime($value, -1))->toBeNull();
})->with([
    'a date only' => ['2025-01-01'],
    'a lower-case t' => ['2025-01-01t12:00:00Z'],
    'a lower-case z' => ['2025-01-01T12:00:00z'],
    'an offset past 14:00' => ['2025-01-01T12:00:00+14:01'],
    'an offset of 15 hours' => ['2025-01-01T12:00:00-15:00'],
    'a leap second' => ['2016-12-31T23:59:60Z'],
    '24:00 with minutes' => ['2025-01-01T24:00:01Z'],
    'hour 25' => ['2025-01-01T25:00:00Z'],
    'no seconds' => ['2025-01-01T12:00Z'],
    'February 30' => ['2025-02-30T12:00:00Z'],
    'year 0000' => ['0000-01-01T00:00:00Z'],
    'a negative year' => ['-2025-01-01T00:00:00Z'],
    'a five-digit year' => ['12025-01-01T00:00:00Z'],
    'a trailing space' => ['2025-01-01T12:00:00Z '],
    'a number' => [1735732800],
])->group('SPEC-095');

it('amendment 46: a year below 100 is that year, not PHP\'s two-digit reading of it', function (string $value): void {
    expect(IcaCredentialCheck::xmlDateTime($value, 1))->toBe(spec095XmlUtc($value))
        ->and(IcaCredentialCheck::xmlDateTime($value, -1))->toBe(spec095XmlUtc($value));
})->with([
    'year 0001' => ['0001-01-01T00:00:00Z'],
    'year 0050' => ['0050-12-31T23:59:59Z'],
    'year 0069' => ['0069-12-31T23:59:59Z'],
    'year 0099' => ['0099-12-31T23:59:59Z'],
    'year 0100' => ['0100-01-01T00:00:00Z'],
    'the end of a day in 0050' => ['0050-12-31T24:00:00Z'],
])->group('SPEC-095');
