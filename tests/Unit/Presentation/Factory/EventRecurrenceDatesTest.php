<?php

/*
 * This file is part of the eluceo/iCal package.
 *
 * (c) 2026 Markus Poerschke <markus@poerschke.nrw>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Eluceo\iCal\Unit\Presentation\Factory;

use DateTimeImmutable;
use Eluceo\iCal\Domain\Entity\Event;
use Eluceo\iCal\Domain\Enum\RecurrenceFrequency;
use Eluceo\iCal\Domain\ValueObject\Date;
use Eluceo\iCal\Domain\ValueObject\DateTime;
use Eluceo\iCal\Domain\ValueObject\RecurrenceRule;
use Eluceo\iCal\Domain\ValueObject\SingleDay;
use Eluceo\iCal\Domain\ValueObject\StartOnly;
use Eluceo\iCal\Presentation\ContentLine;
use Eluceo\iCal\Presentation\Factory\EventFactory;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class EventRecurrenceDatesTest extends TestCase
{
    public function testExcludingTheStartKeepsItAsTheAnchorWithoutARule(): void
    {
        $start = new Date(new DateTimeImmutable('2030-01-03 00:00 Asia/Tokyo'));
        $extra = new Date(new DateTimeImmutable('2030-01-10'));
        $event = (new Event())
            ->setOccurrence(new SingleDay($start))
            ->addExceptionDate($start)
            ->addExceptionDate(new Date(new DateTimeImmutable('2030-01-04')))
            ->addRecurrenceDate($extra)
            ->addRecurrenceDate(new Date(new DateTimeImmutable('2030-01-11')));

        self::assertSame([
            'DTSTART;VALUE=DATE:20300103',
            'X-MICROSOFT-CDO-ALLDAYEVENT:TRUE',
            'EXDATE;VALUE=DATE:20300103,20300104',
            'RDATE;VALUE=DATE:20300110,20300111',
        ], self::properties($event));
    }

    public function testExcludingOneWeeklyOccurrence(): void
    {
        $start = new DateTimeImmutable('2030-01-07 09:00 Europe/Berlin');
        $event = (new Event())
            ->setOccurrence(new StartOnly(new DateTime($start, true)))
            ->setRecurrenceRule((new RecurrenceRule(RecurrenceFrequency::WEEKLY()))->setByDay(['MO']))
            ->addExceptionDate(new DateTime($start->modify('+1 week'), true));

        self::assertSame([
            'DTSTART;TZID=Europe/Berlin:20300107T090000',
            'RRULE:FREQ=WEEKLY;BYDAY=MO',
            'EXDATE;TZID=Europe/Berlin:20300114T090000',
        ], self::properties($event));
    }

    /**
     * @dataProvider provideProperties
     */
    public function testGroupsOnlyCompatibleTimes(string $add, string $name): void
    {
        $start = new DateTimeImmutable('2030-01-03 09:00 Europe/Berlin');
        $event = (new Event())->setOccurrence(new StartOnly(new DateTime($start, true)));
        $event->{$add}(new DateTime($start, false))
            ->{$add}(new DateTime(new DateTimeImmutable('2030-01-03 08:00 UTC'), true))
            ->{$add}(new DateTime($start, true))
            ->{$add}(new DateTime(new DateTimeImmutable('2030-01-04 09:00 America/New_York'), true))
            ->{$add}(new DateTime(new DateTimeImmutable('2030-01-05 09:00 +05:30'), true))
            ->{$add}(new DateTime($start->modify('+1 week'), true))
            ->{$add}(new DateTime(new DateTimeImmutable('2030-01-10 09:00 UTC'), false));

        self::assertSame([
            'DTSTART;TZID=Europe/Berlin:20300103T090000',
            $name . ':20300103T090000,20300110T090000',
            $name . ':20300103T080000Z',
            $name . ';TZID=Europe/Berlin:20300103T090000,20300110T090000',
            $name . ';TZID=America/New_York:20300104T090000',
            $name . ';TZID=FixedOffset+0530:20300105T090000',
        ], self::properties($event));
    }

    public static function provideProperties(): iterable
    {
        yield ['addExceptionDate', 'EXDATE'];
        yield ['addRecurrenceDate', 'RDATE'];
    }

    public function testCollectionsAreIndependentAndPreserveExplicitDates(): void
    {
        $date = new Date(new DateTimeImmutable('2030-01-10'));
        $event = (new Event())->setOccurrence(new SingleDay($date))
            ->addExceptionDate($date)->addRecurrenceDate($date)->addRecurrenceDate($date);

        self::assertSame([$date], $event->getExceptionDates());
        self::assertSame([$date, $date], $event->getRecurrenceDates());
        self::assertSame($event, $event->clearExceptionDates());
        self::assertSame([], $event->getExceptionDates());
        self::assertContains('RDATE;VALUE=DATE:20300110,20300110', self::properties($event));
        self::assertSame($event, $event->clearRecurrenceDates());
        self::assertSame([], $event->getRecurrenceDates());
        self::assertCount(2, self::properties($event));
    }

    /**
     * @dataProvider provideProperties
     */
    public function testDateStartRejectsTime(string $add, string $name): void
    {
        $event = (new Event())->{$add}(new DateTime(new DateTimeImmutable(), false))->setOccurrence(new SingleDay(new Date()));

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($name);
        self::properties($event);
    }

    /**
     * @dataProvider provideProperties
     */
    public function testTimedStartRejectsDate(string $add, string $name): void
    {
        $event = (new Event())->setOccurrence(new StartOnly(new DateTime(new DateTimeImmutable(), true)))->{$add}(new Date());

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($name);
        self::properties($event);
    }

    /**
     * @return string[]
     */
    private static function properties(Event $event): array
    {
        $component = (string) (new EventFactory())->createComponent($event);

        return array_slice(explode(ContentLine::LINE_SEPARATOR, $component), 3, -2);
    }
}
