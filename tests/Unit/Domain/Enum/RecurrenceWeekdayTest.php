<?php

/*
 * This file is part of the eluceo/iCal package.
 *
 * (c) 2027 Markus Poerschke <markus@poerschke.nrw>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Eluceo\iCal\Unit\Domain\Enum;

use Eluceo\iCal\Domain\Enum\RecurrenceWeekday;
use PHPUnit\Framework\TestCase;

class RecurrenceWeekdayTest extends TestCase
{
    /**
     * @dataProvider provideWeekdays
     */
    public function testSameInstanceIsReturnedOnEveryCall(string $method): void
    {
        self::assertSame(RecurrenceWeekday::{$method}(), RecurrenceWeekday::{$method}());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideWeekdays(): iterable
    {
        yield 'SUNDAY' => ['SUNDAY'];
        yield 'MONDAY' => ['MONDAY'];
        yield 'TUESDAY' => ['TUESDAY'];
        yield 'WEDNESDAY' => ['WEDNESDAY'];
        yield 'THURSDAY' => ['THURSDAY'];
        yield 'FRIDAY' => ['FRIDAY'];
        yield 'SATURDAY' => ['SATURDAY'];
    }
}
