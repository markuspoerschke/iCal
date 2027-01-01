<?php

/*
 * This file is part of the eluceo/iCal package.
 *
 * (c) 2027 Markus Poerschke <markus@poerschke.nrw>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Eluceo\iCal\Presentation;

use Eluceo\iCal\Domain\Enum\RecurrenceFrequency;
use Eluceo\iCal\Domain\Enum\RecurrenceWeekday;

/**
 * @internal
 */
final class RecurrenceTokens
{
    /** @return array<string, RecurrenceFrequency> */
    public static function frequencies(): array
    {
        return [
            'SECONDLY' => RecurrenceFrequency::SECONDLY(),
            'MINUTELY' => RecurrenceFrequency::MINUTELY(),
            'HOURLY' => RecurrenceFrequency::HOURLY(),
            'DAILY' => RecurrenceFrequency::DAILY(),
            'WEEKLY' => RecurrenceFrequency::WEEKLY(),
            'MONTHLY' => RecurrenceFrequency::MONTHLY(),
            'YEARLY' => RecurrenceFrequency::YEARLY(),
        ];
    }

    /** @return array<string, RecurrenceWeekday> */
    public static function weekdays(): array
    {
        return [
            'SU' => RecurrenceWeekday::SUNDAY(),
            'MO' => RecurrenceWeekday::MONDAY(),
            'TU' => RecurrenceWeekday::TUESDAY(),
            'WE' => RecurrenceWeekday::WEDNESDAY(),
            'TH' => RecurrenceWeekday::THURSDAY(),
            'FR' => RecurrenceWeekday::FRIDAY(),
            'SA' => RecurrenceWeekday::SATURDAY(),
        ];
    }
}
