<?php

/*
 * This file is part of the eluceo/iCal package.
 *
 * (c) 2027 Markus Poerschke <markus@poerschke.nrw>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Presentation\Factory;

use DateTimeImmutable as PhpDateTimeImmutable;
use DateTimeZone;
use Eluceo\iCal\Domain\ValueObject\DateTime;
use Eluceo\iCal\Presentation\Factory\DateTimeFactory;
use PHPUnit\Framework\TestCase;

class DateTimeFactoryTest extends TestCase
{
    public function testCreateProperty(): void
    {
        $dateTime = new DateTime(new PhpDateTimeImmutable('2021-01-22 11:12:13', new DateTimeZone('Europe/Berlin')), true);

        $property = (new DateTimeFactory())->createProperty('DTSTART', $dateTime);

        self::assertSame('DTSTART;TZID=Europe/Berlin:20210122T111213', $property->__toString());
    }

    public function testUtcTimeZone(): void
    {
        $dateTime = new DateTime(new PhpDateTimeImmutable('2022-12-25 23:29:00', new DateTimeZone('UTC')), true);

        $property = (new DateTimeFactory())->createProperty('DTSTART', $dateTime);

        self::assertSame('DTSTART:20221225T232900Z', $property->__toString());
    }

    /**
     * PHP names the time zone "Z" instead of "UTC" when the parsed string ends with "Z".
     */
    public function testUtcTimeZoneFromZuluString(): void
    {
        $dateTime = new DateTime(new PhpDateTimeImmutable('2022-12-25T23:29:00Z'), true);

        $property = (new DateTimeFactory())->createProperty('DTSTART', $dateTime);

        self::assertSame('DTSTART:20221225T232900Z', $property->__toString());
    }

    /**
     * RFC 5545 section 3.2.19 defines the TZID parameter as
     * "tzidparam = "TZID" "=" [tzidprefix] paramtext", so the colon of PHP
     * fixed offset time zone names like "+05:30" must not be serialized.
     * A synthetic identifier is used instead, which matches the TZID of the
     * VTIMEZONE component created by TimeZone::createFromPhpDateTimeZone().
     */
    public function testFixedOffsetTimeZoneGetsSyntheticIdentifier(): void
    {
        $dateTime = new DateTime(new PhpDateTimeImmutable('2021-01-22 11:12:13', new DateTimeZone('+05:30')), true);

        $property = (new DateTimeFactory())->createProperty('DTSTART', $dateTime);

        self::assertSame('DTSTART;TZID=FixedOffset+0530:20210122T111213', $property->__toString());
    }

    /**
     * PHP also accepts fixed offset time zone names with a time-second part like
     * "+05:30:30". The identifier must keep that part, so that different offsets
     * never share an identifier with other fixed offset time zones.
     */
    public function testFixedOffsetTimeZoneWithSecondPrecisionOffsetGetsSyntheticIdentifier(): void
    {
        $dateTime = new DateTime(new PhpDateTimeImmutable('2021-01-22 11:12:13', new DateTimeZone('+05:30:30')), true);

        $property = (new DateTimeFactory())->createProperty('DTSTART', $dateTime);

        self::assertSame('DTSTART;TZID=FixedOffset+053030:20210122T111213', $property->__toString());
    }
}
