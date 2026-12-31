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

use Eluceo\iCal\Domain\Entity\Calendar;
use Eluceo\iCal\Domain\Enum\CalendarMethod;
use Eluceo\iCal\Presentation\Component;
use Eluceo\iCal\Presentation\Component\Property;
use Eluceo\iCal\Presentation\Component\Property\Parameter;
use Eluceo\iCal\Presentation\Component\Property\Value\DurationValue;
use Eluceo\iCal\Presentation\Component\Property\Value\TextValue;
use Generator;
use InvalidArgumentException;
use UnexpectedValueException;

class CalendarFactory
{
    private EventFactory $eventFactory;
    private TodoFactory $todoFactory;
    private TimeZoneFactory $timeZoneFactory;

    public function __construct(?EventFactory $eventFactory = null, ?TimeZoneFactory $timeZoneFactory = null, ?TodoFactory $todoFactory = null)
    {
        $this->eventFactory = $eventFactory ?? new EventFactory();
        $this->timeZoneFactory = $timeZoneFactory ?? new TimeZoneFactory();
        $this->todoFactory = $todoFactory ?? new TodoFactory();
    }

    public function createCalendar(Calendar $calendar): Component
    {
        $components = $this->createCalendarComponents($calendar);
        $properties = iterator_to_array($this->getProperties($calendar), false);

        return new Component('VCALENDAR', $properties, $components);
    }

    /**
     * @return iterable<Component>
     */
    protected function createCalendarComponents(Calendar $calendar): iterable
    {
        yield from $this->eventFactory->createComponents($calendar->getEvents());
        yield from $this->todoFactory->createComponents($calendar->getTodos());
        yield from $this->timeZoneFactory->createComponents($calendar->getUniqueTimeZones());
    }

    /**
     * @return Generator<Property>
     */
    protected function getProperties(Calendar $calendar): Generator
    {
        /* @see https://www.ietf.org/rfc/rfc5545.html#section-3.7.3 */
        yield new Property('PRODID', new TextValue($calendar->getProductIdentifier()));
        /* @see https://www.ietf.org/rfc/rfc5545.html#section-3.7.4 */
        yield new Property('VERSION', new TextValue('2.0'));
        /* @see https://www.ietf.org/rfc/rfc5545.html#section-3.7.1 */
        yield new Property('CALSCALE', new TextValue('GREGORIAN'));

        /* @see https://www.ietf.org/rfc/rfc5545.html#section-3.7.2 */
        if ($calendar->hasMethod()) {
            yield new Property('METHOD', $this->getCalendarMethodTextValue($calendar->getMethod()));
        }

        /* @see https://www.rfc-editor.org/rfc/rfc7986.html#section-5.1 */
        if ($calendar->hasCalName()) {
            $name = new TextValue($calendar->getCalName());
            yield new Property('NAME', $name);
            yield new Property('X-WR-CALNAME', $name);
        }

        /* @see https://www.rfc-editor.org/rfc/rfc7986.html#section-5.2 */
        if ($calendar->hasCalDescription()) {
            $description = new TextValue($calendar->getCalDescription());
            yield new Property('DESCRIPTION', $description);
            yield new Property('X-WR-CALDESC', $description);
        }

        /* @see https://www.rfc-editor.org/rfc/rfc7986.html#section-5.7 */
        $refreshInterval = $calendar->getRefreshInterval();
        if ($refreshInterval !== null) {
            $duration = new DurationValue(clone $refreshInterval);
            if (!$duration->isPositive()) {
                throw new InvalidArgumentException('The refresh interval must be a positive duration.');
            }

            yield new Property(
                'REFRESH-INTERVAL',
                $duration,
                [new Parameter('VALUE', new TextValue('DURATION'))]
            );
        }

        $publishedTTL = $calendar->getPublishedTTL();
        if ($publishedTTL) {
            /* @see http://msdn.microsoft.com/en-us/library/ee178699(v=exchg.80).aspx */
            yield new Property('X-PUBLISHED-TTL', new DurationValue($publishedTTL));
        }
    }

    private function getCalendarMethodTextValue(CalendarMethod $method): TextValue
    {
        if ($method === CalendarMethod::PUBLISH()) {
            return new TextValue('PUBLISH');
        }

        if ($method === CalendarMethod::REQUEST()) {
            return new TextValue('REQUEST');
        }

        if ($method === CalendarMethod::REPLY()) {
            return new TextValue('REPLY');
        }

        if ($method === CalendarMethod::ADD()) {
            return new TextValue('ADD');
        }

        if ($method === CalendarMethod::CANCEL()) {
            return new TextValue('CANCEL');
        }

        if ($method === CalendarMethod::REFRESH()) {
            return new TextValue('REFRESH');
        }

        if ($method === CalendarMethod::COUNTER()) {
            return new TextValue('COUNTER');
        }

        if ($method === CalendarMethod::DECLINECOUNTER()) {
            return new TextValue('DECLINECOUNTER');
        }

        throw new UnexpectedValueException(sprintf('The enum %s resulted into an unknown method type value that is not yet implemented.', CalendarMethod::class));
    }
}
