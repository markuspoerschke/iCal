<?php

/*
 * This file is part of the eluceo/iCal package.
 *
 * (c) 2027 Markus Poerschke <markus@poerschke.nrw>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Eluceo\iCal\Unit\Domain\Entity;

use DateInterval;
use Eluceo\iCal\Domain\Entity\Calendar;
use Eluceo\iCal\Domain\Entity\Todo;
use Eluceo\iCal\Domain\Enum\CalendarMethod;
use PHPUnit\Framework\TestCase;

class CalendarTest extends TestCase
{
    /**
     * @covers \Eluceo\iCal\Domain\Entity\Calendar::getMethod
     * @covers \Eluceo\iCal\Domain\Entity\Calendar::hasMethod
     * @covers \Eluceo\iCal\Domain\Entity\Calendar::setMethod
     */
    public function testGetSetMethod(): void
    {
        $calendar = new Calendar();

        self::assertFalse($calendar->hasMethod());

        $method = CalendarMethod::REQUEST();
        self::assertSame($calendar, $calendar->setMethod($method));
        self::assertTrue($calendar->hasMethod());
        self::assertSame($method, $calendar->getMethod());

        $calendar->setMethod(CalendarMethod::CANCEL());
        self::assertSame(CalendarMethod::CANCEL(), $calendar->getMethod());
    }

    /**
     * @covers \Eluceo\iCal\Domain\Entity\Calendar::hasMethod
     * @covers \Eluceo\iCal\Domain\Entity\Calendar::unsetMethod
     */
    public function testUnsetMethod(): void
    {
        $calendar = new Calendar();
        $calendar->setMethod(CalendarMethod::REQUEST());

        self::assertSame($calendar, $calendar->unsetMethod());
        self::assertFalse($calendar->hasMethod());

        self::assertSame($calendar, $calendar->unsetMethod());
        self::assertFalse($calendar->hasMethod());
    }

    public static function provideGetSetPublishedTTLTestData(): array
    {
        return [
            [new DateInterval('P1W')],
            [null],
        ];
    }

    /**
     * @dataProvider provideGetSetPublishedTTLTestData
     *
     * @covers \Eluceo\iCal\Domain\Entity\Calendar::getPublishedTTL
     * @covers \Eluceo\iCal\Domain\Entity\Calendar::setPublishedTTL
     *
     * @param ?DateInterval $ttl
     */
    public function testGetSetPublishedTTL($ttl): void
    {
        $calendar = new Calendar();
        $calendar->setPublishedTTL($ttl);
        self::assertSame($calendar->getPublishedTTL(), $ttl);
    }

    /**
     * @covers \Eluceo\iCal\Domain\Entity\Calendar::getRefreshInterval
     * @covers \Eluceo\iCal\Domain\Entity\Calendar::setRefreshInterval
     */
    public function testGetSetRefreshInterval(): void
    {
        $calendar = new Calendar();
        self::assertNull($calendar->getRefreshInterval());

        $interval = new DateInterval('P1W');
        self::assertSame($calendar, $calendar->setRefreshInterval($interval));
        self::assertSame($interval, $calendar->getRefreshInterval());

        self::assertSame($calendar, $calendar->setRefreshInterval(null));
        self::assertNull($calendar->getRefreshInterval());
    }

    /**
     * @covers \Eluceo\iCal\Domain\Entity\Calendar::getCalName
     * @covers \Eluceo\iCal\Domain\Entity\Calendar::setCalName
     * @covers \Eluceo\iCal\Domain\Entity\Calendar::hasCalName
     * @covers \Eluceo\iCal\Domain\Entity\Calendar::unsetCalName
     */
    public function testGetSetCalName(): void
    {
        $calendar = new Calendar();

        self::assertFalse($calendar->hasCalName());

        $calendar->setCalName('Team Calendar');

        self::assertTrue($calendar->hasCalName());
        self::assertSame('Team Calendar', $calendar->getCalName());

        self::assertSame($calendar, $calendar->unsetCalName());
        self::assertFalse($calendar->hasCalName());
    }

    /**
     * @covers \Eluceo\iCal\Domain\Entity\Calendar::getCalDescription
     * @covers \Eluceo\iCal\Domain\Entity\Calendar::setCalDescription
     * @covers \Eluceo\iCal\Domain\Entity\Calendar::hasCalDescription
     * @covers \Eluceo\iCal\Domain\Entity\Calendar::unsetCalDescription
     */
    public function testGetSetCalDescription(): void
    {
        $calendar = new Calendar();

        self::assertFalse($calendar->hasCalDescription());

        $calendar->setCalDescription('Team availability calendar');

        self::assertTrue($calendar->hasCalDescription());
        self::assertSame('Team availability calendar', $calendar->getCalDescription());

        self::assertSame($calendar, $calendar->unsetCalDescription());
        self::assertFalse($calendar->hasCalDescription());
    }

    /**
     * @covers \Eluceo\iCal\Domain\Entity\Calendar::addTodo
     * @covers \Eluceo\iCal\Domain\Entity\Calendar::getTodos
     */
    public function testAddAndGetTodos(): void
    {
        $calendar = new Calendar();
        $todo = new Todo();

        $calendar->addTodo($todo);

        self::assertSame([$todo], $calendar->getTodos());
    }
}
