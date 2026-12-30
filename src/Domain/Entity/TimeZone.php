<?php

/*
 * This file is part of the eluceo/iCal package.
 *
 * (c) 2026 Markus Poerschke <markus@poerschke.nrw>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Eluceo\iCal\Domain\Entity;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone as PhpDateTimeZone;
use Eluceo\iCal\Domain\Enum\TimeZoneTransitionType;
use Eluceo\iCal\Domain\ValueObject\TimeZoneTransition;
use Eluceo\iCal\Util\FixedOffsetTimeZoneId;
use InvalidArgumentException;

class TimeZone
{
    /**
     * End of the period for which time zone transitions are evaluated. The explicit rules of the
     * time zone database end in 2086 (the latest are the predicted rules of Palestine); beyond
     * that PHP merely extrapolates the current recurring rule of the time zone. The bounded end
     * prevents the deprecated default call from evaluating the transitions until the end of the
     * 64 bit timestamp range, which allocates gigabytes of memory. The value is pinned to UTC so
     * that the resulting transition count does not depend on the default time zone of the PHP
     * installation.
     */
    private const string TRANSITION_END = '2100-01-01 UTC';

    private string $timeZoneId;

    /**
     * @var array<array-key, TimeZoneTransition>
     */
    private array $transitions = [];

    public function __construct(string $timeZoneId)
    {
        $this->timeZoneId = $timeZoneId;
    }

    public static function createFromPhpDateTimeZone(
        PhpDateTimeZone $phpDateTimeZone,
        ?DateTimeInterface $beginDateTime = null,
        ?DateTimeInterface $endDateTime = null,
    ): self {
        if ($beginDateTime === null || $endDateTime === null) {
            trigger_deprecation('eluceo/ical', '2.1.0', 'Relying on the default values for begin and end date when calling TimeZone::createFromPhpDateTimeZone() is deprecated. Please provide a begin and an end date.');
        }

        $transitions = $phpDateTimeZone->getTransitions(
            $beginDateTime ? $beginDateTime->getTimestamp() : (new DateTimeImmutable('0000-01-01 12:00:00'))->getTimestamp(),
            $endDateTime ? $endDateTime->getTimestamp() : (new DateTimeImmutable(self::TRANSITION_END))->getTimestamp()
        );

        // RFC 5545 section 3.2.19 requires the value of the TZID property to be
        // equal to the value of the TZID property parameter referencing this
        // VTIMEZONE component. Fixed offset time zone names like "+05:30" are
        // no valid param text, so they are mapped to a synthetic identifier.
        // DateTimeFactory applies the same mapping when emitting the parameter.
        $timeZoneId = FixedOffsetTimeZoneId::isParamTextSafe($phpDateTimeZone->getName())
            ? $phpDateTimeZone->getName()
            : FixedOffsetTimeZoneId::fromPhpDateTimeZone($phpDateTimeZone, $beginDateTime ?? new DateTimeImmutable('@0'));
        $timeZone = new self($timeZoneId);

        if ($transitions === false) {
            // DateTimeZone::getTransitions() returns false for time zones without
            // transition history, for example GMT, UCT, or fixed offsets like +01:00.
            // A single STANDARD observance keeps the resulting VTIMEZONE component valid.
            $reference = $beginDateTime !== null
                ? new DateTimeImmutable('@' . $beginDateTime->getTimestamp())
                : new DateTimeImmutable('@0');
            $offset = $phpDateTimeZone->getOffset($reference);

            $timeZone->addTransition(new TimeZoneTransition(
                TimeZoneTransitionType::STANDARD(),
                $reference->setTimezone($phpDateTimeZone),
                $offset,
                $offset,
                $phpDateTimeZone->getName()
            ));

            return $timeZone;
        }

        foreach ($transitions as $transition) {
            // The offset in effect directly before the transition becomes TZOFFSETFROM.
            $offsetFrom = $phpDateTimeZone->getOffset(new DateTimeImmutable('@' . ($transition['ts'] - 1)));

            // The domain model stores the exact instant of the transition in the source time
            // zone, matching the behaviour of previous 2.x releases. When rendering the
            // observance, TimeZoneFactory derives the onset from that instant plus the offset
            // in effect before the transition, as required by RFC 5545 section 3.6.5.
            $timeZone->addTransition(new TimeZoneTransition(
                $transition['isdst'] ? TimeZoneTransitionType::DAYLIGHT() : TimeZoneTransitionType::STANDARD(),
                (new DateTimeImmutable('@' . $transition['ts']))->setTimezone($phpDateTimeZone),
                $offsetFrom,
                $transition['offset'],
                $transition['abbr']
            ));
        }

        return $timeZone;
    }

    /**
     * Merges the transitions of time zones with the same time zone identifier
     * in chronological order. The first transition added for an instant wins.
     * A single time zone is returned unchanged.
     *
     * @throws InvalidArgumentException when time zones with different identifiers are merged
     */
    public static function merge(self $first, self ...$others): self
    {
        if ($others === []) {
            return $first;
        }

        $transitions = [];
        foreach ([$first, ...$others] as $timeZone) {
            if ($timeZone->getTimeZoneId() !== $first->getTimeZoneId()) {
                throw new InvalidArgumentException('Cannot merge time zones with different identifiers.');
            }

            foreach ($timeZone->getTransitions() as $transition) {
                $transitions[$transition->getFromDateTime()->getTimestamp()] ??= $transition;
            }
        }

        ksort($transitions);

        return (new self($first->getTimeZoneId()))->setTransitions(array_values($transitions));
    }

    public function getTimeZoneId(): string
    {
        return $this->timeZoneId;
    }

    public function addTransition(TimeZoneTransition $transition): self
    {
        $this->transitions[] = $transition;

        return $this;
    }

    /**
     * @return TimeZoneTransition[]
     */
    public function getTransitions(): array
    {
        return $this->transitions;
    }

    /**
     * @param array<array-key, TimeZoneTransition> $transitions
     */
    public function setTransitions(array $transitions): self
    {
        $this->transitions = $transitions;

        return $this;
    }
}
