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

use Eluceo\iCal\Domain\ValueObject\DateTime;
use Eluceo\iCal\Domain\ValueObject\PointInTime;
use Eluceo\iCal\Domain\ValueObject\Timestamp;
use Eluceo\iCal\Presentation\Component\Property;
use Eluceo\iCal\Presentation\Component\Property\Value\DateTimeValue;
use Eluceo\iCal\Presentation\Component\Property\Value\TextValue;
use Eluceo\iCal\Util\FixedOffsetTimeZoneId;

class DateTimeFactory
{
    /**
     * @param Timestamp|DateTime $pointInTime
     */
    public function createProperty(string $propertyName, PointInTime $pointInTime): Property
    {
        return new Property(
            $propertyName,
            new DateTimeValue($pointInTime),
            $this->getParameters($pointInTime)
        );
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
