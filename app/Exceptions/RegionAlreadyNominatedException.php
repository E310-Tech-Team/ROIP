<?php

namespace App\Exceptions;

use RuntimeException;

class RegionAlreadyNominatedException extends RuntimeException
{
    public const MESSAGE = 'Your region has already submitted. Contact the R4C admin to make changes.';

    public function __construct()
    {
        parent::__construct(self::MESSAGE);
    }
}
