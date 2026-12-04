<?php

namespace Akaunting\Apexcharts\Tests\Feature;

use Akaunting\Apexcharts\Chart;
use Akaunting\Apexcharts\Tests\TestCase;
use ReflectionClass;
use ReflectionMethod;

class GettersTest extends TestCase
{
    public function testAllGettersWorkOnANewChart()
    {
        $chart = new Chart;

        $failed = [];

        foreach ((new ReflectionClass($chart))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if (! str_starts_with($method->getName(), 'get') || $method->getNumberOfRequiredParameters() > 0) {
                continue;
            }

            try {
                $method->invoke($chart);
            } catch (\Throwable $e) {
                $failed[] = $method->getName() . ': ' . $e->getMessage();
            }
        }

        $this->assertSame([], $failed);
    }
}
