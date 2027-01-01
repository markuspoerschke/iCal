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

use DateTimeImmutable;
use DateTimeZone;
use Eluceo\iCal\Domain\Entity\TimeZone;
use Eluceo\iCal\Domain\Enum\TimeZoneTransitionType;
use Eluceo\iCal\Domain\ValueObject\TimeZoneTransition;
use Eluceo\iCal\Presentation\ContentLine;
use Eluceo\iCal\Presentation\Factory\TimeZoneFactory;
use PHPUnit\Framework\TestCase;

class TimeZoneFactoryTest extends TestCase
{
    /**
     * The DTSTART of an observance is derived from the instant stored in the transition plus
     * the offset in effect before the transition (TZOFFSETFROM), as required by RFC 5545
     * section 3.6.5. Hand-crafted transitions must therefore provide the exact instant of
     * the transition and not the wall clock time of the onset.
     */
    public function testCreateComponents(): void
    {
        $timeZone = new TimeZone('Europe/Test');
        $timeZone->setTransitions([
            new TimeZoneTransition(
                TimeZoneTransitionType::STANDARD(),
                new DateTimeImmutable('2021-01-01 00:00:00 UTC'),
                7200,
                3600,
                'TimeZone1'
            ),
            new TimeZoneTransition(
                TimeZoneTransitionType::DAYLIGHT(),
                new DateTimeImmutable('2021-03-01 00:00:00 UTC'),
                3600,
                7200,
                'TimeZone2'
            ),
        ]);

        self::assertTimeZonesRendersCorrect([$timeZone], [
            'BEGIN:VTIMEZONE',
            'TZID:Europe/Test',
            'BEGIN:STANDARD',
            'DTSTART:20210101T020000',
            'TZNAME:TimeZone1',
            'TZOFFSETTO:+0100',
            'TZOFFSETFROM:+0200',
            'END:STANDARD',
            'BEGIN:DAYLIGHT',
            'DTSTART:20210301T010000',
            'TZNAME:TimeZone2',
            'TZOFFSETTO:+0200',
            'TZOFFSETFROM:+0100',
            'END:DAYLIGHT',
            'END:VTIMEZONE',
        ]);
    }

    /**
     * RFC 5545 section 3.2.19 requires the value of the TZID property to be
     * equal to the value of the TZID property parameter referencing the
     * VTIMEZONE. PHP fixed offset time zone names like "+05:30" are no valid
     * param text, so the synthetic identifier is used instead.
     */
    public function testCreateComponentsWithFixedOffsetTimeZone(): void
    {
        $timeZone = TimeZone::createFromPhpDateTimeZone(
            new DateTimeZone('+05:30'),
            new DateTimeImmutable('2030-01-01 00:00:00', new DateTimeZone('+05:30')),
            new DateTimeImmutable('2031-01-01 00:00:00', new DateTimeZone('+05:30'))
        );

        self::assertSame('FixedOffset+0530', $timeZone->getTimeZoneId());

        self::assertTimeZonesRendersCorrect([$timeZone], [
            'BEGIN:VTIMEZONE',
            'TZID:FixedOffset+0530',
            'BEGIN:STANDARD',
            'DTSTART:20300101T000000',
            'TZNAME:+05:30',
            'TZOFFSETTO:+0530',
            'TZOFFSETFROM:+0530',
            'END:STANDARD',
            'END:VTIMEZONE',
        ]);
    }

    /**
     * RFC 5545 section 3.3.9 allows an optional time-second part in the
     * UTC-OFFSET value, which is required for historical offsets like the
     * local mean time of Berlin (+00:53:28) to keep the rendered TZOFFSETFROM
     * consistent with the DTSTART of the observance.
     */
    public function testCreateComponentsWithHistoricalOffsetContainingSeconds(): void
    {
        $timeZone = TimeZone::createFromPhpDateTimeZone(
            new DateTimeZone('Europe/Berlin'),
            new DateTimeImmutable('1890-01-01 00:00:00', new DateTimeZone('Europe/Berlin')),
            new DateTimeImmutable('1910-01-01 00:00:00', new DateTimeZone('Europe/Berlin'))
        );

        $rendered = implode(ContentLine::LINE_SEPARATOR, iterator_to_array(
            (new TimeZoneFactory())->createComponents([$timeZone])
        ));

        self::assertStringContainsString('TZOFFSETFROM:+005328', $rendered);
        self::assertStringContainsString('DTSTART:18930401T000000', $rendered);
    }

    private static function assertTimeZonesRendersCorrect(iterable $timeZones, array $expected)
    {
        $components = iterator_to_array((new TimeZoneFactory())->createComponents($timeZones));
        $componentsAsString = array_map('strval', $components);
        $resultAsString = implode(ContentLine::LINE_SEPARATOR, $componentsAsString);

        self::assertSame(
            implode(ContentLine::LINE_SEPARATOR, $expected),
            trim($resultAsString)
        );
    }
}
