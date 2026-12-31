<?php

/*
 * This file is part of the eluceo/iCal package.
 *
 * (c) 2026 Markus Poerschke <markus@poerschke.nrw>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Eluceo\iCal\Unit\Presentation\Parser;

use DateTimeImmutable;
use Eluceo\iCal\Domain\Entity\Event;
use Eluceo\iCal\Domain\ValueObject\Date;
use Eluceo\iCal\Domain\ValueObject\DateTime;
use Eluceo\iCal\Domain\ValueObject\Occurrence;
use Eluceo\iCal\Domain\ValueObject\SingleDay;
use Eluceo\iCal\Domain\ValueObject\StartOnly;
use Eluceo\iCal\Presentation\Component\Property\Value\RecurrenceRuleValue;
use Eluceo\iCal\Presentation\Factory\EventFactory;
use Eluceo\iCal\Presentation\Parser\RecurrenceRuleParser;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class RecurrenceRuleParserTest extends TestCase
{
    /**
     * @dataProvider provideRules
     */
    public function testRoundTrip(string $input, ?string $expected = null): void
    {
        $parser = new RecurrenceRuleParser();
        $rule = $parser->parse($input);
        $serialized = (string) new RecurrenceRuleValue($rule);

        self::assertSame($expected ?? $input, $serialized);
        self::assertEquals($rule, $parser->parse($serialized));
    }

    public static function provideRules(): iterable
    {
        yield ['FREQ=WEEKLY;INTERVAL=2;BYDAY=MO,WE'];
        yield ['FREQ=MONTHLY;BYDAY=-1FR'];
        yield ['FREQ=DAILY;COUNT=10'];
        yield ['FREQ=YEARLY;BYMONTH=1,6,12'];
        yield ['FREQ=WEEKLY;INTERVAL=1;COUNT=30'];
        yield ['FREQ=SECONDLY;BYSECOND=0,30,60'];
        yield ['FREQ=MINUTELY;BYMINUTE=0,20,40'];
        yield ['FREQ=HOURLY;BYHOUR=9,10,11'];
        yield ['FREQ=MONTHLY;BYMONTHDAY=2,3,4,5,6,7,8'];
        yield ['FREQ=YEARLY;BYDAY=MO,+1WE,-53SU;BYYEARDAY=-366,1,366'];
        yield ['FREQ=YEARLY;WKST=SU;BYDAY=MO,WE;BYWEEKNO=-53,1,53;BYSETPOS=1,-1'];
        yield ['bysetpos=-1;byday=mo,tu,we,th,fr;freq=Monthly', 'FREQ=MONTHLY;BYDAY=MO,TU,WE,TH,FR;BYSETPOS=-1'];
        yield ['bYday=mo,we;wkst=fr;interval=02;FREQ=weekly', 'FREQ=WEEKLY;INTERVAL=2;WKST=FR;BYDAY=MO,WE'];
        yield ['COUNT=030;FREQ=WEEKLY;INTERVAL=1', 'FREQ=WEEKLY;INTERVAL=1;COUNT=30'];
        yield ['FREQ=YEARLY;BYMONTHDAY=+01,-31;BYMONTH=06', 'FREQ=YEARLY;BYMONTHDAY=1,-31;BYMONTH=6'];
        yield ['FREQ=DAILY;UNTIL=20320229'];
        yield ['FREQ=DAILY;UNTIL=20300103T090000'];
        yield ['until=20300103t080000z;freq=daily', 'FREQ=DAILY;UNTIL=20300103T080000Z'];
        yield ['FREQ=DAILY;COUNT=' . PHP_INT_MAX];
    }

    public function testFloatingTimeInLocalClockGapIsPreserved(): void
    {
        $original = date_default_timezone_get();
        try {
            date_default_timezone_set('Europe/Berlin');
            $input = 'FREQ=DAILY;UNTIL=20300331T023000';
            $rule = (new RecurrenceRuleParser())->parse($input);
            self::assertSame($input, (string) new RecurrenceRuleValue($rule));
        } finally {
            date_default_timezone_set($original);
        }
    }

    /**
     * @dataProvider provideMalformedRules
     */
    public function testRejectsMalformedRules(string $input): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new RecurrenceRuleParser())->parse($input);
    }

    public static function provideMalformedRules(): iterable
    {
        foreach ([
            '', 'COUNT=1', 'FREQ=', 'FREQ=DAILYY', 'FREQ= DAILY', 'FREQ==DAILY', 'RRULE:FREQ=DAILY',
            'FREQ=DAILY;', ';FREQ=DAILY', 'FREQ=DAILY;;COUNT=1', 'FREQ=DAILY;freq=DAILY',
            'FREQ=DAILY;COUNT=1;count=2', 'FREQ=DAILY;BYDAY=MO;BYDAY=WE',
            'FREQ=DAILY;COUNT=10;UNTIL=20300103', 'UNTIL=20300103;COUNT=1;FREQ=DAILY',
            'FREQ=YEARLY;BYYEARDAY=-367', 'FREQ=YEARLY;BYWEEKNO=0', 'FREQ=YEARLY;BYWEEKNO=54',
            'FREQ=WEEKLY;BYMONTHDAY=1', 'FREQ=MONTHLY;BYYEARDAY=1', 'FREQ=MONTHLY;BYWEEKNO=1',
            'FREQ=YEARLY;BYWEEKNO=1;BYDAY=+1MO', 'FREQ=YEARLY;BYDAY=-1SU;BYWEEKNO=2',
            "FREQ=DAILY\r\nEXDATE:20300103", "FREQ=DAILY\n", "FREQ=\rDAILY", "FREQ=DAILY\0",
            "FREQ=DAILY;BYDAY=MO\t", "FREQ=DAILY\x7f",
        ] as $rule) {
            yield [$rule];
        }

        foreach ([
            'EXRULE=DAILY', 'RSCALE=GREGORIAN', 'SKIP=FORWARD', 'X-TEST=1', 'RDATE=20300103',
            'COUNT', 'COUNT=', 'COUNT=0', 'COUNT=-1', 'COUNT=+1', 'COUNT=1.5', 'COUNT=1E2',
            'COUNT=' . PHP_INT_MAX . '0', 'INTERVAL=0', 'INTERVAL=+2', 'INTERVAL=1,2',
            'INTERVAL=999999999999999999999999999', 'WKST=1MO', 'WKST=XY', 'WKST=MO,WE',
            'BYDAY=+MO', 'BYDAY=-FR', 'BYDAY=54MO', 'BYDAY=0MO', 'BYDAY=TU,', 'BYDAY=,MO',
            'BYDAY=MO,,WE', 'BYDAY=1MO', 'BYDAY=MO, WE', 'BYDAY=XX',
            'BYMONTHDAY=,1', 'BYMONTHDAY=1,,2', 'BYMONTHDAY=32', 'BYMONTHDAY=+001',
            'BYYEARDAY=367', 'BYWEEKNO=-54', 'BYMONTH=0', 'BYMONTH=+1', 'BYMONTH=001',
            'BYMONTH=1,', 'BYMONTH=1.0', 'BYSETPOS=1', 'BYMONTH=1;BYSETPOS=0',
            'BYHOUR=24', 'BYHOUR=-1', 'BYMINUTE=60', 'BYMINUTE=1,2,', 'BYSECOND=61',
            'BYSECOND=+1', 'BYSECOND=000', 'BYSECOND=99999999999999999999999999',
        ] as $part) {
            yield ['FREQ=DAILY;' . $part];
        }

        foreach ([
            '20300229', '20300431', '20301301', '20300000', '00000101', '2030-01-03',
            '20300103Z', '20300103T0900', '20300103T240000', '20300103T096000Z',
            '20300103T090061', '20300229T090000Z', '20300103T090000+0100',
            '20300103T090000ZZ', '20300103T090000X', '20300103T090000Zgarbage',
        ] as $until) {
            yield ['FREQ=DAILY;UNTIL=' . $until];
        }
    }

    /**
     * @dataProvider provideStarts
     */
    public function testParsedCutoffMustMatchEvent(Occurrence $start, string $until, bool $compatible): void
    {
        $input = 'FREQ=DAILY;UNTIL=' . $until;
        $event = (new Event())->setRecurrenceRule((new RecurrenceRuleParser())->parse($input))->setOccurrence($start);

        if (!$compatible) {
            $this->expectException(InvalidArgumentException::class);
            $this->expectExceptionMessage('UNTIL');
        }

        self::assertStringContainsString('RRULE:' . $input . "\r\n", (string) (new EventFactory())->createComponent($event));
    }

    public static function provideStarts(): iterable
    {
        $begin = new DateTimeImmutable('2030-01-01 09:00 Europe/Berlin');
        $starts = [
            new SingleDay(new Date($begin)),
            new StartOnly(new DateTime($begin, false)),
            new StartOnly(new DateTime($begin, true)),
        ];

        foreach ($starts as $index => $start) {
            foreach (['20300103', '20300103T090000', '20300103T080000Z'] as $type => $until) {
                yield [$start, $until, $index === $type];
            }
        }
    }
}
