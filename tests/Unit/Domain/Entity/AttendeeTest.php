<?php

/*
 * This file is part of the eluceo/iCal package.
 *
 * (c) 2027 Markus Poerschke <markus@poerschke.nrw>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Eluceo\iCal\Unit\Domain\Entity;

use Eluceo\iCal\Domain\Entity\Attendee;
use Eluceo\iCal\Domain\ValueObject\EmailAddress;
use Eluceo\iCal\RecordsDeprecations;
use PHPUnit\Framework\TestCase;

class AttendeeTest extends TestCase
{
    use RecordsDeprecations;

    private const MULTIPLE_SENT_BY_DEPRECATION = 'Since eluceo/ical 2.19.0: Specifying multiple SENT-BY addresses is deprecated because RFC 5545 section 3.2.18 allows only one address. Adding multiple SENT-BY addresses will no longer be supported in 3.0.';

    public function testNewAttendeeHasNoSentByAddress(): void
    {
        $attendee = new Attendee(new EmailAddress('attendee@example.com'));

        self::assertFalse($attendee->hasSentBy());
        self::assertSame([], $attendee->getSentBy());
    }

    public function testOnlyAdditionalSentByAddressesTriggerDeprecations(): void
    {
        $attendee = new Attendee(new EmailAddress('attendee@example.com'));
        $first = new EmailAddress('first@example.com');
        $second = new EmailAddress('second@example.com');
        $third = new EmailAddress('third@example.com');

        $attendee->addSentBy($first);
        self::assertSame([], $this->deprecations);
        self::assertTrue($attendee->hasSentBy());
        self::assertSame([$first], $attendee->getSentBy());

        $attendee->addSentBy($second);
        self::assertSame([self::MULTIPLE_SENT_BY_DEPRECATION], $this->deprecations);

        $attendee->addSentBy($third);
        self::assertSame([self::MULTIPLE_SENT_BY_DEPRECATION, self::MULTIPLE_SENT_BY_DEPRECATION], $this->deprecations);
        self::assertSame([$first, $second, $third], $attendee->getSentBy());
    }

    public function testChainingDuplicateSentByAddressesTriggersDeprecationAndKeepsBoth(): void
    {
        $attendee = new Attendee(new EmailAddress('attendee@example.com'));
        $address = new EmailAddress('sender@example.com');

        $result = $attendee->addSentBy($address)->addSentBy($address);

        self::assertSame($attendee, $result);
        self::assertSame([self::MULTIPLE_SENT_BY_DEPRECATION], $this->deprecations);
        self::assertSame([$address, $address], $attendee->getSentBy());
    }
}
