<?php

/*
 * This file is part of the eluceo/iCal package.
 *
 * (c) 2026 Markus Poerschke <markus@poerschke.nrw>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Eluceo\iCal\Unit\Domain\ValueObject;

use Eluceo\iCal\Domain\ValueObject\EmailAddress;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class EmailAddressTest extends TestCase
{
    /**
     * @dataProvider provideEmailAddresses
     */
    public function testToUri(string $address, string $expectedUri): void
    {
        $email = new EmailAddress($address);

        $uri = $email->toUri()->getUri();

        self::assertSame($expectedUri, $uri);
        self::assertSame($uri, $email->toUri()->getUri());
        self::assertSame($address, $email->getEmailAddress());
    }

    public static function provideEmailAddresses(): array
    {
        return [
            ['john@example.org', 'mailto:john@example.org'],
            ['john.doe@example.org', 'mailto:john.doe@example.org'],
            ['john+tag@example.org', 'mailto:john+tag@example.org'],
            ['john#dev@example.org', 'mailto:john%23dev@example.org'],
            ['john?dev@example.org', 'mailto:john%3Fdev@example.org'],
            ['john&dev@example.org', 'mailto:john%26dev@example.org'],
            ['john=dev@example.org', 'mailto:john%3Ddev@example.org'],
            ['john/dev@example.org', 'mailto:john%2Fdev@example.org'],
            ['john%dev@example.org', 'mailto:john%25dev@example.org'],
            ['john%20dev@example.org', 'mailto:john%2520dev@example.org'],
            ['john^dev@example.org', 'mailto:john%5Edev@example.org'],
            ['john#dev+tag@example.org', 'mailto:john%23dev+tag@example.org'],
            ['"john;dev"@example.org', 'mailto:%22john%3Bdev%22@example.org'],
            ['"not@me"@example.org', 'mailto:%22not%40me%22@example.org'],
            ['john@[IPv6:2001:db8::1]', 'mailto:john@%5BIPv6:2001:db8::1%5D'],
        ];
    }

    /**
     * @dataProvider provideInvalidEmailAddresses
     */
    public function testInvalidEmail(string $address): void
    {
        self::expectException(InvalidArgumentException::class);
        self::expectExceptionMessage("$address is no valid e-mail address");

        new EmailAddress($address);
    }

    public static function provideInvalidEmailAddresses(): array
    {
        return [
            ['example@example@example.com'],
            ['john dev@example.org'],
            ['mailto:john@example.org'],
        ];
    }
}
