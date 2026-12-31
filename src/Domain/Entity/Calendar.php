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
use Eluceo\iCal\Domain\Collection\Events;
use Eluceo\iCal\Domain\Collection\EventsArray;
use Eluceo\iCal\Domain\Collection\EventsGenerator;
use Eluceo\iCal\Domain\Enum\CalendarMethod;
use InvalidArgumentException;
use Iterator;

class Calendar
{
    private string $productIdentifier = '-//eluceo/ical//2.0/EN';
    private ?CalendarMethod $method = null;

    private ?string $calName = null;
    private ?string $calDescription = null;

    private ?DateInterval $publishedTTL = null;
    private ?DateInterval $refreshInterval = null;

    private Events $events;

    /**
     * @var array<TimeZone>
     */
    private array $timeZones = [];

    /**
     * @var array<Todo>
     */
    private array $todos = [];

    /**
     * @param array<array-key, Event>|Iterator<Event>|Events $events
     */
    public function __construct($events = [])
    {
        $this->events = $this->ensureEventsObject($events);
    }

    /**
     * @param array<array-key, Event>|Iterator<Event>|Events $events
     */
    private function ensureEventsObject($events = []): Events
    {
        if ($events instanceof Events) {
            return $events;
        }

        if (is_array($events)) {
            return new EventsArray($events);
        }

        if ($events instanceof Iterator) {
            return new EventsGenerator($events);
        }

        /* @phpstan-ignore-next-line Even though the next line should not reachable, we keep the exception in case the types are not matching */
        throw new InvalidArgumentException('$events must be an array, an object implementing Iterator or an instance of Events.');
    }

    public function getPublishedTTL(): ?DateInterval
    {
        return $this->publishedTTL;
    }

    public function setPublishedTTL(?DateInterval $ttl): self
    {
        $this->publishedTTL = $ttl;

        return $this;
    }

    public function getRefreshInterval(): ?DateInterval
    {
        return $this->refreshInterval;
    }

    public function setRefreshInterval(?DateInterval $refreshInterval): self
    {
        $this->refreshInterval = $refreshInterval;

        return $this;
    }

    public function getProductIdentifier(): string
    {
        return $this->productIdentifier;
    }

    public function setProductIdentifier(string $productIdentifier): self
    {
        $this->productIdentifier = $productIdentifier;

        return $this;
    }

    public function getMethod(): CalendarMethod
    {
        assert($this->method !== null);

        return $this->method;
    }

    public function hasMethod(): bool
    {
        return $this->method !== null;
    }

    public function setMethod(CalendarMethod $method): self
    {
        $this->method = $method;

        return $this;
    }

    public function unsetMethod(): self
    {
        $this->method = null;

        return $this;
    }

    public function getCalName(): string
    {
        assert($this->calName !== null);

        return $this->calName;
    }

    public function setCalName(string $calName): self
    {
        $this->calName = $calName;

        return $this;
    }

    public function hasCalName(): bool
    {
        return $this->calName !== null;
    }

    public function unsetCalName(): self
    {
        $this->calName = null;

        return $this;
    }

    public function getCalDescription(): string
    {
        assert($this->calDescription !== null);

        return $this->calDescription;
    }

    public function setCalDescription(string $calDescription): self
    {
        $this->calDescription = $calDescription;

        return $this;
    }

    public function hasCalDescription(): bool
    {
        return $this->calDescription !== null;
    }

    public function unsetCalDescription(): self
    {
        $this->calDescription = null;

        return $this;
    }

    public function getEvents(): Events
    {
        return $this->events;
    }

    public function addEvent(Event $event): self
    {
        $this->events->addEvent($event);

        return $this;
    }

    /**
     * @return array<TimeZone>
     */
    public function getTimeZones(): array
    {
        return $this->timeZones;
    }

    public function addTimeZone(TimeZone $timeZone): self
    {
        $this->timeZones[] = $timeZone;

        return $this;
    }

    /**
     * @return array<Todo>
     */
    public function getTodos(): array
    {
        return $this->todos;
    }

    public function addTodo(Todo $todo): self
    {
        $this->todos[] = $todo;

        return $this;
    }

    /**
     * Returns one time zone per unique time zone identifier, whose transitions
     * are the chronological union of the transitions of all time zones sharing
     * that identifier. The first transition added for an instant wins.
     *
     * @return list<TimeZone>
     */
    public function getUniqueTimeZones(): array
    {
        $timeZonesById = [];
        foreach ($this->timeZones as $timeZone) {
            $timeZonesById[$timeZone->getTimeZoneId()][] = $timeZone;
        }

        $uniqueTimeZones = [];
        foreach ($timeZonesById as $timeZones) {
            $uniqueTimeZones[] = TimeZone::merge(...$timeZones);
        }

        return $uniqueTimeZones;
    }
}
