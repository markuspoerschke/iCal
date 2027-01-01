<?php

/*
 * This file is part of the eluceo/iCal package.
 *
 * (c) 2027 Markus Poerschke <markus@poerschke.nrw>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Eluceo\iCal;

trait RecordsDeprecations
{
    /** @var list<string> */
    private array $deprecations = [];

    protected function setUp(): void
    {
        set_error_handler(function (int $severity, string $message): void {
            $this->deprecations[] = $message;
        }, E_USER_DEPRECATED);
    }

    protected function tearDown(): void
    {
        restore_error_handler();
    }
}
