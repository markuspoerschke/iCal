<?php

/*
 * This file is part of the eluceo/iCal package.
 *
 * (c) 2026 Markus Poerschke <markus@poerschke.nrw>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Eluceo\iCal\Domain\ValueObject;

final class StartOnly extends Occurrence
{
    private DateTime $begin;

    public function __construct(DateTime $begin)
    {
        $this->begin = $begin;
    }

    public function getBegin(): DateTime
    {
        return $this->begin;
    }
}
