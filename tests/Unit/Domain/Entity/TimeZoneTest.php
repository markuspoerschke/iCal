<?php

/*
 * This file is part of the eluceo/iCal package.
 *
 * (c) 2026 Markus Poerschke <markus@poerschke.nrw>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Domain\Entity;

use DateTimeImmutable;
use DateTimeZone as PhpDateTimeZone;
use Eluceo\iCal\Domain\Entity\TimeZone;
use Eluceo\iCal\Domain\Enum\TimeZoneTransitionType;
use Eluceo\iCal\Domain\ValueObject\TimeZoneTransition;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class TimeZoneTest extends TestCase
{
    public function testCreateFromPhpDateTimeZone(): void
    {
        $phpDateTimeZone = new PhpDateTimeZone('Europe/Berlin');
        $actual = TimeZone::createFromPhpDateTimeZone(
            $phpDateTimeZone,
            new DateTimeImmutable('2020-01-01 00:00:00', $phpDateTimeZone),
            new DateTimeImmutable('2021-01-01 00:00:00', $phpDateTimeZone)
        );

        $expected = new TimeZone('Europe/Berlin');
        $expected
            ->addTransition(
                new TimeZoneTransition(
                    TimeZoneTransitionType::STANDARD(),
                    new DateTimeImmutable('2020-01-01 00:00:00', $phpDateTimeZone),
                    3600,
                    3600,
                    'CET'
                )
            )
            ->addTransition(
                new TimeZoneTransition(
                    TimeZoneTransitionType::DAYLIGHT(),
                    new DateTimeImmutable('2020-03-29 02:00:00', $phpDateTimeZone),
                    3600,
                    7200,
                    'CEST'
                )
            )
            ->addTransition(
                new TimeZoneTransition(
                    TimeZoneTransitionType::STANDARD(),
                    new DateTimeImmutable('2020-10-25 02:00:00', $phpDateTimeZone),
                    7200,
                    3600,
                    'CET'
                )
            )
        ;

        self::assertEquals($expected, $actual);
    }

    public function testMergeReturnsSingleTimeZoneUnchanged(): void
    {
        $timeZone = (new TimeZone('Custom/Zone'))
            ->addTransition(
                new TimeZoneTransition(
                    TimeZoneTransitionType::STANDARD(),
                    new DateTimeImmutable('2026-01-01 00:00:00'),
                    3600,
                    3600,
                    'CET'
                )
            )
        ;

        self::assertSame($timeZone, TimeZone::merge($timeZone));
    }

    public function testMergeSortsTransitionsChronologicallyAndKeepsFirstTransitionPerInstant(): void
    {
        $first = (new TimeZone('Custom/Zone'))
            ->addTransition(
                new TimeZoneTransition(
                    TimeZoneTransitionType::DAYLIGHT(),
                    new DateTimeImmutable('2026-03-29 01:00:00'),
                    3600,
                    7200,
                    'CEST'
                )
            )
        ;
        $second = (new TimeZone('Custom/Zone'))
            ->addTransition(
                new TimeZoneTransition(
                    TimeZoneTransitionType::STANDARD(),
                    new DateTimeImmutable('2025-10-26 03:00:00'),
                    7200,
                    3600,
                    'CET'
                )
            )
            ->addTransition(
                new TimeZoneTransition(
                    TimeZoneTransitionType::DAYLIGHT(),
                    new DateTimeImmutable('2026-03-29 01:00:00'),
                    3600,
                    7200,
                    'OTHER'
                )
            )
        ;

        $merged = TimeZone::merge($first, $second);

        $mergedTransitions = $merged->getTransitions();

        self::assertNotSame($first, $merged);
        self::assertSame('Custom/Zone', $merged->getTimeZoneId());
        self::assertSame(
            ['2025-10-26 03:00:00', '2026-03-29 01:00:00'],
            array_map(
                static fn (TimeZoneTransition $transition): string => $transition->getFromDateTime()->format('Y-m-d H:i:s'),
                $mergedTransitions
            )
        );
        self::assertSame('CEST', end($mergedTransitions)->getTimeZoneName());
    }

    public function testMergeThrowsWhenMergingTimeZonesWithDifferentIdentifiers(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Cannot merge time zones with different identifiers.');

        TimeZone::merge(
            new TimeZone('Europe/Berlin'),
            new TimeZone('Europe/London')
        );
    }
}
