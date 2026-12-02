<?php

namespace Playerarm123\SlipReader\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use Playerarm123\SlipReader\SlipReaderServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app)
    {
        return [SlipReaderServiceProvider::class];
    }
}
