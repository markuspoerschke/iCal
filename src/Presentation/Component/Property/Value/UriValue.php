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

use Eluceo\iCal\Domain\ValueObject\Uri;
use Eluceo\iCal\Presentation\Component\Property\Value;
use Override;

class UriValue extends Value
{
    private string $uri;

    public function __construct(Uri $url)
    {
        $this->uri = $url->getUri();
    }

    public function __toString(): string
    {
        return $this->uri;
    }

    #[Override]
    public function toEscapedParameterValue(): string
    {
        // Custom 2.x values may already quote URIs in __toString().
        if ($this->isCustomValue()) {
            return $this->__toString();
        }

        return $this->escapeParameterValue();
    }

    /**
     * Subclasses can pass an unquoted URI or use the original constructor value.
     */
    protected function escapeParameterValue(?string $value = null): string
    {
        return '"' . ($value ?? $this->uri) . '"';
    }
}
