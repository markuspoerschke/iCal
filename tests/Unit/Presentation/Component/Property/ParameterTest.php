<?php

/*
 * This file is part of the eluceo/iCal package.
 *
 * (c) 2026 Markus Poerschke <markus@poerschke.nrw>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Eluceo\iCal\Test\Unit\Presentation\Component\Property;

use Eluceo\iCal\Presentation\Component\Property\Parameter;
use Eluceo\iCal\Presentation\Component\Property\Value;
use Eluceo\iCal\Presentation\Component\Property\Value\TextValue;
use PHPUnit\Framework\TestCase;

class ParameterTest extends TestCase
{
    public function testParameterToString()
    {
        $parameter = new Parameter('TEST', new TextValue('lorem ipsum'));
        self::assertSame('TEST=lorem ipsum', (string) $parameter);
    }

    public function testParameterValueWithCommaIsQuotedWithoutBackslashEscaping()
    {
        $parameter = new Parameter('CN', new TextValue('Smith, John'));

        self::assertSame('CN="Smith, John"', (string) $parameter);
    }

    public function testParameterValueWithQuotesIsEncodedWithCaretNotation()
    {
        $parameter = new Parameter('CN', new TextValue('John "Johnny" Doe'));

        self::assertSame('CN=John ^\'Johnny^\' Doe', (string) $parameter);
    }

    /**
     * @dataProvider provideTextParameterValues
     */
    public function testTextParameterValue(string $input, string $expected): void
    {
        $parameter = new Parameter('CN', new TextValue($input));

        self::assertSame($expected, (string) $parameter);
    }

    public static function provideTextParameterValues(): iterable
    {
        yield 'plain name' => ['John Smith', 'CN=John Smith'];
        yield 'semicolon' => ['John;Smith', 'CN="John;Smith"'];
        yield 'colon' => ['John:Smith', 'CN="John:Smith"'];
        yield 'caret' => ['John^Doe', 'CN=John^^Doe'];
        yield 'line feed' => ["John\nDoe", 'CN=John^nDoe'];
        yield 'carriage return and line feed' => ["John\r\nDoe", 'CN=John^nDoe'];
        yield 'carriage return' => ["John\rDoe", 'CN=John^nDoe'];
        yield 'literal backslash followed by n' => ['DOMAIN\nora', 'CN=DOMAIN\nora'];
        yield 'comma and double quotes' => ['Smith, John "Jay"', "CN=\"Smith, John ^'Jay^'\""];
        yield 'control characters except tab' => ["John\x00\x08\t\x0b\x1fDoe\x7f", "CN=John\tDoe"];
    }

    public function testCustomValueDefaultsToItsStringRepresentation(): void
    {
        $value = new class extends Value {
            public function __toString(): string
            {
                return '"custom:value"';
            }
        };

        self::assertSame('X-EXAMPLE="custom:value"', (string) new Parameter('X-EXAMPLE', $value));
    }
}
