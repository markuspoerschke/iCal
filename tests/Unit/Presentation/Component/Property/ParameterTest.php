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

use Eluceo\iCal\Domain\ValueObject\Uri;
use Eluceo\iCal\Presentation\Component\Property\Parameter;
use Eluceo\iCal\Presentation\Component\Property\Value;
use Eluceo\iCal\Presentation\Component\Property\Value\QuotedUriValue;
use Eluceo\iCal\Presentation\Component\Property\Value\TextValue;
use Eluceo\iCal\Presentation\Component\Property\Value\UriValue;
use PHPUnit\Framework\TestCase;

class ParameterTest extends TestCase
{
    public function testParameterToString()
    {
        $parameter = new Parameter('TEST', new TextValue('lorem ipsum'));
        self::assertSame('TEST=lorem ipsum', (string) $parameter);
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
        yield 'comma is quoted without backslash escaping' => ['Smith, John', 'CN="Smith, John"'];
        yield 'semicolon' => ['John;Smith', 'CN="John;Smith"'];
        yield 'colon' => ['John:Smith', 'CN="John:Smith"'];
        yield 'double quotes use caret notation' => ['John "Johnny" Doe', "CN=John ^'Johnny^' Doe"];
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

    public function testTextValueSubclassPreservesCustomStringRepresentation(): void
    {
        $value = new class('John Smith') extends TextValue {
            public function __toString(): string
            {
                return 'Anonymous';
            }
        };

        self::assertSame('CN=Anonymous', (string) new Parameter('CN', $value));
    }

    public function testTextValueSubclassWithoutParentConstructor(): void
    {
        $value = new class('Jane') extends TextValue {
            public function __construct(private string $name)
            {
            }

            public function __toString(): string
            {
                return $this->name;
            }
        };

        self::assertSame('CN=Jane', (string) new Parameter('CN', $value));
    }

    public function testUriValueSubclassPreservesCustomStringRepresentation(): void
    {
        $value = new class(new Uri('mailto:john@example.org')) extends UriValue {
            public function __toString(): string
            {
                return '"mailto:alias@example.org"';
            }
        };

        self::assertSame('SENT-BY="mailto:alias@example.org"', (string) new Parameter('SENT-BY', $value));
    }

    public function testQuotedUriValueSubclassPreservesCustomStringRepresentation(): void
    {
        $value = new class(new Uri('mailto:john@example.org')) extends QuotedUriValue {
            public function __toString(): string
            {
                return '"mailto:alias@example.org"';
            }
        };

        self::assertSame('SENT-BY="mailto:alias@example.org"', (string) new Parameter('SENT-BY', $value));
    }

    public function testExplicitParameterSerializationTakesPrecedence(): void
    {
        $value = new class('John Smith') extends TextValue {
            public function toEscapedParameterValue(): string
            {
                return '"Smith, John"';
            }
        };

        self::assertSame('John Smith', (string) $value);
        self::assertSame('CN="Smith, John"', (string) new Parameter('CN', $value));
    }

    public function testTextValueSubclassCanEncodeTheOriginalValue(): void
    {
        $value = new class('Smith, John') extends TextValue {
            public function toEscapedParameterValue(): string
            {
                return $this->escapeParameterValue();
            }
        };

        self::assertSame('Smith\\, John', (string) $value);
        self::assertSame('CN="Smith, John"', (string) new Parameter('CN', $value));
    }

    public function testTextValueSubclassCanEncodeItsOwnRawValue(): void
    {
        $value = new class('John "Jay" Doe') extends TextValue {
            public function __construct(private string $name)
            {
            }

            public function __toString(): string
            {
                return $this->name;
            }

            public function toEscapedParameterValue(): string
            {
                return $this->escapeParameterValue($this->name);
            }
        };

        self::assertSame("CN=John ^'Jay^' Doe", (string) new Parameter('CN', $value));
    }

    public function testUriValueSubclassCanQuoteTheOriginalUri(): void
    {
        $value = new class(new Uri('mailto:john@example.org')) extends UriValue {
            public function toEscapedParameterValue(): string
            {
                return $this->escapeParameterValue();
            }
        };

        self::assertSame('SENT-BY="mailto:john@example.org"', (string) new Parameter('SENT-BY', $value));
    }
}
