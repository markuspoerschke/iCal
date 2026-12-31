<?php

/*
 * This file is part of the eluceo/iCal package.
 *
 * (c) 2026 Markus Poerschke <markus@poerschke.nrw>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Eluceo\iCal\Domain\ValueObject;

use DateTimeImmutable;
use DateTimeInterface;
use Eluceo\iCal\Domain\Enum\RecurrenceFrequency;
use Eluceo\iCal\Domain\Enum\RecurrenceWeekday;
use InvalidArgumentException;

/**
 * Recurrence rule value object.
 *
 * @see https://tools.ietf.org/html/rfc5545#section-3.3.10
 * @see https://tools.ietf.org/html/rfc5545#section-3.8.5.3
 */
final class RecurrenceRule
{
    /**
     * Grammar of a single BYDAY value as defined in RFC 5545, section 3.3.10.
     *
     * An optional signed ordinal (1 to 53 or -53 to -1) followed by a weekday
     * abbreviation.
     */
    private const BY_DAY_PATTERN = '/\A(?:[+-]?(?:0?[1-9]|[1-4][0-9]|5[0-3]))?(SU|MO|TU|WE|TH|FR|SA)\z/';

    private RecurrenceFrequency $frequency;
    private ?int $interval = null;
    private ?int $count = null;
    private DateTimeImmutable|Date|DateTime|null $until = null;
    private ?RecurrenceWeekday $weekStartDay = null;

    /** @var string[]|null */
    private ?array $byDay = null;

    /** @var int[]|null */
    private ?array $byMonthDay = null;

    /** @var int[]|null */
    private ?array $byYearDay = null;

    /** @var int[]|null */
    private ?array $byWeekNo = null;

    /** @var int[]|null */
    private ?array $byMonth = null;

    /** @var int[]|null */
    private ?array $bySetPos = null;

    /** @var int[]|null */
    private ?array $byHour = null;

    /** @var int[]|null */
    private ?array $byMinute = null;

    /** @var int[]|null */
    private ?array $bySecond = null;

    public function __construct(RecurrenceFrequency $frequency)
    {
        $this->frequency = $frequency;
    }

    public function getFrequency(): RecurrenceFrequency
    {
        return $this->frequency;
    }

    public function getInterval(): ?int
    {
        return $this->interval;
    }

    public function setInterval(int $interval): self
    {
        if ($interval < 1) {
            throw new InvalidArgumentException('Interval must be a positive integer.');
        }

        $this->interval = $interval;

        return $this;
    }

    public function getCount(): ?int
    {
        return $this->count;
    }

    /**
     * Set the COUNT rule part. Valid values are 1 or greater.
     *
     * COUNT and UNTIL must not occur in the same recurrence rule, therefore a
     * previously set UNTIL value is discarded.
     */
    public function setCount(int $count): self
    {
        if ($count < 1) {
            throw new InvalidArgumentException('Count must be a positive integer.');
        }

        $this->count = $count;
        $this->until = null;

        return $this;
    }

    public function getUntil(): DateTimeImmutable|Date|DateTime|null
    {
        return $this->until;
    }

    /**
     * A PHP date takes its semantics from the event start. A Date or DateTime
     * carries an explicit value type that must agree with the start.
     *
     * COUNT and UNTIL must not occur in the same recurrence rule, therefore a
     * previously set COUNT value is discarded.
     */
    public function setUntil(DateTimeInterface|Date|DateTime $until): self
    {
        $this->until = $until instanceof DateTimeInterface ? DateTimeImmutable::createFromInterface($until) : $until;
        $this->count = null;

        return $this;
    }

    public function getWeekStartDay(): ?RecurrenceWeekday
    {
        return $this->weekStartDay;
    }

    public function setWeekStartDay(RecurrenceWeekday $weekday): self
    {
        $this->weekStartDay = $weekday;

        return $this;
    }

    /**
     * @return string[]|null
     */
    public function getByDay(): ?array
    {
        return $this->byDay;
    }

