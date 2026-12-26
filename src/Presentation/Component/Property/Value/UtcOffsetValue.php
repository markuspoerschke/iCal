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

use Eluceo\iCal\Presentation\Component\Property\Value;

final class UtcOffsetValue extends Value
{
    private string $prefix;
    private int $hours;
    private int $minutes;
    private int $seconds;

    public function __construct(string $prefix, int $hours, int $minutes, int $seconds = 0)
    {
        $this->prefix = $prefix;
        $this->hours = $hours;
        $this->minutes = $minutes;
        $this->seconds = $seconds;
    }

    public static function fromSeconds(int $seconds): self
    {
        $prefix = ($seconds >= 0) ? '+' : '-';
        $seconds = abs($seconds);

        $hours = intdiv($seconds, 60 * 60);
        $minutes = intdiv($seconds - $hours * 60 * 60, 60);
        // RFC 5545 section 3.3.9 defines the UTC-OFFSET value with an optional
        // time-second part. Historical offsets of the time zone database like
        // the local mean time of Berlin (+00:53:28) need it, so that the
        // rendered TZOFFSETFROM stays consistent with the DTSTART of the
        // observance.
        $restSeconds = $seconds - $hours * 60 * 60 - $minutes * 60;

        return new self($prefix, $hours, $minutes, $restSeconds);
    }

    public function __toString(): string
    {
        return
            $this->prefix
            . str_pad((string) $this->hours, 2, '0', STR_PAD_LEFT)
            . str_pad((string) $this->minutes, 2, '0', STR_PAD_LEFT)
            . ($this->seconds !== 0 ? str_pad((string) $this->seconds, 2, '0', STR_PAD_LEFT) : '');
    }
}
