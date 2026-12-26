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
use Eluceo\iCal\Presentation\ContentLine;
use Eluceo\iCal\Presentation\Factory\TimeZoneFactory;
use Generator;
use PHPUnit\Framework\TestCase;

class TimeZoneTest extends TestCase
{
    public function testCreateFromPhpDateTimeZone(): void
    {
        $phpDateTimeZone = new PhpDateTimeZone('Europe/Berlin');
        $timeZone = TimeZone::createFromPhpDateTimeZone(
            $phpDateTimeZone,
            new DateTimeImmutable('2020-01-01 00:00:00', $phpDateTimeZone),
            new DateTimeImmutable('2021-01-01 00:00:00', $phpDateTimeZone)
        );

        $transitions = $timeZone->getTransitions();

        self::assertCount(3, $transitions);
        self::assertTransition(TimeZoneTransitionType::STANDARD(), '20200101T000000', 3600, 3600, 'CET', $transitions[0]);
        self::assertTransition(TimeZoneTransitionType::DAYLIGHT(), '20200329T020000', 3600, 7200, 'CEST', $transitions[1]);
        self::assertTransition(TimeZoneTransitionType::STANDARD(), '20201025T030000', 7200, 3600, 'CET', $transitions[2]);
    }

    public function testObservancesRenderWithOnsetInOffsetBeforeTransition(): void
    {
        $phpDateTimeZone = new PhpDateTimeZone('Europe/Berlin');
        $timeZone = TimeZone::createFromPhpDateTimeZone(
            $phpDateTimeZone,
            new DateTimeImmutable('2030-01-01 00:00:00', $phpDateTimeZone),
            new DateTimeImmutable('2031-01-01 00:00:00', $phpDateTimeZone)
        );

        $components = iterator_to_array((new TimeZoneFactory())->createComponents([$timeZone]));

        self::assertSame(
            implode(ContentLine::LINE_SEPARATOR, [
                'BEGIN:VTIMEZONE',
                'TZID:Europe/Berlin',
                'BEGIN:STANDARD',
                'DTSTART:20300101T000000',
                'TZNAME:CET',
                'TZOFFSETTO:+0100',
                'TZOFFSETFROM:+0100',
                'END:STANDARD',
                'BEGIN:DAYLIGHT',
                'DTSTART:20300331T020000',
                'TZNAME:CEST',
                'TZOFFSETTO:+0200',
                'TZOFFSETFROM:+0100',
                'END:DAYLIGHT',
                'BEGIN:STANDARD',
                'DTSTART:20301027T030000',
                'TZNAME:CET',
                'TZOFFSETTO:+0100',
                'TZOFFSETFROM:+0200',
                'END:STANDARD',
                'END:VTIMEZONE',
            ]),
            trim((string) $components[0])
        );
    }

    /**
     * @dataProvider provideTimeZonesWithTransitions
     */
    public function testObservanceOnsetEncodesTheUtcTransitionInstant(string $timeZoneId): void
    {
        $phpDateTimeZone = new PhpDateTimeZone($timeZoneId);
        $beginDateTime = new DateTimeImmutable('2030-01-01 00:00:00', $phpDateTimeZone);
        $endDateTime = new DateTimeImmutable('2031-01-01 00:00:00', $phpDateTimeZone);

        $phpTransitions = $phpDateTimeZone->getTransitions($beginDateTime->getTimestamp(), $endDateTime->getTimestamp());
        self::assertNotFalse($phpTransitions);

        $transitions = TimeZone::createFromPhpDateTimeZone($phpDateTimeZone, $beginDateTime, $endDateTime)->getTransitions();
        self::assertCount(count($phpTransitions), $transitions);

        foreach ($phpTransitions as $index => $phpTransition) {
            // RFC 5545 section 3.6.5 interprets the DTSTART of an observance with
            // TZOFFSETFROM, so DTSTART - TZOFFSETFROM must be the UTC transition instant.
            self::assertSame(
                $phpTransition['ts'],
                $transitions[$index]->getFromDateTime()->getTimestamp() - $transitions[$index]->getOffsetFrom(),
                sprintf('Onset of transition %s does not encode its UTC instant.', $phpTransition['time'])
            );
        }
    }

