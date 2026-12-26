<?php

/*
 * This file is part of the eluceo/iCal package.
 *
 * (c) 2026 Markus Poerschke <markus@poerschke.nrw>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Eluceo\iCal\Presentation\Component\Property;

use Eluceo\iCal\Presentation\Component\Property\Value\ListValue;
use Eluceo\iCal\Presentation\Component\Property\Value\TextValue;

final class Parameter
{
    private string $name;
    private Value $value;

    public function __construct(string $name, Value $value)
    {
        $this->name = strtoupper($name);
        $this->value = $value;
    }

    public function __toString(): string
    {
        // RFC 5545 section 3.1 defines a parameter as
        // "param = param-name "=" param-value *("," param-value)", so every
        // value of a list is encoded on its own and stays individually quoted.
        $values = $this->value instanceof ListValue ? $this->value->getValues() : [$this->value];

        return $this->name . '=' . implode(',', array_map(fn (Value $value): string => $this->encodeValue($value), $values));
    }

    private function encodeValue(Value $value): string
    {
        // Property values are escaped with backslashes (RFC 5545 section 3.3.11),
        // but parameter values use a different encoding. The TEXT escaping is
        // undone first, so that the authored value is available and can be
        // encoded with parameter value escaping instead.
        $paramValue = $value instanceof TextValue
            ? self::decodeEscapedText((string) $value)
            : (string) $value;

        // Values that are already wrapped in quotes keep their quoting: it is
        // owned by the caller, and quoting them again would change the value
        // on the wire. RFC 6868 section 3 applies to quoted parameter values
        // as well, so the interior is encoded with the caret notation too.
        if (strlen($paramValue) >= 2 && str_starts_with($paramValue, '"') && str_ends_with($paramValue, '"')) {
            return '"' . self::encodeWithCaretNotation(substr($paramValue, 1, -1)) . '"';
        }

        $paramValue = self::encodeWithCaretNotation($paramValue);

        // RFC 5545 section 3.1 requires a quoted string for parameter values
        // that contain a character with a special meaning in the content line
        // syntax, like the colon of a mailto address. Exception: RFC 5545
        // section 3.2.19 defines the value of the TZID parameter as paramtext,
        // which cannot be wrapped in quotes, so an identifier containing a
        // colon cannot be encoded in a strictly valid way; it is still quoted
        // here, because an unquoted colon would break the content line and
        // RFC 5545 erratum 5505 proposes allowing quoted TZID values.
        if (preg_match('/[:;,]/', $paramValue) === 1) {
            $paramValue = '"' . $paramValue . '"';
        }

        return $paramValue;
    }

    /**
     * Encodes characters that cannot appear in a parameter value with the
     * caret notation defined in RFC 6868 section 3: line breaks become "^n",
     * the circumflex accent becomes "^^", and double quotes become "^'".
     */
    private static function encodeWithCaretNotation(string $value): string
    {
        // The circumflex accent is replaced first, so that the carets
        // introduced by the escape sequences themselves are not escaped again.
        return str_replace(['^', '"', "\r\n", "\r", "\n"], ['^^', "^'", '^n', '^n', '^n'], $value);
    }

    /**
     * Inverts the TEXT escaping of property values defined in
     * RFC 5545 section 3.3.11.
     */
    private static function decodeEscapedText(string $escapedText): string
    {
        return preg_replace_callback(
            '/\\\\(.)/s',
            static fn (array $matches): string => match ($matches[1]) {
                'n', 'N' => "\n",
                default => $matches[1],
            },
            $escapedText
        );
    }
}
