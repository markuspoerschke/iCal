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
use Eluceo\iCal\Presentation\Component\Property\Value\ListValue;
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
     * RFC 5545 section 3.1 requires a quoted string for parameter values that
     * contain a COLON, SEMICOLON or COMMA character.
     */
    public function testParameterValueWithSpecialCharactersIsQuoted()
    {
        $parameter = new Parameter('X-EXAMPLE', new TextValue('+05:30'));

        self::assertSame('X-EXAMPLE="+05:30"', (string) $parameter);
    }

    public function testParameterValueWithSemicolonIsQuoted()
    {
        $parameter = new Parameter('CN', new TextValue('a;b'));

        self::assertSame('CN="a;b"', (string) $parameter);
    }

    /**
     * RFC 6868 section 3 requires the double quote character to be encoded as
     * "^'" instead of the backslash escaping used for property values. As no
     * special character remains after encoding, the value stays unquoted.
     */
    public function testParameterValueWithQuotesIsEncodedWithCaretNotation()
    {
        $parameter = new Parameter('CN', new TextValue('John "Johnny" Doe'));

        self::assertSame('CN=John ^\'Johnny^\' Doe', (string) $parameter);
    }

    /**
     * RFC 5545 section 3.1 requires a quoted string for parameter values with
     * a COMMA character. RFC 6868 appendix A forbids backslash escaping within
     * parameter values, so the comma is not escaped with a backslash.
     */
    public function testParameterValueWithCommaIsQuotedWithoutBackslashEscaping()
    {
        $parameter = new Parameter('CN', new TextValue('Smith, John'));

        self::assertSame('CN="Smith, John"', (string) $parameter);
    }

    /**
     * RFC 6868 section 3 requires the circumflex accent itself to be encoded
     * as "^^", so that it survives the round trip through parsers.
     */
    public function testParameterValueWithCircumflexAccentIsEncoded()
    {
        $parameter = new Parameter('X-EXAMPLE', new TextValue('a^b^n'));

        self::assertSame('X-EXAMPLE=a^^b^^n', (string) $parameter);
    }

    /**
     * RFC 6868 section 3 requires line breaks to be encoded as "^n".
     */
    public function testParameterValueWithLineBreakIsEncoded()
    {
        $parameter = new Parameter('X-EXAMPLE', new TextValue("Line1\nLine2"));

        self::assertSame('X-EXAMPLE=Line1^nLine2', (string) $parameter);
    }

    /**
     * RFC 5545 section 3.1 defines a parameter as
     * "param = param-name "=" param-value *("," param-value)", so every value
     * of a list is quoted on its own instead of quoting the joined list.
     */
    public function testListParameterValueIsEncodedItemWise()
    {
        $parameter = new Parameter('MEMBER', new ListValue([
            new UriValue(new Uri('mailto:alice@example.com')),
            new UriValue(new Uri('mailto:bob@example.com')),
        ]));

        self::assertSame('MEMBER="mailto:alice@example.com","mailto:bob@example.com"', (string) $parameter);
    }

    public function testListOfAlreadyQuotedValuesIsPassedThrough()
    {
        $parameter = new Parameter('MEMBER', new ListValue([
            new QuotedUriValue(new Uri('mailto:alice@example.com')),
        ]));

        self::assertSame('MEMBER="mailto:alice@example.com"', (string) $parameter);
    }

    /**
     * Values that are already wrapped in quotes keep their quoting: it is
     * owned by the caller, and quoting them again would change the value on
     * the wire.
     */
    public function testPreQuotedValueIsPassedThrough()
    {
        $parameter = new Parameter('DIR', new TextValue('"example://dir"'));

        self::assertSame('DIR="example://dir"', (string) $parameter);
    }

    /**
     * RFC 6868 section 3 applies to quoted parameter values as well: the
     * interior of a value that is already wrapped in quotes is encoded with
     * the caret notation, while the quoting itself stays owned by the caller.
     */
    public function testPreQuotedValueInteriorIsEncodedWithCaretNotation()
    {
        $parameter = new Parameter('CN', new TextValue('"John "Jay" Doe"'));

        self::assertSame('CN="John ^\'Jay^\' Doe"', (string) $parameter);
    }

    public function testPreQuotedValueWithCircumflexAccentIsEncoded()
    {
        $parameter = new Parameter('X-EXAMPLE', new TextValue('"a^b"'));

        self::assertSame('X-EXAMPLE="a^^b"', (string) $parameter);
    }

    /**
     * A value consisting of two double quotes only is treated as an empty
     * quoted string owned by the caller.
     */
    public function testEmptyQuotedValueIsPassedThrough()
    {
        $parameter = new Parameter('CN', new TextValue('""'));

        self::assertSame('CN=""', (string) $parameter);
    }
}
