<?php

namespace Akaunting\Apexcharts\Tests\Feature;

use Akaunting\Apexcharts\Provider;
use Akaunting\Apexcharts\Tests\TestCase;
use Illuminate\Support\ServiceProvider;

class PublishTest extends TestCase
{
    protected function targets(string $tag): array
    {
        return array_values(ServiceProvider::pathsToPublish(Provider::class, $tag));
    }

    public function testEachPartHasItsOwnTag()
    {
        $this->assertSame([config_path('apexcharts.php')], $this->targets('apexcharts-config'));
        $this->assertSame([public_path('vendor/apexcharts')], $this->targets('apexcharts-assets'));
        $this->assertSame([resource_path('views/vendor/apexcharts')], $this->targets('apexcharts-views'));
    }

    public function testDefaultTagPublishesConfigAndAssetsOnly()
    {
        $this->assertSame(
            [config_path('apexcharts.php'), public_path('vendor/apexcharts')],
            $this->targets('apexcharts')
        );
    }
}
