<?php

/*
 * This file is part of the eluceo/iCal package.
 *
 * (c) 2026 Markus Poerschke <markus@poerschke.nrw>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Eluceo\iCal\Presentation\Component\Property\Value;

use DateTimeImmutable;
use Eluceo\iCal\Domain\ValueObject\Date;
use Eluceo\iCal\Domain\ValueObject\DateTime;
use Eluceo\iCal\Domain\ValueObject\RecurrenceRule;
use Eluceo\iCal\Domain\ValueObject\Timestamp;
use Eluceo\iCal\Presentation\Component\Property\Value;
use Eluceo\iCal\Presentation\RecurrenceTokens;
use UnexpectedValueException;

/**
 * @see https://tools.ietf.org/html/rfc5545#section-3.3.10
 */
final class RecurrenceRuleValue extends Value
{
    private string $value;

    public function __construct(RecurrenceRule $rule, Date|DateTime|null $start = null)
    {
        $rule->validate($start);

        $frequency = array_search($rule->getFrequency(), RecurrenceTokens::frequencies(), true);
        if ($frequency === false) {
            throw new UnexpectedValueException('Unknown recurrence frequency.');
        }
        $parts = ['FREQ=' . $frequency];

        if ($rule->getInterval() !== null) {
            $parts[] = 'INTERVAL=' . $rule->getInterval();
        }

        if ($rule->getCount() !== null) {
            $parts[] = 'COUNT=' . $rule->getCount();
        }

        if ($rule->getUntil() !== null) {
            $parts[] = 'UNTIL=' . $this->formatUntil($rule->getUntil(), $start);
        }

        if ($rule->getWeekStartDay() !== null) {
            $weekday = array_search($rule->getWeekStartDay(), RecurrenceTokens::weekdays(), true);
            if ($weekday === false) {
                throw new UnexpectedValueException('Unknown week start day.');
            }
            $parts[] = 'WKST=' . $weekday;
        }

        foreach ([
            'BYDAY' => $rule->getByDay(),
            'BYMONTHDAY' => $rule->getByMonthDay(),
            'BYYEARDAY' => $rule->getByYearDay(),
            'BYWEEKNO' => $rule->getByWeekNo(),
            'BYMONTH' => $rule->getByMonth(),
            'BYSETPOS' => $rule->getBySetPos(),
            'BYHOUR' => $rule->getByHour(),
            'BYMINUTE' => $rule->getByMinute(),
            'BYSECOND' => $rule->getBySecond(),
        ] as $part => $values) {
            if ($values !== null) {
                $parts[] = $part . '=' . implode(',', $values);
            }
        }

        $this->value = implode(';', $parts);
    }

    public function __toString(): string
    {
        return $this->value;
    }

    private function formatUntil(DateTimeImmutable|Date|DateTime $until, Date|DateTime|null $start): Value
    {
        if ($until instanceof Date || $until instanceof DateTime) {
            $start ??= $until;
            $until = $until->getDateTime();
        }

        return match (true) {
            $start instanceof Date => new DateValue(new Date($until)),
            $start instanceof DateTime && !$start->hasDateTimeZone() => new DateTimeValue(new DateTime($until, false)),
            default => new DateTimeValue(new Timestamp($until)),
        };
    }
}
