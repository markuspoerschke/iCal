<?php

/*
 * This file is part of the eluceo/iCal package.
 *
 * (c) 2027 Markus Poerschke <markus@poerschke.nrw>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Unit\Presentation\Factory;

use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
use Eluceo\iCal\Domain\Entity\Attendee;
use Eluceo\iCal\Domain\Entity\Event;
use Eluceo\iCal\Domain\Enum\CalendarUserType;
use Eluceo\iCal\Domain\Enum\EventStatus;
use Eluceo\iCal\Domain\Enum\MsBusyStatus;
use Eluceo\iCal\Domain\Enum\ParticipationStatus;
use Eluceo\iCal\Domain\Enum\RecurrenceFrequency;
use Eluceo\iCal\Domain\Enum\RoleType;
use Eluceo\iCal\Domain\Enum\Transparency;
use Eluceo\iCal\Domain\ValueObject\Alarm;
use Eluceo\iCal\Domain\ValueObject\Alarm\AbsoluteDateTimeTrigger;
use Eluceo\iCal\Domain\ValueObject\Alarm\AudioAction;
use Eluceo\iCal\Domain\ValueObject\Alarm\RelativeTrigger;
use Eluceo\iCal\Domain\ValueObject\Attachment;
use Eluceo\iCal\Domain\ValueObject\BinaryContent;
use Eluceo\iCal\Domain\ValueObject\Category;
use Eluceo\iCal\Domain\ValueObject\Date;
use Eluceo\iCal\Domain\ValueObject\DateTime;
use Eluceo\iCal\Domain\ValueObject\EmailAddress;
use Eluceo\iCal\Domain\ValueObject\GeographicPosition;
use Eluceo\iCal\Domain\ValueObject\Location;
use Eluceo\iCal\Domain\ValueObject\Member;
use Eluceo\iCal\Domain\ValueObject\MultiDay;
use Eluceo\iCal\Domain\ValueObject\Occurrence;
use Eluceo\iCal\Domain\ValueObject\Organizer;
use Eluceo\iCal\Domain\ValueObject\PointInTime;
use Eluceo\iCal\Domain\ValueObject\RecurrenceRule;
use Eluceo\iCal\Domain\ValueObject\SingleDay;
use Eluceo\iCal\Domain\ValueObject\StartOnly;
use Eluceo\iCal\Domain\ValueObject\TimeSpan;
use Eluceo\iCal\Domain\ValueObject\Timestamp;
use Eluceo\iCal\Domain\ValueObject\UniqueIdentifier;
use Eluceo\iCal\Domain\ValueObject\Uri;
use Eluceo\iCal\Presentation\ContentLine;
use Eluceo\iCal\Presentation\Factory\EventFactory;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class EventFactoryTest extends TestCase
{
    public function testMinimalEvent()
    {
        $currentTime = new Timestamp(
            DateTimeImmutable::createFromFormat(
                'Y-m-d H:i:s',
                '2019-11-10 11:22:33',
                new DateTimeZone('UTC')
            )
        );

        $lastModified = new Timestamp(
            DateTimeImmutable::createFromFormat(
                'Y-m-d H:i:s',
                '2019-10-09 10:11:22',
                new DateTimeZone('UTC')
            )
        );

        $event = (new Event(new UniqueIdentifier('event1')))
            ->touch($currentTime)
            ->setLastModified($lastModified)
        ;

        $expected = implode(ContentLine::LINE_SEPARATOR, [
            'BEGIN:VEVENT',
            'UID:event1',
            'DTSTAMP:20191110T112233Z',
            'LAST-MODIFIED:20191009T101122Z',
            'END:VEVENT',
            '',
        ]);

        self::assertSame($expected, (string) (new EventFactory())->createComponent($event));
    }

    public function testEventWithSummaryAndDescription()
    {
        $event = (new Event())
            ->setSummary('Lorem Summary')
            ->setDescription('Lorem Description');

        self::assertEventRendersCorrect($event, [
            'SUMMARY:Lorem Summary',
            'DESCRIPTION:Lorem Description',
        ]);
    }

    public function testWithDescriptionAndHtmlDescription()
    {
        $event = (new Event())
            ->setDescription('Lorem Description')
            ->setHtmlDescription('<p>Lorem Description</p>');

        self::assertEventRendersCorrect($event, [
            'DESCRIPTION:Lorem Description',
            'X-ALT-DESC;FMTTYPE=text/html:<p>Lorem Description</p>',
        ]);
    }

    public function testEventWithLocation()
    {
        $geographicalPosition = new GeographicPosition(51.333333333333, 7.05);
        $location = (new Location('Location Name', 'Somewhere'))->withGeographicPosition($geographicalPosition);
        $event = (new Event())->setLocation($location);

        self::assertEventRendersCorrect(
            $event,
            [
                'LOCATION:Location Name',
                'GEO:51.333333;7.050000',
                'X-APPLE-STRUCTURED-LOCATION;VALUE=URI;X-ADDRESS=Location Name;X-APPLE-RADIU',
                ' S=49;X-TITLE=Somewhere:geo:51.333333,7.050000',
            ]
        );
    }

    public function testStructuredLocationWithCommaAndSemicolon(): void
    {
        $location = (new Location('Velbert, NRW', 'Halle; West'))
            ->withGeographicPosition(new GeographicPosition(51.34, 7.04));
        $event = (new Event())->setLocation($location);

        self::assertEventRendersCorrect($event, [
            'LOCATION:Velbert\\, NRW',
            'GEO:51.340000;7.040000',
            'X-APPLE-STRUCTURED-LOCATION;VALUE=URI;X-ADDRESS="Velbert, NRW";X-APPLE-RADI',
            ' US=49;X-TITLE="Halle; West":geo:51.340000,7.040000',
        ]);
    }

    public function testSingleDayEvent()
    {
        $event = (new Event())->setOccurrence(new SingleDay(new Date(DateTimeImmutable::createFromFormat('Y-m-d', '2030-12-24'))));

        self::assertEventRendersCorrect($event, [
            'DTSTART;VALUE=DATE:20301224',
            'X-MICROSOFT-CDO-ALLDAYEVENT:TRUE',
        ]);
    }

    public function testMultiDayEvent()
    {
        $firstDay = new Date(DateTimeImmutable::createFromFormat('Y-m-d', '2030-12-24'));
        $lastDay = new Date(DateTimeImmutable::createFromFormat('Y-m-d', '2030-12-26'));
        $occurrence = new MultiDay($firstDay, $lastDay);
        $event = (new Event())->setOccurrence($occurrence);

        self::assertEventRendersCorrect($event, [
            'DTSTART;VALUE=DATE:20301224',
            'DTEND;VALUE=DATE:20301227',
            'X-MICROSOFT-CDO-ALLDAYEVENT:TRUE',
        ]);
    }

    public function testTimespanEvent()
    {
        $begin = new DateTime(DateTimeImmutable::createFromFormat('Y-m-d H:i', '2030-12-24 12:15'), false);
        $end = new DateTime(DateTimeImmutable::createFromFormat('Y-m-d H:i', '2030-12-24 13:45'), false);
        $occurrence = new TimeSpan($begin, $end);
        $event = (new Event())->setOccurrence($occurrence);

        self::assertEventRendersCorrect($event, [
            'DTSTART:20301224T121500',
            'DTEND:20301224T134500',
        ]);
    }

    public function testTimespanEventWithAlarmRelativeToEnd(): void
    {
        $begin = new DateTime(new DateTimeImmutable('2030-12-24 12:15:00'), false);
        $end = new DateTime(new DateTimeImmutable('2030-12-24 13:45:00'), false);
        $trigger = (new RelativeTrigger(new DateInterval('PT15M')))->withRelationToEnd();
        $event = (new Event())
            ->setOccurrence(new TimeSpan($begin, $end))
            ->addAlarm(new Alarm(new AudioAction(), $trigger));

        self::assertEventRendersCorrect($event, [
            'DTSTART:20301224T121500',
            'DTEND:20301224T134500',
            'BEGIN:VALARM',
            'ACTION:AUDIO',
            'TRIGGER;RELATED=END:PT15M',
            'END:VALARM',
        ]);
    }

    public static function startOnlyProvider(): array
    {
        return [
            'floating' => ['Europe/Berlin', false, 'DTSTART:20301224T121500'],
            'UTC' => ['UTC', true, 'DTSTART:20301224T121500Z'],
            'with time zone' => ['Europe/Berlin', true, 'DTSTART;TZID=Europe/Berlin:20301224T121500'],
        ];
    }

    /**
     * @dataProvider startOnlyProvider
     */
    public function testStartOnlyEvent(string $timeZone, bool $applyTimeZone, string $expected): void
    {
        $begin = new DateTime(new DateTimeImmutable('2030-12-24 12:15:00', new DateTimeZone($timeZone)), $applyTimeZone);
        $event = (new Event())->setOccurrence(new StartOnly($begin));

        self::assertEventRendersCorrect($event, [$expected]);
    }

    public function testStartOnlyEventWithStartRelativeAndAbsoluteAlarms(): void
    {
        $begin = new DateTime(new DateTimeImmutable('2030-12-24 12:15:00 UTC'), true);
        $relative = new RelativeTrigger(new DateInterval('PT0S'));
        $absolute = new AbsoluteDateTimeTrigger(new Timestamp(new DateTimeImmutable('2030-12-24 12:00:00 UTC')));
        $event = (new Event())
            ->setOccurrence(new StartOnly($begin))
            ->addAlarm(new Alarm(new AudioAction(), $relative))
            ->addAlarm(new Alarm(new AudioAction(), $absolute));

        self::assertEventRendersCorrect($event, [
            'DTSTART:20301224T121500Z',
            'BEGIN:VALARM',
            'ACTION:AUDIO',
            'TRIGGER:PT0S',
            'END:VALARM',
            'BEGIN:VALARM',
            'ACTION:AUDIO',
            'TRIGGER;VALUE=DATE-TIME:20301224T120000Z',
            'END:VALARM',
        ]);
    }

    public function testStartOnlyEventRejectsAlarmRelativeToEnd(): void
    {
        $begin = new DateTime(new DateTimeImmutable('2030-12-24 12:15:00'), false);
        $trigger = (new RelativeTrigger(new DateInterval('PT15M')))->withRelationToEnd();
        $event = (new Event())
            ->addAlarm(new Alarm(new AudioAction(), $trigger))
            ->setOccurrence(new StartOnly($begin));

        $this->expectException(InvalidArgumentException::class);
        (new EventFactory())->createComponent($event);
    }

    public function testUrlAttachments()
    {
        $event = (new Event())
            ->addAttachment(
                new Attachment(
                    new Uri('http://example.com/document.txt'),
                    'text/plain')
            );

        self::assertEventRendersCorrect($event, [
            'ATTACH;FMTTYPE=text/plain:http://example.com/document.txt',
        ]);
    }

    public function testFileAttachments()
    {
        $event = (new Event())
            ->addAttachment(
                new Attachment(
                    new BinaryContent('Hello World!'),
                    'text/plain'
                )
            );

        self::assertEventRendersCorrect($event, [
            'ATTACH;FMTTYPE=text/plain;ENCODING=BASE64;VALUE=BINARY:SGVsbG8gV29ybGQh',
        ]);
    }

    public function testOrganizer()
    {
        $event = (new Event())
            ->setOrganizer(new Organizer(
                new EmailAddress('test@example.com'),
                'Test Display Name',
                new Uri('example://directory-entry'),
                new EmailAddress('sendby@example.com')
            ));

        self::assertEventRendersCorrect($event, [
            'ORGANIZER;CN=Test Display Name;DIR="example://directory-entry";SENT-BY="mai',
            ' lto:sendby@example.com":mailto:test@example.com',
        ]);
    }

    public function testOrganizerAndAttendeeWithReservedCharacters(): void
    {
        $event = (new Event())
            ->setOrganizer(new Organizer(new EmailAddress('john?dev@example.org')))
            ->addAttendee(new Attendee(new EmailAddress('john#dev@example.org')));

        self::assertEventRendersCorrect($event, [
            'ORGANIZER:mailto:john%3Fdev@example.org',
            'ATTENDEE:mailto:john%23dev@example.org',
        ]);
    }

    public function testOrganizerWithReservedCharactersInSentBy(): void
    {
        $event = (new Event())
            ->setOrganizer(new Organizer(
                new EmailAddress('owner@example.org'),
                sentBy: new EmailAddress('john&dev@example.org')
            ));

        self::assertEventRendersCorrect($event, [
            'ORGANIZER;SENT-BY="mailto:john%26dev@example.org":mailto:owner@example.org',
        ]);
    }

    public function testAttendeeQuotesEachMemberAndDelegateUri(): void
    {
        $attendee = (new Attendee(new EmailAddress('owner@example.org')))
            ->addMember(new Member(new EmailAddress('john#dev@example.org')))
            ->addMember(new Member(new EmailAddress('staff@example.org')))
            ->addDelegatedTo(new EmailAddress('john?dev@example.org'))
            ->addDelegatedTo(new EmailAddress('ben+tag@example.org'))
            ->addDelegatedFrom(new EmailAddress('john&dev@example.org'))
            ->addDelegatedFrom(new EmailAddress('eve@example.org'));

        self::assertEventRendersCorrect((new Event())->addAttendee($attendee), [
            'ATTENDEE;MEMBER="mailto:john%23dev@example.org","mailto:staff@example.org";',
            ' DELEGATED-TO="mailto:john%3Fdev@example.org","mailto:ben+tag@example.org";',
            ' DELEGATED-FROM="mailto:john%26dev@example.org","mailto:eve@example.org":ma',
            ' ilto:owner@example.org',
        ]);
    }

    public function testOneAttendee()
    {
        $event = (new Event())
            ->addAttendee(new Attendee(
                new EmailAddress('test@example.com')
            ));

        self::assertEventRendersCorrect($event, [
            'ATTENDEE:mailto:test@example.com',
        ]);
    }

    public function testMultipleAttendees()
    {
        $event = (new Event())
            ->addAttendee(new Attendee(
                new EmailAddress('test@example.com')
            ))
            ->addAttendee(new Attendee(
                new EmailAddress('test2@example.net')
            ));

        self::assertEventRendersCorrect($event, [
            'ATTENDEE:mailto:test@example.com',
            'ATTENDEE:mailto:test2@example.net',
        ]);
    }

    /*  public function testAttendeeWithCN()
     {
         $event = (new Event())
             ->addAttendee(new Attendee(
                 new EmailAddress('test@example.com'),
                 null,
                 'Test Display Name',
             ));

         self::assertEventRendersCorrect($event, [
             'ATTENDEE;CN=Test Display Name:mailto:test@example.com',
         ]);
     } */

    public function testAttendeeWithIndividualCUtype()
    {
        $attendee = new Attendee(new EmailAddress('test@example.com'));
        $attendee->setCalendarUserType(CalendarUserType::INDIVIDUAL());

        $event = (new Event())
            ->addAttendee($attendee);

        self::assertEventRendersCorrect($event, [
            'ATTENDEE;CUTYPE=INDIVIDUAL:mailto:test@example.com',
        ]);
    }

    public function testAttendeeWithGroupCUtype()
    {
        $attendee = new Attendee(new EmailAddress('test@example.com'));
        $attendee->setCalendarUserType(CalendarUserType::GROUP());

        $event = (new Event())
            ->addAttendee($attendee);

        self::assertEventRendersCorrect($event, [
            'ATTENDEE;CUTYPE=GROUP:mailto:test@example.com',
        ]);
    }

    public function testAttendeeWithResourceCUtype()
    {
        $attendee = new Attendee(new EmailAddress('test@example.com'));
        $attendee->setCalendarUserType(CalendarUserType::RESOURCE());

        $event = (new Event())
            ->addAttendee($attendee);

        self::assertEventRendersCorrect($event, [
            'ATTENDEE;CUTYPE=RESOURCE:mailto:test@example.com',
        ]);
    }

    public function testAttendeeWithRoomCUtype()
    {
        $attendee = new Attendee(new EmailAddress('test@example.com'));
        $attendee->setCalendarUserType(CalendarUserType::ROOM());

        $event = (new Event())
            ->addAttendee($attendee);

        self::assertEventRendersCorrect($event, [
            'ATTENDEE;CUTYPE=ROOM:mailto:test@example.com',
        ]);
    }

    public function testAttendeeWithUnknownCUtype()
    {
        $attendee = new Attendee(new EmailAddress('test@example.com'));
        $attendee->setCalendarUserType(CalendarUserType::UNKNOWN());

        $event = (new Event())
            ->addAttendee($attendee);
        self::assertEventRendersCorrect($event, [
            'ATTENDEE;CUTYPE=UNKNOWN:mailto:test@example.com',
        ]);
    }

    public function testAttendeeWithOneMember()
    {
        $attendee = new Attendee(new EmailAddress('test@example.com'));
        $attendee->setCalendarUserType(CalendarUserType::INDIVIDUAL());

        $event = (new Event())
            ->addAttendee($attendee);

        self::assertEventRendersCorrect($event, [
            'ATTENDEE;CUTYPE=INDIVIDUAL:mailto:test@example.com',
        ]);
    }

    public function testAttendeeWithMultipleMembers()
    {
        $attendee = new Attendee(new EmailAddress('test@example.com'));
        $attendee->setCalendarUserType(CalendarUserType::INDIVIDUAL())
            ->addMember(new Member(new EmailAddress('test@example.com')))
            ->addMember(new Member(new EmailAddress('test@example.net')));

        $event = (new Event())
            ->addAttendee($attendee);

        self::assertEventRendersCorrect($event, [
            'ATTENDEE;CUTYPE=INDIVIDUAL;MEMBER="mailto:test@example.com","mailto:test@ex',
            ' ample.net":mailto:test@example.com',
        ]);
    }

    public function testAttendeeWithChairRole()
    {
        $attendee = new Attendee(new EmailAddress('test@example.com'));
        $attendee->setRole(RoleType::CHAIR());

        $event = (new Event())
            ->addAttendee($attendee);

        self::assertEventRendersCorrect($event, [
            'ATTENDEE;ROLE=CHAIR:mailto:test@example.com',
        ]);
    }

    public function testAttendeeWithReqParticipantRole()
    {
        $attendee = new Attendee(
            new EmailAddress('test@example.com'),
        );
        $attendee->setRole(RoleType::REQ_PARTICIPANT());

        $event = (new Event())
            ->addAttendee($attendee);

        self::assertEventRendersCorrect($event, [
            'ATTENDEE;ROLE=REQ-PARTICIPANT:mailto:test@example.com',
        ]);
    }

    public function testAttendeeWithParticipationStatusNeedsAction()
    {
        $attendee = new Attendee(
            new EmailAddress('test@example.com'),
        );

        $attendee->setParticipationStatus(ParticipationStatus::NEEDS_ACTION());

        $event = (new Event())
            ->addAttendee($attendee);

        self::assertEventRendersCorrect($event, [
            'ATTENDEE;PARTSTAT=NEEDS-ACTION:mailto:test@example.com',
        ]);
    }

    public function testAttendeeNoRSVPSet()
    {
        $attendee = new Attendee(
            new EmailAddress('test@example.com'),
        );

        $event = (new Event())
            ->addAttendee($attendee);

        self::assertEventRendersCorrect($event, [
            'ATTENDEE:mailto:test@example.com',
        ]);
    }

    public function testAttendeeWithRSVP()
    {
        $attendee = new Attendee(
            new EmailAddress('test@example.com'),
        );

        $attendee->setResponseNeededFromAttendee(true);

        $event = (new Event())
            ->addAttendee($attendee);

        self::assertEventRendersCorrect($event, [
            'ATTENDEE;RSVP=TRUE:mailto:test@example.com',
        ]);
    }

    public function testAttendeeWithoutRSVP()
    {
        $attendee = new Attendee(
            new EmailAddress('test@example.com'),
        );

        $attendee->setResponseNeededFromAttendee(false);

        $event = (new Event())
            ->addAttendee($attendee);

        self::assertEventRendersCorrect($event, [
            'ATTENDEE;RSVP=FALSE:mailto:test@example.com',
        ]);
    }

    public function testAttendeeWithDelegatedTo()
    {
        $attendee = new Attendee(
            new EmailAddress('jsmith@example.com'),
        );

        $attendee->addDelegatedTo(
            new EmailAddress('jdoe@example.com')
        )->addDelegatedTo(
            new EmailAddress('jqpublic@example.com')
        );

        $event = (new Event())
            ->addAttendee($attendee);

        self::assertEventRendersCorrect($event, [
            'ATTENDEE;DELEGATED-TO="mailto:jdoe@example.com","mailto:jqpublic@example.co',
            ' m":mailto:jsmith@example.com',
        ]);
    }

    public function testAttendeeWithDelegatedFrom()
    {
        $attendee = new Attendee(
            new EmailAddress('jdoe@example.com'),
        );

        $attendee->addDelegatedFrom(
            new EmailAddress('jsmith@example.com')
        );

        $event = (new Event())
            ->addAttendee($attendee);

        self::assertEventRendersCorrect($event, [
            'ATTENDEE;DELEGATED-FROM="mailto:jsmith@example.com":mailto:jdoe@example.com',
        ]);
    }

    public function testAttendeeWithSentBy()
    {
        $attendee = new Attendee(
            new EmailAddress('jdoe@example.com'),
        );

        $attendee->addSentBy(
            new EmailAddress('sray@example.com')
        );

        $event = (new Event())
            ->addAttendee($attendee);

        self::assertEventRendersCorrect($event, [
            'ATTENDEE;SENT-BY="mailto:sray@example.com":mailto:jdoe@example.com',
        ]);
    }

    public function testAttendeeWithCommonName()
    {
        $attendee = new Attendee(
            new EmailAddress('jdoe@example.com'),
        );

        $attendee->setDisplayName('Test Example');

        $event = (new Event())
            ->addAttendee($attendee);

        self::assertEventRendersCorrect($event, [
            'ATTENDEE;CN=Test Example:mailto:jdoe@example.com',
        ]);
    }

    public function testAttendeeWithDirectoryEntryRef()
    {
        $attendee = new Attendee(
            new EmailAddress('jdoe@example.com'),
        );

        $attendee->setDirectoryEntryReference(new Uri('ldap://example.com:6666/o=ABC%20Industries,c=US???(cn=Jim%20Dolittle)'));

        $event = (new Event())
            ->addAttendee($attendee);

        self::assertEventRendersCorrect($event, [
            'ATTENDEE;DIR="ldap://example.com:6666/o=ABC%20Industries,c=US???(cn=Jim%20D',
            ' olittle)":mailto:jdoe@example.com',
        ]);
    }

    public function testAttendeeWithLanguage()
    {
        $attendee = new Attendee(
            new EmailAddress('jdoe@example.com'),
        );

        $attendee->setLanguage('en-US');

        $event = (new Event())
            ->addAttendee($attendee);

        self::assertEventRendersCorrect($event, [
            'ATTENDEE;LANGUAGE=en-US:mailto:jdoe@example.com',
        ]);
    }

    public function testEventUrl()
    {
        $event = (new Event())
            ->setUrl(new Uri('https://example.org/calendarevent'));

        self::assertEventRendersCorrect($event, [
            'URL:https://example.org/calendarevent',
        ]);
    }

    public function testEventUrlAndAttachmentPreserveUriDelimiters(): void
    {
        $uri = new Uri('https://example.com/a;b,c');
        $event = (new Event())
            ->setUrl($uri)
            ->addAttachment(new Attachment($uri));

        self::assertEventRendersCorrect($event, [
            'URL:https://example.com/a;b,c',
            'ATTACH:https://example.com/a;b,c',
        ]);
    }

    public function testEventWithOneCategory()
    {
        $category = new Category('category');
        $event = (new Event())->addCategory($category);

        self::assertEventRendersCorrect(
            $event,
            [
                'CATEGORIES:category',
            ]
        );
    }

    public function testEventWithMultipleCategories()
    {
        $event = (new Event())
            ->addCategory(new Category('category 1'))
            ->addCategory(new Category('category 2'));

        self::assertEventRendersCorrect(
            $event,
            [
                'CATEGORIES:category 1,category 2',
            ]
        );
    }

    public function testEventWithCommaInCategoryName(): void
    {
        $event = (new Event())
            ->addCategory(new Category('Sales, Europe'))
            ->addCategory(new Category('IT'));

        self::assertEventRendersCorrect($event, [
            'CATEGORIES:Sales\\, Europe,IT',
        ]);
    }

    public function testEventWithCancelledStatus(): void
    {
        $event = (new Event())->setStatus(EventStatus::CANCELLED());

        self::assertEventRendersCorrect($event, [
            'STATUS:CANCELLED',
        ]);
    }

    public function testEventWithConfirmedStatus(): void
    {
        $event = (new Event())->setStatus(EventStatus::CONFIRMED());

        self::assertEventRendersCorrect($event, [
            'STATUS:CONFIRMED',
        ]);
    }

    public function testEventWithTentativeStatus(): void
    {
        $event = (new Event())->setStatus(EventStatus::TENTATIVE());

        self::assertEventRendersCorrect($event, [
            'STATUS:TENTATIVE',
        ]);
    }

    public function testTransparentEvent(): void
    {
        $event = (new Event())->setTransparency(Transparency::TRANSPARENT());

        self::assertEventRendersCorrect($event, [
            'TRANSP:TRANSPARENT',
        ]);
    }

    public function testOpaqueEvent(): void
    {
        $event = (new Event())
            ->setTransparency(Transparency::TRANSPARENT())
            ->setTransparency(Transparency::OPAQUE());

        self::assertEventRendersCorrect($event, [
            'TRANSP:OPAQUE',
        ]);
    }

    public function testUnsetTransparencyOmitsTransp(): void
    {
        $event = (new Event())
            ->setTransparency(Transparency::TRANSPARENT())
            ->unsetTransparency();

        self::assertFalse($event->hasTransparency());
        self::assertStringNotContainsString('TRANSP:', (string) (new EventFactory())->createComponent($event));
    }

    public function testReplacingAndUnsettingTheRule(): void
    {
        $event = new Event();
        $factory = new EventFactory();
        $original = (string) $factory->createComponent($event);
        self::assertFalse($event->hasRecurrenceRule());

        $rule = new RecurrenceRule(RecurrenceFrequency::MONTHLY());
        $event->setRecurrenceRule(new RecurrenceRule(RecurrenceFrequency::DAILY()))->setRecurrenceRule($rule);

        self::assertSame($rule, $event->getRecurrenceRule());
        self::assertEventRendersCorrect($event, ['RRULE:FREQ=MONTHLY']);
        self::assertSame($event, $event->unsetRecurrenceRule());
        self::assertFalse($event->hasRecurrenceRule());
        self::assertSame($original, (string) $factory->createComponent($event));
    }

    public function testEventWithYearlyRecurrenceRule(): void
    {
        $recurrenceRule = new RecurrenceRule(RecurrenceFrequency::YEARLY());

        $event = (new Event())
            ->setOccurrence(new SingleDay(new Date(DateTimeImmutable::createFromFormat('Y-m-d', '2030-01-01'))))
            ->setRecurrenceRule($recurrenceRule);

        self::assertEventRendersCorrect($event, [
            'DTSTART;VALUE=DATE:20300101',
            'X-MICROSOFT-CDO-ALLDAYEVENT:TRUE',
            'RRULE:FREQ=YEARLY',
        ]);
    }

    public function testEventWithMonthlyRecurrenceRuleAndInterval(): void
    {
        $recurrenceRule = (new RecurrenceRule(RecurrenceFrequency::MONTHLY()))
            ->setInterval(2)
            ->setCount(6);

        $event = (new Event())
            ->setOccurrence(new SingleDay(new Date(DateTimeImmutable::createFromFormat('Y-m-d', '2030-01-01'))))
            ->setRecurrenceRule($recurrenceRule);

        self::assertEventRendersCorrect($event, [
            'DTSTART;VALUE=DATE:20300101',
            'X-MICROSOFT-CDO-ALLDAYEVENT:TRUE',
            'RRULE:FREQ=MONTHLY;INTERVAL=2;COUNT=6',
        ]);
    }

    public function testEventWithSingleDayOccurrenceRendersUntilAsDate(): void
    {
        $recurrenceRule = (new RecurrenceRule(RecurrenceFrequency::DAILY()))
            ->setUntil(new Date(new DateTimeImmutable('2030-12-31 UTC')));

        $event = (new Event())
            ->setOccurrence(new SingleDay(new Date(DateTimeImmutable::createFromFormat('Y-m-d', '2030-01-01'))))
            ->setRecurrenceRule($recurrenceRule);

        self::assertEventRendersCorrect($event, [
            'DTSTART;VALUE=DATE:20300101',
            'X-MICROSOFT-CDO-ALLDAYEVENT:TRUE',
            'RRULE:FREQ=DAILY;UNTIL=20301231',
        ]);
    }

    public function testEventWithMultiDayOccurrenceRendersUntilAsDate(): void
    {
        $recurrenceRule = (new RecurrenceRule(RecurrenceFrequency::WEEKLY()))
            ->setUntil(new Date(new DateTimeImmutable('2030-12-31 UTC')));

        $event = (new Event())
            ->setOccurrence(new MultiDay(
                new Date(DateTimeImmutable::createFromFormat('Y-m-d', '2030-01-01')),
                new Date(DateTimeImmutable::createFromFormat('Y-m-d', '2030-01-02')),
            ))
            ->setRecurrenceRule($recurrenceRule);

        self::assertEventRendersCorrect($event, [
            'DTSTART;VALUE=DATE:20300101',
            'DTEND;VALUE=DATE:20300103',
            'X-MICROSOFT-CDO-ALLDAYEVENT:TRUE',
            'RRULE:FREQ=WEEKLY;UNTIL=20301231',
        ]);
    }

    public function testEventWithTimeSpanOccurrenceRendersUntilAsDateTime(): void
    {
        $recurrenceRule = (new RecurrenceRule(RecurrenceFrequency::DAILY()))
            ->setUntil(new Timestamp(new DateTimeImmutable('2030-12-31 23:59:59 UTC')));

        $event = (new Event())
            ->setOccurrence(new TimeSpan(
                new DateTime(new DateTimeImmutable('2030-01-01 10:00:00', new DateTimeZone('UTC')), true),
                new DateTime(new DateTimeImmutable('2030-01-01 11:00:00', new DateTimeZone('UTC')), true),
            ))
            ->setRecurrenceRule($recurrenceRule);

        self::assertEventRendersCorrect($event, [
            'DTSTART:20300101T100000Z',
            'DTEND:20300101T110000Z',
            'RRULE:FREQ=DAILY;UNTIL=20301231T235959Z',
        ]);
    }

    /**
     * @dataProvider provideCutoffs
     */
    public function testCutoffMatchesStart(Occurrence $occurrence, PointInTime $until, string $expected): void
    {
        $event = (new Event())
            ->setRecurrenceRule((new RecurrenceRule(RecurrenceFrequency::DAILY()))->setUntil($until))
            ->setOccurrence($occurrence);

        $result = (string) (new EventFactory())->createComponent($event);
        self::assertStringContainsString('RRULE:FREQ=DAILY;UNTIL=' . $expected . ContentLine::LINE_SEPARATOR, $result);
    }

    public static function provideCutoffs(): iterable
    {
        $start = new DateTimeImmutable('2030-01-01 09:00 Europe/Berlin');
        $until = $start->modify('+2 days');
        yield 'single day' => [new SingleDay(new Date($start)), new Date($until), '20300103'];
        yield 'multiple days' => [new MultiDay(new Date($start), new Date($start->modify('+1 day'))), new Date($until), '20300103'];

        foreach ([false, true] as $zoned) {
            $begin = new DateTime($start, $zoned);
            $cutoff = new DateTime($until, $zoned);
            $expected = $zoned ? '20300103T080000Z' : '20300103T090000';
            yield [new StartOnly($begin), $cutoff, $expected];
            yield [new TimeSpan($begin, new DateTime($start->modify('+1 hour'), $zoned)), $cutoff, $expected];
        }

        yield 'explicit UTC' => [new StartOnly(new DateTime($start->setTimezone(new DateTimeZone('UTC')), true)), new Timestamp($until), '20300103T080000Z'];
        yield 'summer time' => [new StartOnly(new DateTime($start, true)), new DateTime($until->modify('+6 months'), true), '20300703T070000Z'];
    }

    /**
     * @dataProvider provideTimeParts
     */
    public function testDateStartRejectsTimeParts(string $setter): void
    {
        $rule = new RecurrenceRule(RecurrenceFrequency::DAILY());
        $event = (new Event())->setRecurrenceRule($rule)->setOccurrence(new SingleDay(new Date()));
        $rule->{$setter}([0]);

        $this->expectException(InvalidArgumentException::class);
        (new EventFactory())->createComponent($event);
    }

    public static function provideTimeParts(): iterable
    {
        yield ['setByHour'];
        yield ['setByMinute'];
        yield ['setBySecond'];
    }

    public function testEventWithoutOccurrenceRendersUntilAsDateTime(): void
    {
        $recurrenceRule = (new RecurrenceRule(RecurrenceFrequency::DAILY()))
            ->setUntil(new Timestamp(new DateTimeImmutable('2030-12-31 23:59:59 UTC')));

        $event = (new Event())->setRecurrenceRule($recurrenceRule);

        self::assertEventRendersCorrect($event, [
            'RRULE:FREQ=DAILY;UNTIL=20301231T235959Z',
        ]);
    }

    private static function assertEventRendersCorrect(Event $event, array $expected)
    {
        $resultAsString = (string) (new EventFactory())->createComponent($event);

        $resultAsArray = explode(ContentLine::LINE_SEPARATOR, $resultAsString);

        self::assertGreaterThan(5, count($resultAsArray), 'No additional content lines were produced.');

        $resultAsArray = array_slice($resultAsArray, 3, -2);
        self::assertSame(
            implode(PHP_EOL, $expected),
            implode(PHP_EOL, $resultAsArray)
        );
    }

    public static function msBusyStatusProvider(): array
    {
        return [
            [MsBusyStatus::FREE(), ['X-MICROSOFT-CDO-BUSYSTATUS:FREE', 'X-MICROSOFT-CDO-INTENDEDSTATUS:FREE']],
            [MsBusyStatus::BUSY(), ['X-MICROSOFT-CDO-BUSYSTATUS:BUSY', 'X-MICROSOFT-CDO-INTENDEDSTATUS:BUSY']],
            [MsBusyStatus::TENTATIVE(), ['X-MICROSOFT-CDO-BUSYSTATUS:TENTATIVE', 'X-MICROSOFT-CDO-INTENDEDSTATUS:TENTATIVE']],
            [MsBusyStatus::OOF(), ['X-MICROSOFT-CDO-BUSYSTATUS:OOF', 'X-MICROSOFT-CDO-INTENDEDSTATUS:OOF']],
        ];
    }

    /**
     * @dataProvider msBusyStatusProvider
     */
    public function testMsBusyStatus(MsBusyStatus $msBusyStatus, array $properties): void
    {
        $event = (new Event())->setMsBusyStatus($msBusyStatus);

        self::assertEventRendersCorrect($event, $properties);
    }
}
