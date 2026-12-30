<?php

/*
 * This file is part of the eluceo/iCal package.
 *
 * (c) 2026 Markus Poerschke <markus@poerschke.nrw>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Eluceo\iCal\Test\Unit\Presentation\Component\Property\Value;

use Eluceo\iCal\Domain\ValueObject\Uri;
use Eluceo\iCal\Presentation\Component\Property\Parameter;
use Eluceo\iCal\Presentation\Component\Property\Value\QuotedUriValue;
use Eluceo\iCal\Presentation\Component\Property\Value\UriValue;
use PHPUnit\Framework\TestCase;

class UriValueTest extends TestCase
{
    /**
     * @dataProvider provideUriValues
     */
    public function testUriAsPropertyAndParameter(UriValue $value, string $expectedPropertyValue): void
    {
        self::assertSame($expectedPropertyValue, (string) $value);
        self::assertSame('"mailto:john@example.org"', $value->toEscapedParameterValue());
        self::assertSame('SENT-BY="mailto:john@example.org"', (string) new Parameter('SENT-BY', $value));
    }

    public static function provideUriValues(): iterable
    {
        $uri = new Uri('mailto:john@example.org');

        yield 'URI' => [new UriValue($uri), 'mailto:john@example.org'];
        yield 'legacy quoted URI' => [new QuotedUriValue($uri), '"mailto:john@example.org"'];
    }
}
