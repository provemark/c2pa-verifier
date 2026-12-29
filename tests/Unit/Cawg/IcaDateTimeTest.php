<?php

declare(strict_types=1);

use Provemark\C2paVerifier\Cawg\IcaCredentialCheck;

/*
 * SPEC-095 amendment 40 (step 692): an RFC 3339 date-time (validFrom, validUntil, verifiedAt; CAWG 1.4 §8.1.5.2.6,
 * §8.1.2.5). RFC 3339 §5.6: an offset's hour is 00-23, its minute 00-59. §5.6 and §5.7: second 60 only for a leap
 * second, at 23:59:60 UTC at the end of a month in which one occurred (the 27 IERS has inserted, 1972 to 2016).
 */

it('amendment 40: an offset out of range is no date-time', function (string $value): void {
    expect(IcaCredentialCheck::dateTime($value))->toBeNull();
})->with(['2025-01-01T00:00:00+99:99', '2025-01-01T00:00:00+24:00', '2025-01-01T00:00:00-01:60', '2025-01-01T00:00:00+23:60'])->group('SPEC-095');

it('amendment 40: an offset in range is read', function (string $value, string $utc): void {
    expect(IcaCredentialCheck::dateTime($value))->toBe((new DateTimeImmutable($utc))->getTimestamp());
})->with([
    ['2025-01-01T12:00:00+23:59', '2024-12-31T12:01:00Z'],
    ['2025-01-01T12:00:00-00:00', '2025-01-01T12:00:00Z'],
    ['2025-01-01T12:00:00.5Z', '2025-01-01T12:00:00Z'],
])->group('SPEC-095');

it('amendment 40: second 60 only at a leap second, read as its 59th', function (string $value, ?string $utc): void {
    expect(IcaCredentialCheck::dateTime($value))->toBe($utc === null ? null : (new DateTimeImmutable($utc))->getTimestamp());
})->with([
    'the 2016 leap second' => ['2016-12-31T23:59:60Z', '2016-12-31T23:59:59Z'],
    'the same, at an offset' => ['2017-01-01T00:59:60+01:00', '2016-12-31T23:59:59Z'],
    'the first, 1972' => ['1972-06-30T23:59:60Z', '1972-06-30T23:59:59Z'],
    'no leap second at that minute' => ['2025-03-14T10:15:60Z', null],
    'the end of a month without one' => ['2025-12-31T23:59:60Z', null],
    'the end of a day, not of the month' => ['2016-12-30T23:59:60Z', null],
    'local 23:59 at an offset' => ['2016-12-31T23:59:60+01:00', null],
])->group('SPEC-095');
