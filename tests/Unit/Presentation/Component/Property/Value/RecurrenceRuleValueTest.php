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

use DateTimeImmutable;
use DateTimeZone;
use Eluceo\iCal\Domain\Enum\RecurrenceFrequency;
use Eluceo\iCal\Domain\Enum\RecurrenceWeekday;
use Eluceo\iCal\Domain\ValueObject\Date;
use Eluceo\iCal\Domain\ValueObject\DateTime;
use Eluceo\iCal\Domain\ValueObject\RecurrenceRule;
use Eluceo\iCal\Domain\ValueObject\Timestamp;
use Eluceo\iCal\Presentation\Component\Property\Value\RecurrenceRuleValue;
use PHPUnit\Framework\TestCase;

class RecurrenceRuleValueTest extends TestCase
{
    /**
     * @dataProvider provideTokens
     */
    public function testFrequencyAndWeekStartTokens(RecurrenceFrequency $frequency, RecurrenceWeekday $day, string $expected): void
    {
        $rule = (new RecurrenceRule($frequency))->setWeekStartDay($day);

        self::assertSame($expected, (string) new RecurrenceRuleValue($rule));
    }

    public static function provideTokens(): iterable
    {
        yield [RecurrenceFrequency::SECONDLY(), RecurrenceWeekday::SUNDAY(), 'FREQ=SECONDLY;WKST=SU'];
        yield [RecurrenceFrequency::MINUTELY(), RecurrenceWeekday::MONDAY(), 'FREQ=MINUTELY;WKST=MO'];
        yield [RecurrenceFrequency::HOURLY(), RecurrenceWeekday::TUESDAY(), 'FREQ=HOURLY;WKST=TU'];
        yield [RecurrenceFrequency::DAILY(), RecurrenceWeekday::WEDNESDAY(), 'FREQ=DAILY;WKST=WE'];
        yield [RecurrenceFrequency::WEEKLY(), RecurrenceWeekday::THURSDAY(), 'FREQ=WEEKLY;WKST=TH'];
        yield [RecurrenceFrequency::MONTHLY(), RecurrenceWeekday::FRIDAY(), 'FREQ=MONTHLY;WKST=FR'];
        yield [RecurrenceFrequency::YEARLY(), RecurrenceWeekday::SATURDAY(), 'FREQ=YEARLY;WKST=SA'];
    }

    public function testSimpleYearlyFrequency(): void
    {
        $rule = new RecurrenceRule(RecurrenceFrequency::YEARLY());
        $value = new RecurrenceRuleValue($rule);

        self::assertSame('FREQ=YEARLY', (string) $value);
    }

    public function testMonthlyWithInterval(): void
    {
        $rule = (new RecurrenceRule(RecurrenceFrequency::MONTHLY()))
            ->setInterval(2);
        $value = new RecurrenceRuleValue($rule);

        self::assertSame('FREQ=MONTHLY;INTERVAL=2', (string) $value);
    }

    public function testWeeklyWithCount(): void
    {
        $rule = (new RecurrenceRule(RecurrenceFrequency::WEEKLY()))
            ->setCount(10);
        $value = new RecurrenceRuleValue($rule);

        self::assertSame('FREQ=WEEKLY;COUNT=10', (string) $value);
    }

    public function testDailyWithUntil(): void
    {
        $rule = (new RecurrenceRule(RecurrenceFrequency::DAILY()))
            ->setUntil(new Timestamp(self::createDateTime('2030-12-31 23:59:59')));
        $value = new RecurrenceRuleValue($rule);

        self::assertSame('FREQ=DAILY;UNTIL=20301231T235959Z', (string) $value);
    }

    public function testUntilIsRenderedAsDateValue(): void
    {
        $rule = (new RecurrenceRule(RecurrenceFrequency::DAILY()))
            ->setUntil(new Date(self::createDateTime('2030-12-31 23:59:59')));
        $value = new RecurrenceRuleValue($rule, new Date(self::createDateTime('2030-01-01 00:00:00')));

        self::assertSame('FREQ=DAILY;UNTIL=20301231', (string) $value);
    }

