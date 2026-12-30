<?php

/*
 * This file is part of the eluceo/iCal package.
 *
 * (c) 2026 Markus Poerschke <markus@poerschke.nrw>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Eluceo\iCal\Test\Unit\Presentation\Component\Property\Value;

use DateInterval;
use Eluceo\iCal\Presentation\Component\Property\Value\DurationValue;
use PHPUnit\Framework\TestCase;

class DurationValueTest extends TestCase
{
    /**
     * @dataProvider provideTestData
     */
    public function testDurationToString(DateInterval $duration, string $expected)
    {
        $actual = (new DurationValue($duration))->__toString();
        self::assertSame($expected, $actual);
    }

    public static function provideTestData()
    {
        yield '30 days' => [
            new DateInterval('P30D'),
            'P30D',
        ];

        yield '-30 days' => [
            DateInterval::createFromDateString('-30 days'),
            '-P30D',
        ];

        yield 'time based' => [
            new DateInterval('PT10H20M30S'),
            'PT10H20M30S',
        ];

        yield '-15 minutes' => [
            DateInterval::createFromDateString('-15 minutes'),
            '-PT15M',
        ];

        yield 'days and time' => [
            new DateInterval('P1MT10H'),
            'P31DT10H',
        ];

        yield 'hours and seconds without minutes' => [
            new DateInterval('PT1H0M2S'),
            'PT1H0M2S',
        ];

        yield 'days, hours and seconds without minutes' => [
            new DateInterval('P1DT1H0M2S'),
            'P1DT1H0M2S',
        ];

        yield 'hours and minutes' => [
            new DateInterval('PT1H30M'),
            'PT1H30M',
        ];

        yield 'seconds only' => [
            new DateInterval('PT30S'),
            'PT30S',
        ];

        yield 'days and seconds' => [
            new DateInterval('P1DT2S'),
            'P1DT2S',
        ];

        yield 'event start' => [
            new DateInterval('PT0M'),
            'PT0S',
        ];
    }
}