    /**
     * Set BYDAY rule part.
     *
     * Each value is a weekday abbreviation (e.g., "MO", "TU") optionally
     * preceded by an ordinal from 1 to 53 or -53 to -1 (e.g., "1MO", "-1FR").
     *
     * @param string[] $days
     */
    public function setByDay(array $days): self
    {
        $this->assertNotEmpty($days, 'BYDAY');

        $validated = [];
        foreach ($days as $day) {
            if (!$this->isValidWeekday($day)) {
                throw new InvalidArgumentException('Expected a weekday with an optional non-zero ordinal from -53 to 53 for BYDAY.');
            }
            $validated[] = $day;
        }

        $this->byDay = $validated;

        return $this;
    }

    /**
     * @return int[]|null
     */
    public function getByMonthDay(): ?array
    {
        return $this->byMonthDay;
    }

    /**
     * Set BYMONTHDAY rule part. Valid values are 1 to 31 or -31 to -1.
     *
     * @param int[] $days
     */
    public function setByMonthDay(array $days): self
    {
        $this->byMonthDay = $this->assertValidRange($days, 'BYMONTHDAY', 1, 31, true);

        return $this;
    }

    /**
     * @return int[]|null
     */
    public function getByYearDay(): ?array
    {
        return $this->byYearDay;
    }

    /**
     * Set BYYEARDAY rule part. Valid values are 1 to 366 or -366 to -1.
     *
     * @param int[] $days
     */
    public function setByYearDay(array $days): self
    {
        $this->byYearDay = $this->assertValidRange($days, 'BYYEARDAY', 1, 366, true);

        return $this;
    }

    /**
     * @return int[]|null
     */
    public function getByWeekNo(): ?array
    {
        return $this->byWeekNo;
    }

    /**
     * Set BYWEEKNO rule part. Valid values are 1 to 53 or -53 to -1.
     *
     * @param int[] $weeks
     */
    public function setByWeekNo(array $weeks): self
    {
        $this->byWeekNo = $this->assertValidRange($weeks, 'BYWEEKNO', 1, 53, true);

        return $this;
    }

    /**
     * @return int[]|null
     */
    public function getByMonth(): ?array
    {
        return $this->byMonth;
    }

    /**
     * Set BYMONTH rule part. Valid values are 1 to 12.
     *
     * @param int[] $months
     */
    public function setByMonth(array $months): self
    {
        $this->byMonth = $this->assertValidRange($months, 'BYMONTH', 1, 12, false);

        return $this;
    }

    /**
     * @return int[]|null
     */
    public function getBySetPos(): ?array
    {
        return $this->bySetPos;
    }

    /**
     * Set BYSETPOS rule part. Valid values are 1 to 366 or -366 to -1.
     *
     * @param int[] $positions
     */
    public function setBySetPos(array $positions): self
    {
        $this->bySetPos = $this->assertValidRange($positions, 'BYSETPOS', 1, 366, true);

        return $this;
    }

    /**
     * @return int[]|null
     */
    public function getByHour(): ?array
    {
        return $this->byHour;
    }

    /**
     * Set BYHOUR rule part. Valid values are 0 to 23.
     *
     * @param int[] $hours
     */
    public function setByHour(array $hours): self
    {
        $this->byHour = $this->assertValidRange($hours, 'BYHOUR', 0, 23, false);

        return $this;
    }

    /**
     * @return int[]|null
     */
    public function getByMinute(): ?array
    {
        return $this->byMinute;
    }

    /**
     * Set BYMINUTE rule part. Valid values are 0 to 59.
     *
     * @param int[] $minutes
     */
    public function setByMinute(array $minutes): self
    {
        $this->byMinute = $this->assertValidRange($minutes, 'BYMINUTE', 0, 59, false);

        return $this;
    }

    /**
     * @return int[]|null
     */
    public function getBySecond(): ?array
    {
        return $this->bySecond;
    }

    /**
     * Set BYSECOND rule part. Valid values are 0 to 60.
     *
     * @param int[] $seconds
     */
    public function setBySecond(array $seconds): self
    {
        $this->bySecond = $this->assertValidRange($seconds, 'BYSECOND', 0, 60, false);

        return $this;
    }