    public function testCreateFromPhpDateTimeZoneWithHalfHourOffsets(): void
    {
        $phpDateTimeZone = new PhpDateTimeZone('Australia/Lord_Howe');
        $timeZone = TimeZone::createFromPhpDateTimeZone(
            $phpDateTimeZone,
            new DateTimeImmutable('2030-01-01 00:00:00', $phpDateTimeZone),
            new DateTimeImmutable('2031-01-01 00:00:00', $phpDateTimeZone)
        );

        $transitions = $timeZone->getTransitions();

        self::assertCount(3, $transitions);
        self::assertTransition(TimeZoneTransitionType::DAYLIGHT(), '20300101T000000', 39600, 39600, '+11', $transitions[0]);
        self::assertTransition(TimeZoneTransitionType::STANDARD(), '20300407T020000', 39600, 37800, '+1030', $transitions[1]);
        self::assertTransition(TimeZoneTransitionType::DAYLIGHT(), '20301006T020000', 37800, 39600, '+11', $transitions[2]);
    }

    /**
     * @dataProvider provideTimeZonesWithoutTransitions
     */
    public function testCreateFromPhpDateTimeZoneWithoutTransitions(string $timeZoneId, string $expectedOnset, int $expectedOffset, string $expectedName): void
    {
        $phpDateTimeZone = new PhpDateTimeZone($timeZoneId);
        $timeZone = TimeZone::createFromPhpDateTimeZone(
            $phpDateTimeZone,
            new DateTimeImmutable('2030-01-01 00:00:00', $phpDateTimeZone),
            new DateTimeImmutable('2031-01-01 00:00:00', $phpDateTimeZone)
        );

        $transitions = $timeZone->getTransitions();

        self::assertCount(1, $transitions);
        self::assertTransition(TimeZoneTransitionType::STANDARD(), $expectedOnset, $expectedOffset, $expectedOffset, $expectedName, $transitions[0]);
    }

    /**
     * RFC 5545 section 3.2.19 requires the value of the TZID property to be
     * equal to the value of the TZID property parameter referencing the
     * VTIMEZONE. PHP fixed offset time zone names like "+05:30" are no valid
     * param text, so a synthetic identifier is derived from the offset.
     */
    public function testFixedOffsetTimeZoneGetsSyntheticIdentifier(): void
    {
        $timeZone = TimeZone::createFromPhpDateTimeZone(new PhpDateTimeZone('+05:30'));

        self::assertSame('FixedOffset+0530', $timeZone->getTimeZoneId());
    }

    public function testCreateFromPhpDateTimeZoneWithoutRangeIsBounded(): void
    {
        // the deprecated default call must not extrapolate the transitions until the end of the
        // 64 bit timestamp range, which allocates gigabytes of memory
        $timeZone = TimeZone::createFromPhpDateTimeZone(new PhpDateTimeZone('Europe/Berlin'));

        $transitionCount = count($timeZone->getTransitions());

        self::assertGreaterThan(1, $transitionCount);
        self::assertLessThan(1000, $transitionCount);
    }

    public static function provideTimeZonesWithTransitions(): Generator
    {
        yield 'Europe/Berlin' => ['Europe/Berlin'];
        yield 'Australia/Lord_Howe' => ['Australia/Lord_Howe'];
        yield 'Pacific/Chatham' => ['Pacific/Chatham'];
    }

    public static function provideTimeZonesWithoutTransitions(): Generator
    {
        yield 'GMT' => ['GMT', '20300101T000000', 0, 'GMT'];
        yield 'Fixed offset' => ['+01:00', '20300101T000000', 3600, '+01:00'];
    }

    private static function assertTransition(
        TimeZoneTransitionType $type,
        string $expectedOnset,
        int $expectedOffsetFrom,
        int $expectedOffsetTo,
        string $expectedTimeZoneName,
        TimeZoneTransition $transition,
    ): void {
        self::assertSame($type, $transition->getType());
        self::assertSame($expectedOnset, $transition->getFromDateTime()->format('Ymd\THis'));
        self::assertSame($expectedOffsetFrom, $transition->getOffsetFrom());
        self::assertSame($expectedOffsetTo, $transition->getOffsetTo());
        self::assertSame($expectedTimeZoneName, $transition->getTimeZoneName());
    }
}
