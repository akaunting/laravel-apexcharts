<?php

namespace Akaunting\Apexcharts\Tests\Feature;

use Akaunting\Apexcharts\Chart;
use Akaunting\Apexcharts\Tests\TestCase;
use Balping\JsonRaw\Raw;

class OptionsTest extends TestCase
{
    public function testDataLabelsBackgroundIsSetUnderBackgroundKey()
    {
        $chart = (new Chart)->setDataLabelsBackground(['enabled' => true, 'foreColor' => '#fff']);

        $this->assertSame(['enabled' => true, 'foreColor' => '#fff'], $chart->options['dataLabels']['background']);
        $this->assertFalse($chart->options['dataLabels']['enabled']);
    }

    public function testToVueDoesNotDuplicateSeriesInsideOptions()
    {
        $vue = (new Chart)->setType('bar')
            ->setDataset('Some name', 'bar', [1])
            ->setXaxisCategories(['Some category'])
            ->toVue();

        $this->assertArrayNotHasKey('series', $vue['options']);
        $this->assertCount(1, $vue['series']);
    }

    public function testScriptStillContainsSeriesInsideOptions()
    {
        $chart = (new Chart)->setType('bar')->setDataset('Sales', 'bar', [1, 2]);

        $this->assertArrayHasKey('series', json_decode($chart->getOptions(), true));
    }

    public function testResponsiveIsAListOfBreakpoints()
    {
        $chart = (new Chart)
            ->addResponsive(480, ['legend' => ['position' => 'bottom']])
            ->addResponsive(1024, ['chart' => ['height' => 300]]);

        $this->assertSame([
            ['breakpoint' => 480, 'options' => ['legend' => ['position' => 'bottom']]],
            ['breakpoint' => 1024, 'options' => ['chart' => ['height' => 300]]],
        ], $chart->options['responsive']);
    }

    public function testResponsiveBreakpointAndOptionsSetTheFirstEntry()
    {
        $chart = (new Chart)
            ->setResponsiveBreakpoint(480)
            ->setResponsiveOptions(['legend' => ['show' => false]]);

        $this->assertSame([
            ['breakpoint' => 480, 'options' => ['legend' => ['show' => false]]],
        ], $chart->options['responsive']);

        $this->assertSame(
            '[{"breakpoint":480,"options":{"legend":{"show":false}}}]',
            json_encode(json_decode($chart->getOptions(), true)['responsive'])
        );
    }

    public function testSetResponsiveReplacesPreviousEntries()
    {
        $chart = (new Chart)
            ->addResponsive(480, ['legend' => ['show' => false]])
            ->setResponsive([['breakpoint' => 768, 'options' => ['chart' => ['height' => 200]]]]);

        $this->assertSame([['breakpoint' => 768, 'options' => ['chart' => ['height' => 200]]]], $chart->getResponsive());
    }

    public function testRawJavascriptFormatterIsRenderedUnquoted()
    {
        $chart = (new Chart)->setXaxisLabels([
            'formatter' => new Raw('function (value) { return value + "%"; }'),
        ]);

        $this->assertStringContainsString(
            '"formatter":function (value) { return value + "%"; }',
            $chart->getOptions()
        );
    }

    public function testNoTitleOrSubtitleByDefault()
    {
        $options = (new Chart)->options;

        $this->assertArrayNotHasKey('title', $options);
        $this->assertArrayNotHasKey('subtitle', $options);
    }

    public function testTitleAndSubtitleCanBeSet()
    {
        $options = (new Chart)->setTitle('Sales')->setSubtitle('2026')->options;

        $this->assertSame('Sales', $options['title']['text']);
        $this->assertSame('2026', $options['subtitle']['text']);
    }

    public function testLinesAndMarkersFollowChartColorsByDefault()
    {
        $options = (new Chart)->setColors(['#ff0000', '#00aa00'])->options;

        $this->assertSame(['#ff0000', '#00aa00'], $options['colors']);
        $this->assertArrayNotHasKey('colors', $options['stroke']);
        $this->assertArrayNotHasKey('colors', $options['markers']);
    }

    public function testNonAxisChartsUseFlatSeries()
    {
        foreach (['donut', 'pie', 'radialBar', 'polarArea'] as $type) {
            $chart = (new Chart)->setType($type)->setDataset('Products', $type, collect([60, 40]));

            $this->assertSame([60, 40], $chart->options['series'], $type);
            $this->assertSame([60, 40], $chart->getSeries(), $type);
        }
    }

    public function testAxisChartsUseNamedDatasets()
    {
        $series = (new Chart)->setType('bar')->setDataset('Sales', 'bar', [1, 2])->getSeries();

        $this->assertSame('Sales', $series[0]->name);
        $this->assertSame([1, 2], $series[0]->data);
    }

    public function testListsAreReplacedNotMerged()
    {
        $chart = (new Chart)
            ->setColors(['#111', '#222'])
            ->setXaxisCategories(['Jan', 'Feb', 'Mar'])
            ->setXaxisCategories(['Apr']);

        $this->assertSame(['#111', '#222'], $chart->options['colors']);
        $this->assertSame(['Apr'], $chart->options['xaxis']['categories']);
    }

