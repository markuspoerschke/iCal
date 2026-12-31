<?php

/*
 * This file is part of the eluceo/iCal package.
 *
 * (c) 2026 Markus Poerschke <markus@poerschke.nrw>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Eluceo\iCal\Util;

use DateTimeInterface;
use DateTimeZone as PhpDateTimeZone;

/**
 * RFC 5545 section 3.2.19 defines the "TZID" property parameter as
 * "tzidparam = "TZID" "=" [tzidprefix] paramtext", so its value must not
 * contain the DQUOTE, COLON, SEMICOLON or COMMA characters. PHP time zone
 * names for fixed offsets like "+05:30" contain a colon and cannot be
 * referenced therefore. Such time zones get a synthetic, param text safe
 * identifier, which is also used as the TZID of the matching VTIMEZONE
 * component, as the parameter value must be equal to the TZID property of
 * the time zone definition (RFC 5545 section 3.2.19).
 */
final class FixedOffsetTimeZoneId
{
    private const PREFIX = 'FixedOffset';

    /**
     * RFC 5545 section 3.1: SAFE-CHAR, the character class of "paramtext",
     * excludes DQUOTE, COLON, SEMICOLON and COMMA.
     */
    public static function isParamTextSafe(string $timeZoneName): bool
    {
        return preg_match('/^[^":;,]*$/', $timeZoneName) === 1;
    }

    /**
     * The identifier is derived from the UTC offset, so that equal offsets always map to
     * the same identifier and different offsets never share one. Fixed offset time zones
     * have no transitions, so the offset at any reference date time is sufficient. The
     * time-second part of the offset is included as well, because PHP also accepts fixed
     * offset time zone names like "+05:30:30".
     */
    public static function fromPhpDateTimeZone(PhpDateTimeZone $timeZone, DateTimeInterface $referenceDateTime): string
    {
        $offset = $timeZone->getOffset($referenceDateTime);
        $sign = $offset >= 0 ? '+' : '-';
        $seconds = abs($offset);
        $hours = intdiv($seconds, 60 * 60);
        $minutes = intdiv($seconds - $hours * 60 * 60, 60);
        $restSeconds = $seconds - $hours * 60 * 60 - $minutes * 60;

        return sprintf('%s%s%02d%02d', self::PREFIX, $sign, $hours, $minutes)
            . ($restSeconds !== 0 ? sprintf('%02d', $restSeconds) : '');
    }
}
