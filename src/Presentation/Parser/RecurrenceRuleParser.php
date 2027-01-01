<?php

/*
 * This file is part of the eluceo/iCal package.
 *
 * (c) 2027 Markus Poerschke <markus@poerschke.nrw>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Eluceo\iCal\Presentation\Parser;

use DateTimeImmutable;
use DateTimeZone;
use Eluceo\iCal\Domain\ValueObject\Date;
use Eluceo\iCal\Domain\ValueObject\DateTime;
use Eluceo\iCal\Domain\ValueObject\RecurrenceRule;
use Eluceo\iCal\Presentation\RecurrenceTokens;
use InvalidArgumentException;

/**
 * Parses a single RECUR value without the RRULE property name.
 *
 * @see https://www.rfc-editor.org/rfc/rfc5545.html#section-3.3.10
 */
final class RecurrenceRuleParser
{
    public function parse(string $value): RecurrenceRule
    {
        $parts = $this->parseParts(strtoupper($value));
        if (!isset($parts['FREQ'])) {
            throw new InvalidArgumentException('A recurrence rule requires FREQ.');
        }
        if (isset($parts['COUNT'], $parts['UNTIL'])) {
            throw new InvalidArgumentException('COUNT and UNTIL cannot occur together.');
        }

        $frequency = RecurrenceTokens::frequencies()[$parts['FREQ']] ?? throw new InvalidArgumentException('Invalid FREQ.');
        $rule = new RecurrenceRule($frequency);
        unset($parts['FREQ']);

        foreach ($parts as $name => $part) {
            match ($name) {
                'INTERVAL' => $rule->setInterval($this->parseInteger($part)),
                'COUNT' => $rule->setCount($this->parseInteger($part)),
                'UNTIL' => $rule->setUntil($this->parseUntil($part)),
                'WKST' => $rule->setWeekStartDay(RecurrenceTokens::weekdays()[$part] ?? throw new InvalidArgumentException('Invalid WKST.')),
                'BYDAY' => $rule->setByDay(explode(',', $part)),
                'BYSECOND' => $rule->setBySecond($this->parseNumbers($part, 2, false)),
                'BYMINUTE' => $rule->setByMinute($this->parseNumbers($part, 2, false)),
                'BYHOUR' => $rule->setByHour($this->parseNumbers($part, 2, false)),
                'BYMONTH' => $rule->setByMonth($this->parseNumbers($part, 2, false)),
                'BYMONTHDAY' => $rule->setByMonthDay($this->parseNumbers($part, 2, true)),
                'BYYEARDAY' => $rule->setByYearDay($this->parseNumbers($part, 3, true)),
                'BYWEEKNO' => $rule->setByWeekNo($this->parseNumbers($part, 2, true)),
                'BYSETPOS' => $rule->setBySetPos($this->parseNumbers($part, 3, true)),
                default => throw new InvalidArgumentException('Unsupported recurrence rule part.'),
            };
        }

        $rule->validate();

        return $rule;
    }

    /** @return array<string, string> */
    private function parseParts(string $value): array
    {
        $parts = [];
        foreach (explode(';', $value) as $part) {
            if (!preg_match('/\A([A-Z]+)=([A-Z0-9,+-]+)\z/', $part, $matches)) {
                throw new InvalidArgumentException('Malformed recurrence rule part.');
            }

            [, $name, $content] = $matches;
            if (isset($parts[$name])) {
                throw new InvalidArgumentException('Duplicate recurrence rule part ' . $name . '.');
            }
            $parts[$name] = $content;
        }

        return $parts;
    }

    private function parseInteger(string $value): int
    {
        $digits = ltrim($value, '0');
        if (!preg_match('/\A[0-9]+\z/', $value) || ($digits !== '' && (string) (int) $digits !== $digits)) {
            throw new InvalidArgumentException('Expected an unsigned integer within the supported range.');
        }

        return (int) $digits;
    }

    /** @return list<int> */
    private function parseNumbers(string $value, int $digits, bool $signed): array
    {
        $pattern = '/\A' . ($signed ? '[+-]?' : '') . '[0-9]{1,' . $digits . '}\z/';
        $numbers = [];
        foreach (explode(',', $value) as $number) {
            if (!preg_match($pattern, $number)) {
                throw new InvalidArgumentException('Invalid numeric recurrence list.');
            }
            $numbers[] = (int) $number;
        }

        return $numbers;
    }

    private function parseUntil(string $value): Date|DateTime
    {
        $format = match (strlen($value)) {
            8 => 'Ymd',
            15 => 'Ymd\THis',
            16 => 'Ymd\THis\Z',
            default => throw new InvalidArgumentException('Invalid UNTIL format.'),
        };

        // A neutral zone prevents local DST transitions from shifting floating wall times.
        $until = DateTimeImmutable::createFromFormat('!' . $format, $value, new DateTimeZone('UTC'));
        if ($until === false || $until->format($format) !== $value || $until->format('Y') === '0000') {
            throw new InvalidArgumentException('Invalid UNTIL date or time.');
        }

        return $format === 'Ymd' ? new Date($until) : new DateTime($until, str_ends_with($value, 'Z'));
    }
}
