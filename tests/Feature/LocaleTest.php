<?php

namespace Akaunting\Apexcharts\Tests\Feature;

use Akaunting\Apexcharts\Chart;
use Akaunting\Apexcharts\Tests\TestCase;

class LocaleTest extends TestCase
{
    protected function chartOptions(Chart $chart): array
    {
        return json_decode($chart->getOptions(), true);
    }

    public function testBundledLocaleIsAddedForTheDefaultLocale()
    {
        $options = $this->chartOptions((new Chart)->setDefaultLocale('tr'));

        $this->assertSame('tr', $options['chart']['defaultLocale']);
        $this->assertSame(['tr'], array_column($options['chart']['locales'], 'name'));
        $this->assertSame('Ocak', $options['chart']['locales'][0]['options']['months'][0]);
    }

    public function testAppLocaleFormatIsAccepted()
    {
        $options = $this->chartOptions((new Chart)->setDefaultLocale('pt_BR'));

        $this->assertSame('pt-br', $options['chart']['defaultLocale']);
        $this->assertSame(['pt-br'], array_column($options['chart']['locales'], 'name'));
    }

    public function testGivenLocalesAreKept()
    {
        $custom = ['name' => 'tr', 'options' => ['months' => ['Custom']]];

        $options = $this->chartOptions((new Chart)->setDefaultLocale('tr')->setLocales([$custom]));

        $this->assertSame([$custom], $options['chart']['locales']);
    }

    public function testBundledLocaleIsAddedNextToOtherLocales()
    {
        $other = ['name' => 'xx', 'options' => []];

        $options = $this->chartOptions((new Chart)->setLocales([$other])->setDefaultLocale('de'));

        $this->assertSame(['xx', 'de'], array_column($options['chart']['locales'], 'name'));
    }

    public function testUnknownLocaleFallsBackToEnglish()
    {
        $options = $this->chartOptions((new Chart)->setDefaultLocale('xx'));

        $this->assertArrayNotHasKey('defaultLocale', $options['chart']);
    }

    public function testLocaleCanNotPointToAnotherFile()
    {
        $options = $this->chartOptions((new Chart)->setDefaultLocale('../../../composer'));

        $this->assertArrayNotHasKey('defaultLocale', $options['chart']);
        $this->assertArrayNotHasKey('locales', $options['chart']);
    }

    public function testAppLocaleIsUsedByDefault()
    {
        app()->setLocale('de');

        $options = $this->chartOptions(new Chart);

        $this->assertSame('de', $options['chart']['defaultLocale']);
        $this->assertSame(['de'], array_column($options['chart']['locales'], 'name'));
    }

    public function testConfigLocaleIsUsedBeforeTheAppLocale()
    {
        app()->setLocale('de');

        config(['apexcharts.locale' => 'fr']);

        $this->assertSame('fr', $this->chartOptions(new Chart)['chart']['defaultLocale']);
        $this->assertSame('tr', $this->chartOptions((new Chart)->setDefaultLocale('tr'))['chart']['defaultLocale']);
    }

    public function testAppLocaleIsUsedWithGivenLocales()
    {
        app()->setLocale('tr');

        $custom = ['name' => 'tr', 'options' => ['months' => ['Custom']]];

        $options = $this->chartOptions((new Chart)->setLocales([$custom]));

        $this->assertSame('tr', $options['chart']['defaultLocale']);
        $this->assertSame([$custom], $options['chart']['locales']);
    }

    public function testEnglishAppLocaleAddsNothing()
    {
        $options = $this->chartOptions(new Chart);

        $this->assertArrayNotHasKey('defaultLocale', $options['chart']);
        $this->assertArrayNotHasKey('locales', $options['chart']);
    }

    public function testEnglishNeedsNoLocales()
    {
        $options = $this->chartOptions((new Chart)->setDefaultLocale('en'));

        $this->assertSame('en', $options['chart']['defaultLocale']);
        $this->assertArrayNotHasKey('locales', $options['chart']);
    }

    public function testVueOutputHasTheLocale()
    {
        $vue = (new Chart)->setDefaultLocale('tr')->toVue();

        $this->assertSame(['tr'], array_column($vue['options']['chart']['locales'], 'name'));
    }

    public function testChartOptionsAreNotChanged()
    {
        $chart = (new Chart)->setDefaultLocale('tr');

        $chart->getOptions();

        $this->assertArrayNotHasKey('locales', $chart->options['chart']);
    }
}
