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
use InvalidArgumentException;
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
        // The domain model holds the instant of the transition in the source time zone, so
        // the wall clock time is the local time after the change. This matches the behaviour
        // of previous 2.x releases; the onset in TZOFFSETFROM is derived at rendering time.
        self::assertTransition(TimeZoneTransitionType::STANDARD(), '20200101T000000', 3600, 3600, 'CET', $transitions[0]);
        self::assertTransition(TimeZoneTransitionType::DAYLIGHT(), '20200329T030000', 3600, 7200, 'CEST', $transitions[1]);
        self::assertTransition(TimeZoneTransitionType::STANDARD(), '20201025T020000', 7200, 3600, 'CET', $transitions[2]);
    }

    public function testTransitionPreservesOriginalUnixTimestamp(): void
    {
        $phpDateTimeZone = new PhpDateTimeZone('Europe/Berlin');
        $beginDateTime = new DateTimeImmutable('2030-01-01 UTC');
        $endDateTime = new DateTimeImmutable('2031-01-01 UTC');

        $phpTransitions = $phpDateTimeZone->getTransitions(
            $beginDateTime->getTimestamp(),
            $endDateTime->getTimestamp()
        );

        self::assertNotFalse($phpTransitions);
        self::assertGreaterThan(1, count($phpTransitions));

        $transitions = TimeZone::createFromPhpDateTimeZone(
            $phpDateTimeZone,
            $beginDateTime,
            $endDateTime
        )->getTransitions();

        self::assertCount(count($phpTransitions), $transitions);

        foreach ($phpTransitions as $index => $phpTransition) {
            // The first entry describes the initial time zone state.
            if ($index === 0) {
                continue;
            }

            $transition = $transitions[$index];

            self::assertSame(
                $phpTransition['ts'],
                $transition->getFromDateTime()->getTimestamp()
            );

            // The time zone of the source time zone is preserved as well.
            self::assertSame(
                'Europe/Berlin',
                $transition->getFromDateTime()->getTimezone()->getName()
            );
        }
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
    public function testTransitionsPreserveTheUtcTransitionInstant(string $timeZoneId): void
    {
        $phpDateTimeZone = new PhpDateTimeZone($timeZoneId);
        $beginDateTime = new DateTimeImmutable('2030-01-01 00:00:00', $phpDateTimeZone);
        $endDateTime = new DateTimeImmutable('2031-01-01 00:00:00', $phpDateTimeZone);

        $phpTransitions = $phpDateTimeZone->getTransitions($beginDateTime->getTimestamp(), $endDateTime->getTimestamp());
        self::assertNotFalse($phpTransitions);

        $transitions = TimeZone::createFromPhpDateTimeZone($phpDateTimeZone, $beginDateTime, $endDateTime)->getTransitions();
        self::assertCount(count($phpTransitions), $transitions);

        foreach ($phpTransitions as $index => $phpTransition) {
            // The domain model preserves the exact instant of the transition, from which the
            // presentation layer later derives the observance onset together with TZOFFSETFROM.
            self::assertSame(
                $phpTransition['ts'],
                $transitions[$index]->getFromDateTime()->getTimestamp(),
                sprintf('Transition %s does not preserve its UTC instant.', $phpTransition['time'])
            );
        }
    }

    public function testCreateFromPhpDateTimeZoneWithHalfHourOffsetsRendersObservancesInOffsetBeforeTransition(): void
    {
        $phpDateTimeZone = new PhpDateTimeZone('Australia/Lord_Howe');
        $timeZone = TimeZone::createFromPhpDateTimeZone(
            $phpDateTimeZone,
            new DateTimeImmutable('2030-01-01 00:00:00', $phpDateTimeZone),
            new DateTimeImmutable('2031-01-01 00:00:00', $phpDateTimeZone)
        );

        $components = iterator_to_array((new TimeZoneFactory())->createComponents([$timeZone]));

        self::assertSame(
            implode(ContentLine::LINE_SEPARATOR, [
                'BEGIN:VTIMEZONE',
                'TZID:Australia/Lord_Howe',
                'BEGIN:DAYLIGHT',
                'DTSTART:20300101T000000',
                'TZNAME:+11',
                'TZOFFSETTO:+1100',
                'TZOFFSETFROM:+1100',
                'END:DAYLIGHT',
                'BEGIN:STANDARD',
                'DTSTART:20300407T020000',
                'TZNAME:+1030',
                'TZOFFSETTO:+1030',
                'TZOFFSETFROM:+1100',
                'END:STANDARD',
                'BEGIN:DAYLIGHT',
                'DTSTART:20301006T020000',
                'TZNAME:+11',
                'TZOFFSETTO:+1100',
                'TZOFFSETFROM:+1030',
                'END:DAYLIGHT',
                'END:VTIMEZONE',
            ]),
            trim((string) $components[0])
        );
    }

    public function testObservanceWithSecondPrecisionOffsetRendersTheExactUtcInstant(): void
    {
        // Before 1893 the time zone database uses the local mean time of Berlin (+00:53:28),
        // which RFC 5545 section 3.3.9 allows to render with a time-second part.
        $phpDateTimeZone = new PhpDateTimeZone('Europe/Berlin');
        $timeZone = TimeZone::createFromPhpDateTimeZone(
            $phpDateTimeZone,
            new DateTimeImmutable('1890-01-01 00:00:00', $phpDateTimeZone),
            new DateTimeImmutable('1900-01-01 00:00:00', $phpDateTimeZone)
        );

        $components = iterator_to_array((new TimeZoneFactory())->createComponents([$timeZone]));

        self::assertSame(
            implode(ContentLine::LINE_SEPARATOR, [
                'BEGIN:VTIMEZONE',
                'TZID:Europe/Berlin',
                'BEGIN:STANDARD',
                'DTSTART:18900101T000000',
                'TZNAME:LMT',
                'TZOFFSETTO:+005328',
                'TZOFFSETFROM:+005328',
                'END:STANDARD',
                'BEGIN:STANDARD',
                'DTSTART:18930401T000000',
                'TZNAME:CET',
                'TZOFFSETTO:+0100',
                'TZOFFSETFROM:+005328',
                'END:STANDARD',
                'END:VTIMEZONE',
            ]),
            trim((string) $components[0])
        );

        $transition = $timeZone->getTransitions()[1];
        // 1893-03-31T23:06:32Z is the exact instant at which Berlin switched from LMT to CET.
        self::assertSame(
            (new DateTimeImmutable('1893-03-31 23:06:32 UTC'))->getTimestamp(),
            $transition->getFromDateTime()->getTimestamp()
        );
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

    /**
     * PHP also accepts fixed offset time zone names with a time-second part like
     * "+05:30:30". The identifier must keep that part, so that different offsets
     * never share an identifier and the emitted VTIMEZONE stays consistent.
     */
    public function testFixedOffsetTimeZoneWithSecondPrecisionOffsetGetsSyntheticIdentifier(): void
    {
        $phpDateTimeZone = new PhpDateTimeZone('+05:30:30');
        $timeZone = TimeZone::createFromPhpDateTimeZone(
            $phpDateTimeZone,
            new DateTimeImmutable('2030-01-01 00:00:00', $phpDateTimeZone),
            new DateTimeImmutable('2031-01-01 00:00:00', $phpDateTimeZone)
        );

        self::assertSame('FixedOffset+053030', $timeZone->getTimeZoneId());

        $components = iterator_to_array((new TimeZoneFactory())->createComponents([$timeZone]));

        self::assertSame(
            implode(ContentLine::LINE_SEPARATOR, [
                'BEGIN:VTIMEZONE',
                'TZID:FixedOffset+053030',
                'BEGIN:STANDARD',
                'DTSTART:20300101T000000',
                'TZNAME:+05:30:30',
                'TZOFFSETTO:+053030',
                'TZOFFSETFROM:+053030',
                'END:STANDARD',
                'END:VTIMEZONE',
            ]),
            trim((string) $components[0])
        );
    }

    public function testCreateFromPhpDateTimeZoneWithoutRangeIsBounded(): void
    {
        // the deprecated default call must not extrapolate the transitions until the end of the
        // 64 bit timestamp range, which allocates gigabytes of memory
        $timeZone = TimeZone::createFromPhpDateTimeZone(new PhpDateTimeZone('Europe/Berlin'));

        $transitions = $timeZone->getTransitions();
        $lastTransition = $transitions[array_key_last($transitions)];

        self::assertGreaterThan(1, count($transitions));
        self::assertLessThanOrEqual(
            (new DateTimeImmutable('2100-01-01 UTC'))->getTimestamp(),
            $lastTransition->getFromDateTime()->getTimestamp(),
            'Transitions must not be evaluated beyond the bounded end of the transition range.'
        );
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
        // The onset is the wall clock time of the stored transition instant in the source
        // time zone, which is the local time after the change.
        self::assertSame($type, $transition->getType());
        self::assertSame($expectedOnset, $transition->getFromDateTime()->format('Ymd\THis'));
        self::assertSame($expectedOffsetFrom, $transition->getOffsetFrom());
        self::assertSame($expectedOffsetTo, $transition->getOffsetTo());
        self::assertSame($expectedTimeZoneName, $transition->getTimeZoneName());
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
