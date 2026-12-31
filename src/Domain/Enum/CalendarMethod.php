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
 * @see https://www.ietf.org/rfc/rfc5546.html#section-1.4
 */
final class CalendarMethod
{
    private static ?self $publish = null;
    private static ?self $request = null;
    private static ?self $reply = null;
    private static ?self $add = null;
    private static ?self $cancel = null;
    private static ?self $refresh = null;
    private static ?self $counter = null;
    private static ?self $declineCounter = null;

    public static function PUBLISH(): self
    {
        return self::$publish ??= new self();
    }

    public static function REQUEST(): self
    {
        return self::$request ??= new self();
    }

    public static function REPLY(): self
    {
        return self::$reply ??= new self();
    }

    public static function ADD(): self
    {
        return self::$add ??= new self();
    }

    public static function CANCEL(): self
    {
        return self::$cancel ??= new self();
    }

    public static function REFRESH(): self
    {
        return self::$refresh ??= new self();
    }

    public static function COUNTER(): self
    {
        return self::$counter ??= new self();
    }

    public static function DECLINECOUNTER(): self
    {
        return self::$declineCounter ??= new self();
    }
}
