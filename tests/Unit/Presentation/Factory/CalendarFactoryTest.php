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
use Eluceo\iCal\Domain\Entity\TimeZone;
use Eluceo\iCal\Domain\Entity\Todo;
use Eluceo\iCal\Domain\Enum\CalendarMethod;
use Eluceo\iCal\Domain\Enum\EventStatus;
use Eluceo\iCal\Domain\Enum\TimeZoneTransitionType;
use Eluceo\iCal\Domain\ValueObject\DateTime;
use Eluceo\iCal\Domain\ValueObject\TimeSpan;
use Eluceo\iCal\Domain\ValueObject\Timestamp;
use Eluceo\iCal\Domain\ValueObject\TimeZoneTransition;
use Eluceo\iCal\Domain\ValueObject\UniqueIdentifier;
use Eluceo\iCal\Presentation\ContentLine;
use Eluceo\iCal\Presentation\Factory\CalendarFactory;
use Generator;
use InvalidArgumentException;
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

    public static function calendarMethodProvider(): array
    {
        return [
            [CalendarMethod::PUBLISH(), 'PUBLISH'],
            [CalendarMethod::REQUEST(), 'REQUEST'],
            [CalendarMethod::REPLY(), 'REPLY'],
            [CalendarMethod::ADD(), 'ADD'],
            [CalendarMethod::CANCEL(), 'CANCEL'],
            [CalendarMethod::REFRESH(), 'REFRESH'],
            [CalendarMethod::COUNTER(), 'COUNTER'],
            [CalendarMethod::DECLINECOUNTER(), 'DECLINECOUNTER'],
        ];
    }

    /**
     * @dataProvider calendarMethodProvider
     */
    public function testRenderWithMethod(CalendarMethod $method, string $value): void
    {
        $event = (new Event(new UniqueIdentifier('event1')))
            ->touch(new Timestamp(new DateTimeImmutable('2019-11-10 11:22:33 UTC')));
        $calendar = new Calendar([$event]);
        $calendar->setCalName('Team Calendar')->setMethod($method);

        $expected = implode(ContentLine::LINE_SEPARATOR, [
            'BEGIN:VCALENDAR',
            'PRODID:-//eluceo/ical//2.0/EN',
            'VERSION:2.0',
            'CALSCALE:GREGORIAN',
            'METHOD:' . $value,
            'NAME:Team Calendar',
            'X-WR-CALNAME:Team Calendar',
            'BEGIN:VEVENT',
            'UID:event1',
            'DTSTAMP:20191110T112233Z',
            'END:VEVENT',
            'END:VCALENDAR',
            '',
        ]);

        self::assertSame($expected, (string) (new CalendarFactory())->createCalendar($calendar));
    }

    public function testRenderWithMultipleEventsPublishesMethodOnce(): void
    {
        $calendar = new Calendar([new Event(), new Event()]);
        $calendar->setMethod(CalendarMethod::PUBLISH());

        $rendered = (string) (new CalendarFactory())->createCalendar($calendar);

        self::assertSame(2, substr_count($rendered, 'BEGIN:VEVENT'));
        self::assertSame(1, substr_count($rendered, 'METHOD:'));
        self::assertStringContainsString('METHOD:PUBLISH' . ContentLine::LINE_SEPARATOR . 'BEGIN:VEVENT', $rendered);
    }

    public function testRenderWithReplacedMethod(): void
    {
        $todo = (new Todo(new UniqueIdentifier('todo1')))
            ->touch(new Timestamp(new DateTimeImmutable('2019-11-10 11:22:33 UTC')));
        $calendar = new Calendar();
        $calendar->addTodo($todo);
        $calendar->setMethod(CalendarMethod::PUBLISH())->setMethod(CalendarMethod::REQUEST());

        $expected = implode(ContentLine::LINE_SEPARATOR, [
            'BEGIN:VCALENDAR',
            'PRODID:-//eluceo/ical//2.0/EN',
            'VERSION:2.0',
            'CALSCALE:GREGORIAN',
            'METHOD:REQUEST',
            'BEGIN:VTODO',
            'UID:todo1',
            'DTSTAMP:20191110T112233Z',
            'END:VTODO',
            'END:VCALENDAR',
            '',
        ]);

        self::assertSame($expected, (string) (new CalendarFactory())->createCalendar($calendar));
    }

    public function testRenderWithCancelMethodAndCancelledEvent(): void
    {
        $event = (new Event(new UniqueIdentifier('event1')))
            ->touch(new Timestamp(new DateTimeImmutable('2019-11-10 11:22:33 UTC')))
            ->setStatus(EventStatus::CANCELLED());
        $calendar = new Calendar([$event]);
        $calendar->setMethod(CalendarMethod::CANCEL());

        $expected = implode(ContentLine::LINE_SEPARATOR, [
            'BEGIN:VCALENDAR',
            'PRODID:-//eluceo/ical//2.0/EN',
            'VERSION:2.0',
            'CALSCALE:GREGORIAN',
            'METHOD:CANCEL',
            'BEGIN:VEVENT',
            'UID:event1',
            'DTSTAMP:20191110T112233Z',
            'STATUS:CANCELLED',
            'END:VEVENT',
            'END:VCALENDAR',
            '',
        ]);

        self::assertSame($expected, (string) (new CalendarFactory())->createCalendar($calendar));
    }

    public function testRenderAfterUnsettingMethodKeepsEventStatus(): void
    {
        $event = (new Event())->setStatus(EventStatus::CANCELLED());
        $calendar = new Calendar([$event]);
        $calendar->setMethod(CalendarMethod::CANCEL())->unsetMethod();

        $rendered = (string) (new CalendarFactory())->createCalendar($calendar);

        self::assertStringNotContainsString('METHOD:', $rendered);
        self::assertStringContainsString('STATUS:CANCELLED', $rendered);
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

    public function testRenderWithTodos()
    {
        $currentTime = new Timestamp(
            DateTimeImmutable::createFromFormat(
                'Y-m-d H:i:s',
                '2019-11-10 11:22:33',
                new DateTimeZone('UTC')
            )
        );
        $calendar = new Calendar();
        $calendar
            ->addTodo((new Todo(new UniqueIdentifier('todo1')))->touch($currentTime))
            ->addTodo((new Todo(new UniqueIdentifier('todo2')))->touch($currentTime));
        $calendar->setProductIdentifier('-//test/ical//2.0/EN');

        $expected = implode(ContentLine::LINE_SEPARATOR, [
            'BEGIN:VCALENDAR',
            'PRODID:-//test/ical//2.0/EN',
            'VERSION:2.0',
            'CALSCALE:GREGORIAN',
            'BEGIN:VTODO',
            'UID:todo1',
            'DTSTAMP:20191110T112233Z',
            'END:VTODO',
            'BEGIN:VTODO',
            'UID:todo2',
            'DTSTAMP:20191110T112233Z',
            'END:VTODO',
            'END:VCALENDAR',
            '',
        ]);

        self::assertSame($expected, (string) (new CalendarFactory())->createCalendar($calendar));
    }

    /**
     * RFC 5545 section 3.6.5 requires an individual VTIMEZONE component for
     * each unique time zone identifier, so time zones sharing the same
     * identifier are merged into a single component.
     */
    public function testRenderDeduplicatesTimeZonesWithSameTzid(): void
    {
        $calendar = new Calendar();
        $calendar->addTimeZone(TimeZone::createFromPhpDateTimeZone(
            new DateTimeZone('Europe/Berlin'),
            new DateTimeImmutable('2030-01-01 00:00:00', new DateTimeZone('Europe/Berlin')),
            new DateTimeImmutable('2031-01-01 00:00:00', new DateTimeZone('Europe/Berlin'))
        ));
        $calendar->addTimeZone(TimeZone::createFromPhpDateTimeZone(
            new DateTimeZone('Europe/Berlin'),
            new DateTimeImmutable('2030-01-01 00:00:00', new DateTimeZone('Europe/Berlin')),
            new DateTimeImmutable('2031-01-01 00:00:00', new DateTimeZone('Europe/Berlin'))
        ));

        $rendered = (string) (new CalendarFactory())->createCalendar($calendar);

        self::assertSame(1, substr_count($rendered, 'BEGIN:VTIMEZONE'));
        self::assertSame(1, substr_count($rendered, 'TZID:Europe/Berlin'));
    }

    /**
     * Time zones sharing the same identifier are merged into a single
     * VTIMEZONE component, so the transitions of every added time zone are
     * part of the rendered component.
     */
    public function testMergeTransitionsOfTimeZonesWithSameTzidAndDifferentRanges(): void
    {
        $calendar = new Calendar();
        $calendar->addTimeZone($this->createTimeZoneWithTransitions('Custom/Zone',
            new TimeZoneTransition(TimeZoneTransitionType::STANDARD(), new DateTimeImmutable('2026-01-01 00:00:00 UTC'), 3600, 3600, 'CET'),
            new TimeZoneTransition(TimeZoneTransitionType::DAYLIGHT(), new DateTimeImmutable('2026-03-29 01:00:00 UTC'), 3600, 7200, 'CEST'),
        ));
        $calendar->addTimeZone($this->createTimeZoneWithTransitions('Custom/Zone',
            new TimeZoneTransition(TimeZoneTransitionType::STANDARD(), new DateTimeImmutable('2030-10-27 02:00:00 UTC'), 7200, 3600, 'CET'),
            new TimeZoneTransition(TimeZoneTransitionType::DAYLIGHT(), new DateTimeImmutable('2031-03-30 01:00:00 UTC'), 3600, 7200, 'CEST'),
        ));

        $rendered = (string) (new CalendarFactory())->createCalendar($calendar);

        self::assertSame(1, substr_count($rendered, 'BEGIN:VTIMEZONE'));
        self::assertSame(1, substr_count($rendered, 'TZID:Custom/Zone'));
        self::assertSame(2, substr_count($rendered, 'BEGIN:STANDARD'));
        self::assertSame(2, substr_count($rendered, 'BEGIN:DAYLIGHT'));
        self::assertSame(1, substr_count($rendered, 'DTSTART:20260101T010000'));
        self::assertSame(1, substr_count($rendered, 'DTSTART:20310330T020000'));
    }

    /**
     * Overlapping ranges of time zones sharing the same identifier must not
     * lead to duplicated observances within the merged VTIMEZONE component.
     * When two time zones contain a transition for the same instant, the
     * transition of the first added time zone wins.
     */
    public function testMergedTimeZonesWithSameTzidDoNotContainDuplicatedTransitions(): void
    {
        $calendar = new Calendar();
        $calendar->addTimeZone($this->createTimeZoneWithTransitions('Custom/Zone',
            new TimeZoneTransition(TimeZoneTransitionType::STANDARD(), new DateTimeImmutable('2026-01-01 00:00:00 UTC'), 3600, 3600, 'CET'),
            new TimeZoneTransition(TimeZoneTransitionType::DAYLIGHT(), new DateTimeImmutable('2026-03-29 01:00:00 UTC'), 3600, 7200, 'CEST'),
        ));
        $calendar->addTimeZone($this->createTimeZoneWithTransitions('Custom/Zone',
            new TimeZoneTransition(TimeZoneTransitionType::DAYLIGHT(), new DateTimeImmutable('2026-03-29 01:00:00 UTC'), 3600, 7200, 'CEST2'),
            new TimeZoneTransition(TimeZoneTransitionType::STANDARD(), new DateTimeImmutable('2030-10-27 02:00:00 UTC'), 7200, 3600, 'CET'),
        ));

        $rendered = (string) (new CalendarFactory())->createCalendar($calendar);

        self::assertSame(1, substr_count($rendered, 'BEGIN:VTIMEZONE'));
        self::assertSame(2, substr_count($rendered, 'BEGIN:STANDARD'));
        self::assertSame(1, substr_count($rendered, 'BEGIN:DAYLIGHT'));
        self::assertSame(1, substr_count($rendered, 'DTSTART:20260329T020000'));
        self::assertSame(1, substr_count($rendered, 'TZNAME:CEST'));
        self::assertSame(0, substr_count($rendered, 'TZNAME:CEST2'));
    }

    /**
     * Time zones that are added to the calendar while the events (for example
     * coming from a generator) are iterated during rendering must show up as
     * VTIMEZONE components as well.
     */
    public function testRenderIncludesTimeZonesAddedWhileIteratingEventGenerator(): void
    {
        $generateEvents = static function () use (&$calendar): Generator {
            $timeZone = new DateTimeZone('Europe/Berlin');

            foreach (['2026-01-15', '2026-07-15'] as $date) {
                $start = new DateTimeImmutable($date . ' 10:00:00', $timeZone);
                $end = new DateTimeImmutable($date . ' 11:00:00', $timeZone);
                $event = (new Event())->setOccurrence(new TimeSpan(
                    new DateTime($start, true),
                    new DateTime($end, true)
                ));

                $calendar->addTimeZone(TimeZone::createFromPhpDateTimeZone($timeZone, $start, $end));
                yield $event;
            }
        };
        $calendar = new Calendar($generateEvents());

        $rendered = (string) (new CalendarFactory())->createCalendar($calendar);

        self::assertSame(2, substr_count($rendered, 'BEGIN:VEVENT'));
        self::assertSame(1, substr_count($rendered, 'DTSTART;TZID=Europe/Berlin:20260115T100000'));
        self::assertSame(1, substr_count($rendered, 'DTSTART;TZID=Europe/Berlin:20260715T100000'));
        self::assertSame(1, substr_count($rendered, 'BEGIN:VTIMEZONE'));
        self::assertSame(1, substr_count($rendered, 'TZID:Europe/Berlin'));
        self::assertSame(1, substr_count($rendered, 'BEGIN:STANDARD'));
        self::assertSame(1, substr_count($rendered, 'BEGIN:DAYLIGHT'));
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

    public static function refreshIntervalProvider(): array
    {
        return [
            [new DateInterval('P1W'), 'P7D'],
            [new DateInterval('PT2H'), 'PT2H'],
            [new DateInterval('PT30M'), 'PT30M'],
        ];
    }

    /**
     * @dataProvider refreshIntervalProvider
     *
     * @covers \Eluceo\iCal\Presentation\Factory\CalendarFactory::createCalendar
     */
    public function testRenderWithRefreshInterval(DateInterval $interval, string $value): void
    {
        $calendar = new Calendar();
        $calendar->setRefreshInterval(new DateInterval('P1D'))
            ->setRefreshInterval($interval);
        $expected = implode(ContentLine::LINE_SEPARATOR, [
            'BEGIN:VCALENDAR',
            'PRODID:' . $calendar->getProductIdentifier(),
            'VERSION:2.0',
            'CALSCALE:GREGORIAN',
            'REFRESH-INTERVAL;VALUE=DURATION:' . $value,
            'END:VCALENDAR',
            '',
        ]);

        self::assertSame($expected, (string) (new CalendarFactory())->createCalendar($calendar));
    }

    public static function invalidRefreshIntervalProvider(): array
    {
        $inverted = new DateInterval('PT1H');
        $inverted->invert = 1;

        return [
            'zero' => [new DateInterval('PT0S')],
            'inverted' => [$inverted],
            'negative minutes' => [DateInterval::createFromDateString('-15 minutes')],
        ];
    }

    /**
     * @dataProvider invalidRefreshIntervalProvider
     *
     * @covers \Eluceo\iCal\Presentation\Factory\CalendarFactory::createCalendar
     */
    public function testRejectsInvalidRefreshInterval(DateInterval $interval): void
    {
        $calendar = (new Calendar())->setRefreshInterval($interval);

        $this->expectException(InvalidArgumentException::class);
        (new CalendarFactory())->createCalendar($calendar);
    }

    public function testRefreshIntervalIsCapturedWhenCreatingTheComponent(): void
    {
        $interval = new DateInterval('PT1S');
        $calendar = (new Calendar())->setRefreshInterval($interval);
        $factory = new CalendarFactory();
        $component = $factory->createCalendar($calendar);

        $interval->invert = 1;
        self::assertStringContainsString('REFRESH-INTERVAL;VALUE=DURATION:PT1S', (string) $component);

        $this->expectException(InvalidArgumentException::class);
        $factory->createCalendar($calendar);
    }

    public function testRefreshIntervalIsIndependentOfPublishedTTL(): void
    {
        $calendar = new Calendar();
        $calendar->setRefreshInterval(DateInterval::createFromDateString('1 day'))
            ->setPublishedTTL(new DateInterval('PT2H'));

        $rendered = (string) (new CalendarFactory())->createCalendar($calendar);

        self::assertStringContainsString('REFRESH-INTERVAL;VALUE=DURATION:P1D', $rendered);
        self::assertStringContainsString('X-PUBLISHED-TTL:PT2H', $rendered);
    }

    /**
     * @covers \Eluceo\iCal\Presentation\Factory\CalendarFactory::createCalendar
     */
    public function testRenderWithCalNameAndDescription(): void
    {
        $calendar = new Calendar();
        $calendar->setCalName('Team, Europe');
        $calendar->setCalDescription("Holidays; absences\nOffice closures");
        $expected = implode(ContentLine::LINE_SEPARATOR, [
            'BEGIN:VCALENDAR',
            'PRODID:' . $calendar->getProductIdentifier(),
            'VERSION:2.0',
            'CALSCALE:GREGORIAN',
            'NAME:Team\, Europe',
            'X-WR-CALNAME:Team\, Europe',
            'DESCRIPTION:Holidays\; absences\nOffice closures',
            'X-WR-CALDESC:Holidays\; absences\nOffice closures',
            'END:VCALENDAR',
            '',
        ]);

        self::assertSame($expected, (string) (new CalendarFactory())->createCalendar($calendar));
    }

    private function createTimeZoneWithTransitions(string $timeZoneId, TimeZoneTransition ...$transitions): TimeZone
    {
        $timeZone = new TimeZone($timeZoneId);

        foreach ($transitions as $transition) {
            $timeZone->addTransition($transition);
        }

        return $timeZone;
    }
}
