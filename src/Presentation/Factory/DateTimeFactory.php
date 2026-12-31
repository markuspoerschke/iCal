<?php

/*
 * This file is part of the eluceo/iCal package.
 *
 * (c) 2026 Markus Poerschke <markus@poerschke.nrw>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Eluceo\iCal\Presentation\Factory;

use Eluceo\iCal\Domain\ValueObject\Date;
use Eluceo\iCal\Domain\ValueObject\DateTime;
use Eluceo\iCal\Domain\ValueObject\PointInTime;
use Eluceo\iCal\Presentation\Component\Property;
use Eluceo\iCal\Presentation\Component\Property\Value\DateTimeValue;
use Eluceo\iCal\Presentation\Component\Property\Value\DateValue;
use Eluceo\iCal\Presentation\Component\Property\Value\ListValue;
use Eluceo\iCal\Presentation\Component\Property\Value\TextValue;
use Eluceo\iCal\Util\FixedOffsetTimeZoneId;
use Generator;
use InvalidArgumentException;

class DateTimeFactory
{
    public function createProperty(string $propertyName, PointInTime $pointInTime): Property
    {
        return new Property(
            $propertyName,
            new DateTimeValue($pointInTime),
            $this->getParameters($pointInTime)
        );
    }

    /**
     * @param list<Date|DateTime> $dates
     *
     * @return Generator<Property>
     */
    public function createDateListProperties(string $name, array $dates, Date|DateTime|null $start): Generator
    {
        $groups = [];
        foreach ($dates as $date) {
            if ($start !== null && ($start instanceof Date) !== ($date instanceof Date)) {
                throw new InvalidArgumentException($name . ' must have the same value type as DTSTART.');
            }

            // Floating and UTC values both omit TZID but have different time semantics.
            $key = match (true) {
                $date instanceof Date => 'date',
                !$date->hasDateTimeZone() => 'floating',
                default => 'zone:' . $date->getDateTimeZone()->getName(),
            };
            $groups[$key][] = $date;
        }

        foreach ($groups as $group) {
            $parameters = $group[0] instanceof Date
                ? [new Property\Parameter('VALUE', new TextValue('DATE'))]
                : $this->getParameters($group[0]);

            $values = [];
            foreach ($group as $date) {
                $values[] = $date instanceof Date ? new DateValue($date) : new DateTimeValue($date);
            }

            yield new Property($name, new ListValue($values), $parameters);
        }
    }

    /**
     * @return array<Property\Parameter>
     */
    private function getParameters(PointInTime $pointInTime): array
    {
        if (
            $pointInTime instanceof DateTime
            && $pointInTime->hasDateTimeZone()
            && $pointInTime->getDateTimeZone()->getName() !== 'UTC'
        ) {
            $phpTimeZone = $pointInTime->getDateTimeZone();

            // RFC 5545 section 3.2.19 defines the TZID parameter as
            // "tzidparam = "TZID" "=" [tzidprefix] paramtext", so the colon of
            // PHP fixed offset time zone names like "+05:30" must not be
            // serialized. Those time zones get a synthetic identifier instead,
            // which matches the TZID of the VTIMEZONE component created by
            // TimeZone::createFromPhpDateTimeZone().
            $timeZoneId = FixedOffsetTimeZoneId::isParamTextSafe($phpTimeZone->getName())
                ? $phpTimeZone->getName()
                : FixedOffsetTimeZoneId::fromPhpDateTimeZone($phpTimeZone, $pointInTime->getDateTime());

            return [
                new Property\Parameter('TZID', new TextValue($timeZoneId)),
            ];
        }

        return [];
    }
}
