<?php

namespace Akaunting\Apexcharts\Tests\Feature;

use Akaunting\Apexcharts\Chart;
use Akaunting\Apexcharts\Facade as Apexcharts;
use Akaunting\Apexcharts\Tests\TestCase;

class FacadeTest extends TestCase
{
    public function testEachFacadeCallStartsANewChart()
    {
        $sales = Apexcharts::setTitle('Sales')->setColors(['#ff0000']);
        $users = Apexcharts::setType('bar');

        $this->assertInstanceOf(Chart::class, $users);
        $this->assertNotSame($sales, $users);
        $this->assertSame('', $users->getTitle());
        $this->assertArrayNotHasKey('title', $users->options);
        $this->assertNotSame(['#ff0000'], $users->options['colors']);
        $this->assertSame('line', $sales->getType());
    }
}