    /**
     * Validate the complete rule after all parts have been supplied.
     */
    public function validate(Date|DateTime|null $start = null): void
    {
        if ($this->byMonthDay !== null && $this->frequency === RecurrenceFrequency::WEEKLY()) {
            throw new InvalidArgumentException('BYMONTHDAY cannot be used with WEEKLY.');
        }

        if ($this->byYearDay !== null && in_array($this->frequency, [
            RecurrenceFrequency::DAILY(), RecurrenceFrequency::WEEKLY(), RecurrenceFrequency::MONTHLY(),
        ], true)) {
            throw new InvalidArgumentException('BYYEARDAY cannot be used with DAILY, WEEKLY or MONTHLY.');
        }

        if ($this->byWeekNo !== null && $this->frequency !== RecurrenceFrequency::YEARLY()) {
            throw new InvalidArgumentException('BYWEEKNO requires YEARLY.');
        }

        foreach ($this->byDay ?? [] as $day) {
            if (strlen($day) === 2) {
                continue;
            }

            if ($this->frequency !== RecurrenceFrequency::MONTHLY() && $this->frequency !== RecurrenceFrequency::YEARLY()) {
                throw new InvalidArgumentException('Ordinal BYDAY requires MONTHLY or YEARLY.');
            }

            if ($this->byWeekNo !== null) {
                throw new InvalidArgumentException('Ordinal BYDAY cannot be used with BYWEEKNO.');
            }
        }

        if ($start !== null && ($this->until instanceof Date || $this->until instanceof DateTime)) {
            if (($this->until instanceof Date) !== ($start instanceof Date)) {
                throw new InvalidArgumentException('UNTIL must have the same value type as DTSTART.');
            }

            if ($start instanceof DateTime && $this->until instanceof DateTime && $start->hasDateTimeZone() !== $this->until->hasDateTimeZone()) {
                throw new InvalidArgumentException('UNTIL must be floating for a floating DTSTART and UTC for a zoned DTSTART.');
            }
        }

        $timeParts = $this->byHour ?? $this->byMinute ?? $this->bySecond;
        if ($start instanceof Date && $timeParts !== null) {
            throw new InvalidArgumentException('BYHOUR, BYMINUTE and BYSECOND cannot be used with a DATE start.');
        }

        $otherParts = $this->byDay ?? $this->byMonthDay ?? $this->byYearDay ?? $this->byWeekNo ?? $this->byMonth ?? $timeParts;
        if ($this->bySetPos !== null && $otherParts === null) {
            throw new InvalidArgumentException('BYSETPOS requires another BY rule part.');
        }
    }

    private function isValidWeekday(mixed $day): bool
    {
        return is_string($day) && preg_match(self::BY_DAY_PATTERN, $day) === 1;
    }

    /**
     * @param mixed[] $values
     *
     * @return int[]
     */
    private function assertValidRange(array $values, string $rulePart, int $min, int $max, bool $allowNegative): array
    {
        $this->assertNotEmpty($values, $rulePart);

        $validated = [];
        foreach ($values as $value) {
            if (!is_int($value)) {
                throw new InvalidArgumentException(sprintf('%s requires integers.', $rulePart));
            }

            $magnitude = $allowNegative ? abs($value) : $value;

            if ($magnitude < $min || $magnitude > $max) {
                throw new InvalidArgumentException(sprintf('The value %d is not a valid %s value. Valid values are %d to %d%s.', $value, $rulePart, $min, $max, $allowNegative ? sprintf(' or -%d to -%d', $max, $min) : ''));
            }
            $validated[] = $value;
        }

        return $validated;
    }

    /**
     * @param array<mixed> $values
     */
    private function assertNotEmpty(array $values, string $rulePart): void
    {
        if ($values === []) {
            throw new InvalidArgumentException(sprintf('The %s rule part must contain at least one value.', $rulePart));
        }
    }
}
