<?php

namespace Akaunting\Apexcharts;

use Illuminate\Support\Facades\Facade as BaseFacade;

class Facade extends BaseFacade
{
    /**
     * Every call starts a new chart instead of changing a shared one.
     */
    protected static $cached = false;

    /**
     * Get the registered name of the component.
     */
    public static function getFacadeAccessor(): string
    {
        return 'apexcharts';
    }
}
