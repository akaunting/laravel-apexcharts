<?php

namespace Akaunting\Apexcharts\Tests\Feature;

use Akaunting\Apexcharts\Support\DatasetClass;
use Akaunting\Apexcharts\Tests\TestCase;

class DatasetTest extends TestCase
{
    public function testOptionsAcceptCollections()
    {
        $dataset = (new DatasetClass('Sales', 'bar', [1, 2]))
            ->options(collect(['color' => '#ff0000']))
            ->options(collect(['group' => 'a']), true);

        $this->assertSame(['group' => 'a'], $dataset->options);
    }

    public function testOptionsAreSentToApexchartsWithTheSeries()
    {
        $dataset = (new DatasetClass('Sales', 'bar', [1, 2]))->options(['color' => '#ff0000', 'group' => 'a']);

        $this->assertSame(
            ['name' => 'Sales', 'type' => 'bar', 'data' => [1, 2], 'color' => '#ff0000', 'group' => 'a'],
            json_decode(json_encode($dataset), true)
        );
    }
}
