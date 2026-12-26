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

use DateInterval;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone as PhpDateTimeZone;
use Eluceo\iCal\Domain\Enum\TimeZoneTransitionType;
use Eluceo\iCal\Domain\ValueObject\TimeZoneTransition;
use Eluceo\iCal\Util\FixedOffsetTimeZoneId;

class TimeZone
{
    /**
     * End of the period for which time zone transitions are evaluated. Explicit rules of the
     * time zone database exist only until 2087 at the latest; beyond that PHP merely
     * extrapolates the current recurring rule of the time zone. The bounded end prevents the
     * deprecated default call from evaluating the transitions until the end of the 64 bit
     * timestamp range, which allocates gigabytes of memory.
     */
    private const TRANSITION_END = '2100-01-01';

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
                new DateTimeImmutable('@' . ($reference->getTimestamp() + $offset)),
                $offset,
                $offset,
                $phpDateTimeZone->getName()
            ));

            return $timeZone;
        }

        foreach ($transitions as $transitionArray) {
            $fromDateTime = DateTimeImmutable::createFromFormat(
                DateTimeImmutable::ISO8601,
                $transitionArray['time']
            );
            assert($fromDateTime instanceof DateTimeImmutable, $transitionArray['time']);

            // The offset in effect directly before the transition becomes TZOFFSETFROM.
            $offsetFrom = $phpDateTimeZone->getOffset($fromDateTime->sub(new DateInterval('PT1S')));

            // RFC 5545 section 3.6.5 interprets the DTSTART property of an observance
            // with TZOFFSETFROM, the offset in effect before the transition. The onset
            // must therefore be expressed as the wall clock time before the change,
            // which is the UTC instant plus the previous offset. The wall time is kept
            // in the UTC time zone, as constructing it in $phpDateTimeZone would make
            // PHP normalize nonexistent or ambiguous times again.
            $localFromDateTime = $fromDateTime->setTimestamp($fromDateTime->getTimestamp() + $offsetFrom);

            $timeZone->addTransition(new TimeZoneTransition(
                $transitionArray['isdst'] ? TimeZoneTransitionType::DAYLIGHT() : TimeZoneTransitionType::STANDARD(),
                $localFromDateTime,
                $offsetFrom,
                $transitionArray['offset'],
                $transitionArray['abbr']
            ));
        }

        return $timeZone;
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
