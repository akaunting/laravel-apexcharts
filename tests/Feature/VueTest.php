<?php

namespace Akaunting\Apexcharts\Tests\Feature;

use Akaunting\Apexcharts\Chart;
use Akaunting\Apexcharts\Tests\TestCase;
use Balping\JsonRaw\Raw;

class VueTest extends TestCase
{
    public function testHeightAndWidthComeFromConfig()
    {
        config(['apexcharts.options.chart.height' => 300, 'apexcharts.options.chart.width' => '80%']);

        $vue = (new Chart)->toVue();

        $this->assertSame(300, $vue['height']);
        $this->assertSame('80%', $vue['width']);
        $this->assertSame(300, $vue['options']['chart']['height']);
    }

    public function testHeightAndWidthCanBeSet()
    {
        $vue = (new Chart)->setHeight(250)->setWidth(400)->toVue();

        $this->assertSame(250, $vue['height']);
        $this->assertSame(400, $vue['width']);
    }

    public function testWidthDefaultsToFullWidth()
    {
        config(['apexcharts.options.chart.width' => null]);

        $this->assertSame('100%', (new Chart)->toVue()['width']);
    }

    public function testRawJavascriptDoesNotDropAllOptions()
    {
        $vue = (new Chart)
            ->setTitle('Sales')
            ->setYaxisLabels(['formatter' => new Raw('function (value) { return value + "%"; }')])
            ->toVue();

        $this->assertIsArray($vue['options']);
        $this->assertSame('Sales', $vue['options']['title']['text']);
        $this->assertArrayNotHasKey('yaxis', $vue['options']);
    }

    public function testRawRemovalKeepsSiblingOptions()
    {
        $vue = (new Chart)
            ->setYaxisLabels(['show' => true, 'formatter' => new Raw('function (value) { return value; }')])
            ->toVue();

        $this->assertSame(['show' => true], $vue['options']['yaxis']['labels']);
    }

    public function testEmptyOptionsAreKept()
    {
        $vue = (new Chart)->toVue();

        $this->assertSame([], $vue['options']['xaxis']['categories']);
        $this->assertSame([], $vue['options']['labels']);
    }
}
