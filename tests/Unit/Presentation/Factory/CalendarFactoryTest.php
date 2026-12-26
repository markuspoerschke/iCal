<?php

/*
 * This file is part of the eluceo/iCal package.
 *
 * (c) 2026 Markus Poerschke <markus@poerschke.nrw>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Eluceo\iCal\Test\Unit\Presentation\Factory;

use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
use Eluceo\iCal\Domain\Entity\Calendar;
use Eluceo\iCal\Domain\Entity\Event;
use Eluceo\iCal\Domain\ValueObject\Timestamp;
use Eluceo\iCal\Domain\ValueObject\UniqueIdentifier;
use Eluceo\iCal\Presentation\ContentLine;
use Eluceo\iCal\Presentation\Factory\CalendarFactory;
use PHPUnit\Framework\TestCase;

class CalendarFactoryTest extends TestCase
{
    public function testRenderEmptyCalendar()
    {
        $calendar = new Calendar();
        $expected = implode(ContentLine::LINE_SEPARATOR, [
            'BEGIN:VCALENDAR',
            'PRODID:' . $calendar->getProductIdentifier(),
            'VERSION:2.0',
            'CALSCALE:GREGORIAN',
            'END:VCALENDAR',
            '',
        ]);

        self::assertSame($expected, (string) (new CalendarFactory())->createCalendar($calendar));
    }

    public function testRenderWithEvents()
    {
        $currentTime = new Timestamp(
            DateTimeImmutable::createFromFormat(
                'Y-m-d H:i:s',
                '2019-11-10 11:22:33',
                new DateTimeZone('UTC')
            )
        );
        $calendar = new Calendar(
            [
                (new Event(new UniqueIdentifier('event1')))->touch($currentTime),
                (new Event(new UniqueIdentifier('event2')))->touch($currentTime),
            ]
        );
        $calendar->setProductIdentifier('-//test/ical//2.0/EN');

        $expected = implode(ContentLine::LINE_SEPARATOR, [
            'BEGIN:VCALENDAR',
            'PRODID:-//test/ical//2.0/EN',
            'VERSION:2.0',
            'CALSCALE:GREGORIAN',
            'BEGIN:VEVENT',
            'UID:event1',
            'DTSTAMP:20191110T112233Z',
            'END:VEVENT',
            'BEGIN:VEVENT',
            'UID:event2',
            'DTSTAMP:20191110T112233Z',
            'END:VEVENT',
            'END:VCALENDAR',
            '',
        ]);

        self::assertSame($expected, (string) (new CalendarFactory())->createCalendar($calendar));
    }

    /**
     * RFC 5545 section 3.2.19 requires an individual VTIMEZONE component for
     * each unique TZID parameter value, so a time zone with an already
     * rendered TZID is not rendered again.
     */
    public function testRenderDeduplicatesTimeZonesWithSameTzid(): void
    {
        $calendar = new Calendar();
        $calendar->addTimeZone(\Eluceo\iCal\Domain\Entity\TimeZone::createFromPhpDateTimeZone(
            new DateTimeZone('Europe/Berlin'),
            new DateTimeImmutable('2030-01-01 00:00:00', new DateTimeZone('Europe/Berlin')),
            new DateTimeImmutable('2031-01-01 00:00:00', new DateTimeZone('Europe/Berlin'))
        ));
        $calendar->addTimeZone(\Eluceo\iCal\Domain\Entity\TimeZone::createFromPhpDateTimeZone(
            new DateTimeZone('Europe/Berlin'),
            new DateTimeImmutable('2030-01-01 00:00:00', new DateTimeZone('Europe/Berlin')),
            new DateTimeImmutable('2031-01-01 00:00:00', new DateTimeZone('Europe/Berlin'))
        ));

        $rendered = (string) (new CalendarFactory())->createCalendar($calendar);

        self::assertSame(1, substr_count($rendered, 'BEGIN:VTIMEZONE'));
        self::assertSame(1, substr_count($rendered, 'TZID:Europe/Berlin'));
    }

    /**
     * @covers \Eluceo\iCal\Presentation\Factory\CalendarFactory::createCalendar
     */
    public function testRenderWithPublishedTTL(): void
    {
        $calendar = new Calendar();
        $calendar->setPublishedTTL(new DateInterval('P1D'));
        $expected = implode(ContentLine::LINE_SEPARATOR, [
            'BEGIN:VCALENDAR',
            'PRODID:' . $calendar->getProductIdentifier(),
            'VERSION:2.0',
            'CALSCALE:GREGORIAN',
            'X-PUBLISHED-TTL:P1D',
            'END:VCALENDAR',
            '',
        ]);

        self::assertSame($expected, (string) (new CalendarFactory())->createCalendar($calendar));
    }

    /**
     * @covers \Eluceo\iCal\Presentation\Factory\CalendarFactory::createCalendar
     */
    public function testRenderWithCalNameAndDescription(): void
    {
        $calendar = new Calendar();
        $calendar->setCalName('Team Calendar');
        $calendar->setCalDescription('Team availability calendar');
        $expected = implode(ContentLine::LINE_SEPARATOR, [
            'BEGIN:VCALENDAR',
            'PRODID:' . $calendar->getProductIdentifier(),
            'VERSION:2.0',
            'CALSCALE:GREGORIAN',
            'X-WR-CALNAME:Team Calendar',
            'X-WR-CALDESC:Team availability calendar',
            'END:VCALENDAR',
            '',
        ]);

        self::assertSame($expected, (string) (new CalendarFactory())->createCalendar($calendar));
    }
}