    public function testListsCanBeMergedLikeBefore()
    {
        config(['apexcharts.replace_lists' => false]);

        $chart = (new Chart)
            ->setXaxisCategories(['Jan', 'Feb', 'Mar'])
            ->setXaxisCategories(['Apr']);

        $this->assertSame(['Apr', 'Feb', 'Mar'], $chart->options['xaxis']['categories']);
    }

    public function testNestedOptionsAreStillMerged()
    {
        $chart = (new Chart)
            ->setOptions(['chart' => ['toolbar' => ['show' => true]]])
            ->setOptions(['chart' => []]);

        $this->assertTrue($chart->options['chart']['toolbar']['show']);
        $this->assertSame('line', $chart->options['chart']['type']);
        $this->assertTrue($chart->options['chart']['zoom']['enabled']);
    }

    public function testMultipleYaxisCanReplaceSingleYaxis()
    {
        $chart = (new Chart)
            ->setYaxisMin(0)
            ->setOptions(['yaxis' => [['title' => ['text' => 'A']], ['opposite' => true]]]);

        $this->assertSame([['title' => ['text' => 'A']], ['opposite' => true]], $chart->options['yaxis']);
    }

    public function testTooltipThemeAcceptsThemeName()
    {
        $chart = (new Chart)->setTooltipTheme('dark');

        $this->assertSame('dark', $chart->getTooltipTheme());
        $this->assertSame('dark', $chart->options['tooltip']['theme']);
    }

    public function testAxisMinAndMaxAcceptFloats()
    {
        $chart = (new Chart)->setXaxisMin(0.5)->setXaxisMax(9.5)->setYaxisMin(-1.25)->setYaxisMax(99.9);

        $this->assertSame(0.5, $chart->options['xaxis']['min']);
        $this->assertSame(9.5, $chart->options['xaxis']['max']);
        $this->assertSame(-1.25, $chart->options['yaxis']['min']);
        $this->assertSame(99.9, $chart->options['yaxis']['max']);
    }

    public function testApexcharts4Options()
    {
        $chart = (new Chart)
            ->setNonce('abc')
            ->setChartId('sales')
            ->setStackOnlyBar(false)
            ->setLegendClusterGroupedSeries(false)
            ->setLegendClusterGroupedSeriesOrientation('horizontal')
            ->setLine(['isSlopeChart' => true])
            ->setStrokeFill(['type' => 'gradient'])
            ->setTooltipCssClass('my-tooltip')
            ->setTooltipHideEmptySeries(false)
            ->setXaxisOffsetX(5)
            ->setXaxisOffsetY(10)
            ->setXaxisSorted(true)
            ->setXaxisGroup(['groups' => []])
            ->setXaxisStepSize(2)
            ->setYaxisStepSize(0.5);

        $options = $chart->options;

        $this->assertSame('abc', $options['chart']['nonce']);
        $this->assertSame('sales', $options['chart']['id']);
        $this->assertFalse($options['chart']['stackOnlyBar']);
        $this->assertFalse($options['legend']['clusterGroupedSeries']);
        $this->assertSame('horizontal', $options['legend']['clusterGroupedSeriesOrientation']);
        $this->assertSame(['isSlopeChart' => true], $options['plotOptions']['line']);
        $this->assertSame(['type' => 'gradient'], $options['stroke']['fill']);
        $this->assertSame('my-tooltip', $options['tooltip']['cssClass']);
        $this->assertFalse($options['tooltip']['hideEmptySeries']);
        $this->assertSame(5, $options['xaxis']['offsetX']);
        $this->assertSame(10, $options['xaxis']['offsetY']);
        $this->assertTrue($options['xaxis']['sorted']);
        $this->assertSame(['groups' => []], $options['xaxis']['group']);
        $this->assertSame(2, $options['xaxis']['stepSize']);
        $this->assertSame(0.5, $options['yaxis']['stepSize']);
        $this->assertSame(0.5, $chart->getYaxisStepSize());
        $this->assertSame('sales', $chart->getChartId());
    }

    public function testTypeFallsBackToLineWithoutDatasets()
    {
        $chart = (new Chart)->setType(null);

        $this->assertSame('line', $chart->getType());
        $this->assertSame('line', $chart->toVue()['type']);
    }

    public function testTypeFallsBackToLineForFlatSeries()
    {
        $chart = (new Chart)->setType(null)->setDataset('Products', 'pie', [60, 40]);

        $this->assertSame('line', $chart->getType());
    }

    public function testNullTypeKeepsThePreviousType()
    {
        $chart = (new Chart)->setType('bar')->setType(null);

        $this->assertSame('bar', $chart->getType());
        $this->assertSame('bar', $chart->options['chart']['type']);
    }

    public function testNullTypeIsNotSentToApexcharts()
    {
        $chart = (new Chart)->setType(null);

        $this->assertSame('line', $chart->options['chart']['type']);
    }

    public function testTypeFallsBackToFirstDatasetWithoutDefaultType()
    {
        config(['apexcharts.options.chart.type' => null]);

        $chart = (new Chart)->setType(null)->setDataset('Sales', 'bar', [1, 2]);

        $this->assertSame('bar', $chart->getType());
    }
}
