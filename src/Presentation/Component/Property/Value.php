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

use Stringable;

abstract class Value implements Stringable
{
    public function toEscapedParameterValue(): string
    {
        return (string) $this;
    }
}
