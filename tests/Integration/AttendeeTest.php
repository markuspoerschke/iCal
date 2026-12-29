<?php

/*
 * This file is part of the eluceo/iCal package.
 *
 * (c) 2026 Markus Poerschke <markus@poerschke.nrw>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Eluceo\iCal\Test\Integration;

use Eluceo\iCal\Domain\Entity\Attendee;
use Eluceo\iCal\Domain\ValueObject\EmailAddress;
use Eluceo\iCal\Domain\ValueObject\Member;
use Eluceo\iCal\Presentation\Factory\AttendeeFactory;
use Eluceo\iCal\RecordsDeprecations;
use PHPUnit\Framework\TestCase;

class AttendeeTest extends TestCase
{
    use RecordsDeprecations;

    public function testRendersSingleSentByAddressWithoutDeprecation(): void
    {
        $attendee = (new Attendee(new EmailAddress('attendee@example.com')))
            ->addSentBy(new EmailAddress('sender@example.com'));

        $property = (new AttendeeFactory())->createProperty($attendee);

        self::assertSame('ATTENDEE;SENT-BY="mailto:sender@example.com":mailto:attendee@example.com', (string) $property);
        self::assertSame([], $this->deprecations);
    }

    public function testRendersMultipleSentByAddressesWithoutAdditionalDeprecations(): void
    {
        $attendee = (new Attendee(new EmailAddress('attendee@example.com')))
            ->addSentBy(new EmailAddress('first@example.com'))
            ->addSentBy(new EmailAddress('second@example.com'));
        self::assertCount(1, $this->deprecations);

        $property = (new AttendeeFactory())->createProperty($attendee);

        self::assertSame('ATTENDEE;SENT-BY="mailto:first@example.com","mailto:second@example.com":mailto:attendee@example.com', (string) $property);
        self::assertCount(1, $this->deprecations);
    }

    public function testRendersMultipleMembersAndDelegatesWithoutDeprecations(): void
    {
        $attendee = (new Attendee(new EmailAddress('attendee@example.com')))
            ->addMember(new Member(new EmailAddress('group1@example.com')))
            ->addMember(new Member(new EmailAddress('group2@example.com')))
            ->addDelegatedTo(new EmailAddress('to1@example.com'))
            ->addDelegatedTo(new EmailAddress('to2@example.com'))
            ->addDelegatedFrom(new EmailAddress('from1@example.com'))
            ->addDelegatedFrom(new EmailAddress('from2@example.com'));

        $property = (new AttendeeFactory())->createProperty($attendee);

        self::assertSame(
            'ATTENDEE;MEMBER="mailto:group1@example.com","mailto:group2@example.com"'
            . ';DELEGATED-TO="mailto:to1@example.com","mailto:to2@example.com"'
            . ';DELEGATED-FROM="mailto:from1@example.com","mailto:from2@example.com"'
            . ':mailto:attendee@example.com',
            (string) $property
        );
        self::assertSame([], $this->deprecations);
    }
}
