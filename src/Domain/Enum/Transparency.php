<?php

/*
 * This file is part of the eluceo/iCal package.
 *
 * (c) 2026 Markus Poerschke <markus@poerschke.nrw>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Eluceo\iCal\Domain\Enum;

/**
 * @see https://www.rfc-editor.org/rfc/rfc5545.html#section-3.8.2.7
 */
final class Transparency
{
    private static ?self $opaque = null;
    private static ?self $transparent = null;

    private function __construct(private readonly string $value)
    {
    }

    public static function OPAQUE(): self
    {
        return self::$opaque ??= new self('OPAQUE');
    }

    public static function TRANSPARENT(): self
    {
        return self::$transparent ??= new self('TRANSPARENT');
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
