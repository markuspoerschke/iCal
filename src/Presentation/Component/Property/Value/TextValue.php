<?php

/*
 * This file is part of the eluceo/iCal package.
 *
 * (c) 2026 Markus Poerschke <markus@poerschke.nrw>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Eluceo\iCal\Presentation\Component\Property\Value;

use Eluceo\iCal\Presentation\Component\Property\Value;
use Override;

/**
 * @see https://tools.ietf.org/html/rfc5545#section-3.3.11
 */
class TextValue extends Value
{
    /**
     * ESCAPED-CHAR as defined in section 3.3.11.
     */
    private const array ESCAPED_CHARACTERS = [
        '\\' => '\\\\',
        ';' => '\\;',
        ',' => '\\,',
        "\n" => '\\n',
        '\\\\n' => '\\n',
    ];

    private const array FORBIDDEN_CONTROL_CHARACTERS = [
        "\x00",
        "\x01",
        "\x02",
        "\x03",
        "\x04",
        "\x05",
        "\x06",
        "\x07",
        "\x08",
        "\x0b",
        "\x0c",
        "\x0d",
        "\x0e",
        "\x0f",
        "\x10",
        "\x11",
        "\x12",
        "\x13",
        "\x14",
        "\x15",
        "\x16",
        "\x17",
        "\x18",
        "\x19",
        "\x1a",
        "\x1b",
        "\x1c",
        "\x1d",
        "\x1e",
        "\x1f",
        "\x7f",
    ];

    // Keep the existing TEXT filtering while allowing tabs in parameters.
    private const array FORBIDDEN_TEXT_CHARACTERS = [...self::FORBIDDEN_CONTROL_CHARACTERS, "\t"];

    private string $value;

    public function __construct(string $value)
    {
        $this->value = $value;
    }

    public function __toString(): string
    {
        $value = $this->value;

        $value = str_replace(array_keys(self::ESCAPED_CHARACTERS), array_values(self::ESCAPED_CHARACTERS), $value);
        $value = str_replace(self::FORBIDDEN_TEXT_CHARACTERS, '', $value);

        return $value;
    }

    #[Override]
    public function toEscapedParameterValue(): string
    {
        // Custom 2.x values may already escape parameters in __toString().
        if ($this->isCustomValue()) {
            return $this->__toString();
        }

        return $this->escapeParameterValue();
    }

    /**
     * Subclasses can pass raw text or use the original constructor value.
     */
    protected function escapeParameterValue(?string $value = null): string
    {
        // RFC 6868 section 3 encodes parameter text in a single pass.
        $value = strtr($value ?? $this->value, [
            '^' => '^^',
            '"' => "^'",
            "\r\n" => '^n',
            "\r" => '^n',
            "\n" => '^n',
        ]);

        $value = str_replace(self::FORBIDDEN_CONTROL_CHARACTERS, '', $value);

        // RFC 5545 section 3.2 requires quoting values containing separators.
        return strpbrk($value, ':;,') !== false ? '"' . $value . '"' : $value;
    }
}
