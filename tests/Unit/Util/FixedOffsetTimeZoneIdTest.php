<?php

/*
 * This file is part of the eluceo/iCal package.
 *
 * (c) 2027 Markus Poerschke <markus@poerschke.nrw>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Util;

use DateTimeImmutable;
use DateTimeZone;
use Eluceo\iCal\Util\FixedOffsetTimeZoneId;
use Generator;
use PHPUnit\Framework\TestCase;

class FixedOffsetTimeZoneIdTest extends TestCase
{
    /**
     * @dataProvider provideTimezoneNamesWithParamValueSpecials
     */
    public function testTimezoneNamesWithParamValueSpecialsAreNotParamTextSafe(string $timeZoneName): void
    {
        self::assertFalse(FixedOffsetTimeZoneId::isParamTextSafe($timeZoneName));
    }

    public static function provideTimezoneNamesWithParamValueSpecials(): Generator
    {
        yield 'colon' => ['+05:30'];
        yield 'comma' => ['A,B'];
        yield 'semicolon' => ['A;B'];
        yield 'dquote' => ['A"B'];
    }

    public function testTimezoneNamesWithoutParamValueSpecialsAreParamTextSafe(): void
    {
        self::assertTrue(FixedOffsetTimeZoneId::isParamTextSafe('Europe/Berlin'));
        self::assertTrue(FixedOffsetTimeZoneId::isParamTextSafe('UTC'));
        self::assertTrue(FixedOffsetTimeZoneId::isParamTextSafe('Etc/GMT+5'));
    }

    public function testIdentifierIsDerivedFromTheOffset(): void
    {
        // RFC 5545 section 3.2.19: the TZID property parameter value must be
        // param text, so the identifier is derived from the UTC offset of the
        // time zone instead of its colon containing PHP name.
        self::assertSame('FixedOffset+0530', FixedOffsetTimeZoneId::fromPhpDateTimeZone(new DateTimeZone('+05:30'), new DateTimeImmutable('2030-01-01')));
        self::assertSame('FixedOffset-0400', FixedOffsetTimeZoneId::fromPhpDateTimeZone(new DateTimeZone('-04:00'), new DateTimeImmutable('2030-01-01')));
        self::assertSame('FixedOffset+0000', FixedOffsetTimeZoneId::fromPhpDateTimeZone(new DateTimeZone('UTC'), new DateTimeImmutable('2030-01-01')));
    }

    public function testIdentifierIncludesTheTimeSecondPartOfTheOffset(): void
    {
        // PHP also accepts fixed offset time zone names with a time-second
        // part like "+05:30:30". The identifier must keep it, so that
        // different offsets never share an identifier.
        self::assertSame('FixedOffset+053030', FixedOffsetTimeZoneId::fromPhpDateTimeZone(new DateTimeZone('+05:30:30'), new DateTimeImmutable('2030-01-01')));
        self::assertSame('FixedOffset-004430', FixedOffsetTimeZoneId::fromPhpDateTimeZone(new DateTimeZone('-00:44:30'), new DateTimeImmutable('2030-01-01')));
        self::assertNotSame(
            FixedOffsetTimeZoneId::fromPhpDateTimeZone(new DateTimeZone('+05:30'), new DateTimeImmutable('2030-01-01')),
            FixedOffsetTimeZoneId::fromPhpDateTimeZone(new DateTimeZone('+05:30:30'), new DateTimeImmutable('2030-01-01'))
        );
    }
}
