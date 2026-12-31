<?php

/*
 * This file is part of the eluceo/iCal package.
 *
 * (c) 2026 Markus Poerschke <markus@poerschke.nrw>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Eluceo\iCal\Test\Integration;

use DateTimeImmutable;
use DateTimeZone;
use Eluceo\iCal\Domain\Entity\Calendar;
use Eluceo\iCal\Domain\Entity\Event;
use Eluceo\iCal\Domain\Entity\TimeZone;
use Eluceo\iCal\Domain\ValueObject\DateTime;
use Eluceo\iCal\Domain\ValueObject\TimeSpan;
use Eluceo\iCal\Domain\ValueObject\Timestamp;
use Eluceo\iCal\Domain\ValueObject\UniqueIdentifier;
use Eluceo\iCal\Presentation\Factory\CalendarFactory;
use Eluceo\iCal\Presentation\Parser\RecurrenceRuleParser;
use PHPUnit\Framework\TestCase;

final class EventRecurrenceTest extends TestCase
{
    public function testCalendarWithRescheduledMeetings(): void
    {
        $zone = new DateTimeZone('Europe/Berlin');
        $start = new DateTimeImmutable('2030-01-03 09:00', $zone);
        $rule = (new RecurrenceRuleParser())->parse('BYDAY=TH;UNTIL=20300228T080000Z;FREQ=WEEKLY');
        $event = (new Event(new UniqueIdentifier('meetings@example.org')))
            ->touch(new Timestamp(new DateTimeImmutable('2029-12-01 12:00 UTC')))
            ->setOccurrence(new TimeSpan(new DateTime($start, true), new DateTime($start->modify('+1 hour'), true)))
            ->setRecurrenceRule($rule);

        foreach (['2030-01-10', '2030-01-17', '2030-01-24', '2030-01-31'] as $date) {
            $meeting = new DateTimeImmutable($date . ' 09:00', $zone);
            $event->addExceptionDate(new DateTime($meeting, true))
                ->addRecurrenceDate(new DateTime($meeting->modify('+1 day'), true));
        }
        $event->addRecurrenceDate(new DateTime(new DateTimeImmutable('2030-02-04 10:00 UTC'), true));

        $calendar = new Calendar([$event]);
        $calendar->addTimeZone(TimeZone::createFromPhpDateTimeZone(
            $zone,
            new DateTimeImmutable('2030-01-01', $zone),
            new DateTimeImmutable('2030-03-01', $zone),
        ));

        $expected = implode("\r\n", [
            'BEGIN:VCALENDAR',
            'PRODID:-//eluceo/ical//2.0/EN',
            'VERSION:2.0',
            'CALSCALE:GREGORIAN',
            'BEGIN:VEVENT',
            'UID:meetings@example.org',
            'DTSTAMP:20291201T120000Z',
            'DTSTART;TZID=Europe/Berlin:20300103T090000',
            'DTEND;TZID=Europe/Berlin:20300103T100000',
            'RRULE:FREQ=WEEKLY;UNTIL=20300228T080000Z;BYDAY=TH',
            'EXDATE;TZID=Europe/Berlin:20300110T090000,20300117T090000,20300124T090000,2',
            ' 0300131T090000',
            'RDATE;TZID=Europe/Berlin:20300111T090000,20300118T090000,20300125T090000,20',
            ' 300201T090000',
            'RDATE:20300204T100000Z',
            'END:VEVENT',
            'BEGIN:VTIMEZONE',
            'TZID:Europe/Berlin',
            'BEGIN:STANDARD',
            'DTSTART:20300101T000000',
            'TZNAME:CET',
            'TZOFFSETTO:+0100',
            'TZOFFSETFROM:+0100',
            'END:STANDARD',
            'END:VTIMEZONE',
            'END:VCALENDAR',
            '',
        ]);

        self::assertSame($expected, (string) (new CalendarFactory())->createCalendar($calendar));
    }
}
