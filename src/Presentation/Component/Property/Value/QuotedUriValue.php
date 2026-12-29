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

use Override;

/**
 * @deprecated use UriValue instead
 */
class QuotedUriValue extends UriValue
{
    #[Override]
    public function __toString(): string
    {
        return parent::toEscapedParameterValue();
    }
}
