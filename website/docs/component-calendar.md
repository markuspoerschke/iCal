---
title: Calendar
---

The calendar is basically a collection of events.
A calendar can be represented as a `.ical` file.

## Adding events

Events can be either added via the named constructor:

```php
use Eluceo\iCal\Domain\Entity\Calendar;
use Eluceo\iCal\Domain\Entity\Event;

$events = [
    new Event(),
    new Event(),
];

$calendar = new Calendar($events);
```

or calling the `addEvent` method:

```php
use Eluceo\iCal\Domain\Entity\Calendar;
use Eluceo\iCal\Domain\Entity\Event;

$calendar = new Calendar();
$calendar
    ->addEvent(new Event())
    ->addEvent(new Event());
```

or providing a generator, that creates events:

```php
use Eluceo\iCal\Domain\Entity\Calendar;
use Eluceo\iCal\Domain\Entity\Event;

$eventGenerator = function(): Generator {
    yield new Event();
    yield new Event();
};

$calendar = new Calendar($eventGenerator());
```

## Calendar name, description and refresh interval

Use a name and description to help subscribers identify the calendar.
The refresh interval suggests how long clients should wait between checks for updates.
For example, the following calendar suggests a minimum of two hours between checks.

```php
use Eluceo\iCal\Domain\Entity\Calendar;

$calendar = new Calendar();
$calendar
    ->setCalName('Team availability')
    ->setCalDescription('Holidays and planned absences')
    ->setRefreshInterval(new DateInterval('PT2H'));
```

The calendar includes the [RFC 7986](https://www.rfc-editor.org/rfc/rfc7986.html#section-5.1) properties and their legacy equivalents where available.

```text
NAME:Team availability
X-WR-CALNAME:Team availability
DESCRIPTION:Holidays and planned absences
X-WR-CALDESC:Holidays and planned absences
REFRESH-INTERVAL;VALUE=DURATION:PT2H
```

Pass a positive duration for [`REFRESH-INTERVAL`](https://www.rfc-editor.org/rfc/rfc7986.html#section-5.7).
`CalendarFactory::createCalendar()` rejects zero and negative intervals.
Clients may ignore the suggestion. For clients that use [`X-PUBLISHED-TTL`](./non-standard-properties.md#x-published-ttl), set it separately with `setPublishedTTL()`.

To clear these values, call `unsetCalName()`, `unsetCalDescription()` or `setRefreshInterval(null)`.

## Scheduling method

The optional `METHOD` property tells recipients what to do with a calendar, such as treating it as a meeting invitation or a cancellation.
It appears at most once on `VCALENDAR` and applies to the whole calendar.
By default, the calendar has no method and represents a snapshot of calendar data.
See [RFC 5545 section 3.7.2](https://datatracker.ietf.org/doc/html/rfc5545#section-3.7.2).

[RFC 5546 section 1.4](https://datatracker.ietf.org/doc/html/rfc5546#section-1.4) defines eight iTIP methods.
For events, they have the following meanings.

| Method           | Meaning                                                              |
| ---------------- | -------------------------------------------------------------------- |
| `PUBLISH`        | Announce an event without asking recipients to respond.              |
| `REQUEST`        | Invite attendees to an event or update an existing invitation.       |
| `REPLY`          | Tell the organizer whether you will attend.                          |
| `ADD`            | Add one or more occurrences to a recurring event.                    |
| `CANCEL`         | Cancel an event or specific occurrences.                             |
| `REFRESH`        | Ask the organizer for the latest event details.                      |
| `COUNTER`        | Propose a change to the organizer, such as a different meeting time. |
| `DECLINECOUNTER` | Reject an attendee's proposed change as the organizer.               |

### Inviting an attendee

Set `CalendarMethod::REQUEST()` on the calendar that contains the meeting.

```php
use Eluceo\iCal\Domain\Entity\Attendee;
use Eluceo\iCal\Domain\Entity\Calendar;
use Eluceo\iCal\Domain\Entity\Event;
use Eluceo\iCal\Domain\Enum\CalendarMethod;
use Eluceo\iCal\Domain\ValueObject\DateTime as CalendarDateTime;
use Eluceo\iCal\Domain\ValueObject\EmailAddress;
use Eluceo\iCal\Domain\ValueObject\Organizer;
use Eluceo\iCal\Domain\ValueObject\TimeSpan;
use Eluceo\iCal\Domain\ValueObject\UniqueIdentifier;
use Eluceo\iCal\Presentation\Factory\CalendarFactory;

$event = (new Event(new UniqueIdentifier('design-review-42@example.com')))
    ->setSummary('Design review')
    ->setOccurrence(new TimeSpan(
        new CalendarDateTime(new DateTimeImmutable('2027-05-04 10:00 UTC'), true),
        new CalendarDateTime(new DateTimeImmutable('2027-05-04 10:30 UTC'), true)
    ))
    ->setOrganizer(new Organizer(new EmailAddress('alex@example.com')))
    ->addAttendee(new Attendee(new EmailAddress('sam@example.com')));

$calendar = new Calendar([$event]);
$calendar->setMethod(CalendarMethod::REQUEST());

$factory = new CalendarFactory();
$invitation = (string) $factory->createCalendar($calendar);
```

### Cancelling the event

Reuse the event from the invitation to keep its original `UID`.
Calling `setMethod()` again replaces the previous method.
Set the event status separately to produce `METHOD:CANCEL` on `VCALENDAR` and `STATUS:CANCELLED` on `VEVENT`.

```php
use Eluceo\iCal\Domain\Enum\EventStatus;

$event->setStatus(EventStatus::CANCELLED())->touch();
$calendar->setMethod(CalendarMethod::CANCEL());

$cancellation = (string) $factory->createCalendar($calendar);
```

Setting `METHOD` alone does not ensure compliance with the method-specific rules in
[RFC 5546 section 3.2](https://datatracker.ietf.org/doc/html/rfc5546#section-3.2).
For example, a cancellation also requires an incremented `SEQUENCE` value, which the example above omits.

To omit `METHOD` from subsequent output, call `$calendar->unsetMethod()` before creating the next calendar component.
This leaves the event status unchanged.

### Sending a calendar by email

When sending an iCalendar object in a MIME message, include both the `METHOD` property and the matching `method` parameter in the `Content-Type` header, or omit both.
For the invitation above, use the following header.

```text
Content-Type: text/calendar; charset=UTF-8; method=REQUEST
```

## Adding time zones

When working with local times, time zone definitions should be added:

```php
use Eluceo\iCal\Domain\Entity\Calendar;
use Eluceo\iCal\Domain\Entity\TimeZone;
use DateTimeZone as PhpDateTimeZone;

$calendar = new Calendar();
$calendar
    ->addTimeZone(TimeZone::createFromPhpDateTimeZone(new PhpDateTimeZone('Europe/Berlin')))
    ->addTimeZone(TimeZone::createFromPhpDateTimeZone(new PhpDateTimeZone('Europe/London')))
;
```