    public function testUntilAsDateValueIsNotConvertedToUtc(): void
    {
        $until = self::createDateTime('2030-12-31 19:00:00', 'America/New_York');

        $rule = (new RecurrenceRule(RecurrenceFrequency::DAILY()))->setUntil(new Date($until));

        self::assertSame('FREQ=DAILY;UNTIL=20301231', (string) new RecurrenceRuleValue($rule, new Date(self::createDateTime('2030-01-01 00:00:00'))));
    }

    public function testWithWeekStartDay(): void
    {
        $rule = (new RecurrenceRule(RecurrenceFrequency::WEEKLY()))
            ->setWeekStartDay(RecurrenceWeekday::MONDAY());
        $value = new RecurrenceRuleValue($rule);

        self::assertSame('FREQ=WEEKLY;WKST=MO', (string) $value);
    }

    public function testWithByDay(): void
    {
        $rule = (new RecurrenceRule(RecurrenceFrequency::WEEKLY()))
            ->setByDay(['MO', 'WE', 'FR']);
        $value = new RecurrenceRuleValue($rule);

        self::assertSame('FREQ=WEEKLY;BYDAY=MO,WE,FR', (string) $value);
    }

    public function testWithByMonth(): void
    {
        $rule = (new RecurrenceRule(RecurrenceFrequency::YEARLY()))
            ->setByMonth([1, 6]);
        $value = new RecurrenceRuleValue($rule);

        self::assertSame('FREQ=YEARLY;BYMONTH=1,6', (string) $value);
    }

    public function testWithByMonthDay(): void
    {
        $rule = (new RecurrenceRule(RecurrenceFrequency::MONTHLY()))
            ->setByMonthDay([1, 15]);
        $value = new RecurrenceRuleValue($rule);

        self::assertSame('FREQ=MONTHLY;BYMONTHDAY=1,15', (string) $value);
    }

    public function testWithNegativeOrdinals(): void
    {
        $rule = (new RecurrenceRule(RecurrenceFrequency::MONTHLY()))
            ->setByDay(['-1FR'])
            ->setByMonthDay([-1])
            ->setBySetPos([-1]);
        $value = new RecurrenceRuleValue($rule);

        self::assertSame('FREQ=MONTHLY;BYDAY=-1FR;BYMONTHDAY=-1;BYSETPOS=-1', (string) $value);
    }

    public function testComplexRule(): void
    {
        $rule = (new RecurrenceRule(RecurrenceFrequency::MONTHLY()))
            ->setInterval(1)
            ->setCount(12)
            ->setByDay(['1MO'])
            ->setWeekStartDay(RecurrenceWeekday::SUNDAY());
        $value = new RecurrenceRuleValue($rule);

        self::assertSame('FREQ=MONTHLY;INTERVAL=1;COUNT=12;WKST=SU;BYDAY=1MO', (string) $value);
    }

    public function testUntilConvertsNonUtcToUtc(): void
    {
        $until = self::createDateTime('2030-12-31 19:00:00', 'America/New_York');

        $rule = (new RecurrenceRule(RecurrenceFrequency::DAILY()))
            ->setUntil(new DateTime($until, true));
        $value = new RecurrenceRuleValue($rule);

        self::assertSame('FREQ=DAILY;UNTIL=20310101T000000Z', (string) $value);
    }

    public function testAllByParts(): void
    {
        $rule = (new RecurrenceRule(RecurrenceFrequency::YEARLY()))
            ->setBySecond([0, 30])
            ->setByMinute([0, 20, 40])
            ->setByHour([9, 10, 11])
            ->setByDay(['MO'])
            ->setByMonthDay([2, 3, 4, 5, 6, 7, 8])
            ->setByYearDay([1])
            ->setByWeekNo([1])
            ->setByMonth([1, 6, 12])
            ->setBySetPos([1]);
        $value = new RecurrenceRuleValue($rule);

        self::assertSame(
            'FREQ=YEARLY;BYDAY=MO;BYMONTHDAY=2,3,4,5,6,7,8;BYYEARDAY=1;BYWEEKNO=1;BYMONTH=1,6,12;BYSETPOS=1;BYHOUR=9,10,11;BYMINUTE=0,20,40;BYSECOND=0,30',
            (string) $value
        );
    }

    private static function createDateTime(string $dateTime, string $timeZone = 'UTC'): DateTimeImmutable
    {
        $result = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $dateTime, new DateTimeZone($timeZone));
        self::assertInstanceOf(DateTimeImmutable::class, $result);

        return $result;
    }
}
