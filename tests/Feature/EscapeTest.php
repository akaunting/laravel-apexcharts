<?php

namespace Akaunting\Apexcharts\Tests\Feature;

use Akaunting\Apexcharts\Chart;
use Akaunting\Apexcharts\Tests\TestCase;

class EscapeTest extends TestCase
{
    protected string $label = '<img src=x onerror=alert(1)> & Co';

    protected string $escaped = "<\u{200B}img src=x onerror=alert(1)> & Co";

    public function testLabelsCategoriesAndSeriesNamesAreEscaped()
    {
        $chart = (new Chart)->setType('bar')
            ->setLabels([$this->label])
            ->setXaxisCategories([$this->label, ['Multi', $this->label]])
            ->setDataset($this->label, 'bar', [1, 2]);

        $options = json_decode($chart->getOptions(), true);

        $this->assertSame([$this->escaped], $options['labels']);
        $this->assertSame([$this->escaped, ['Multi', $this->escaped]], $options['xaxis']['categories']);
        $this->assertSame($this->escaped, $options['series'][0]['name']);
    }

    public function testAllowedTagsAreKeptWithoutAttributes()
    {
        $chart = (new Chart)->setLabels([
            '<b>Food</b> & <STRONG>Drinks</STRONG><br/>',
            '<b onmouseover="alert(1)">Rent</b>',
            '<b title=">" onmouseover=alert(1)>Tax</b>',
            '<script>alert(1)</script> <!-- x --> 1 < 2',
        ]);

        $options = json_decode($chart->getOptions(), true);

        $this->assertSame([
            '<b>Food</b> & <strong>Drinks</strong><br>',
            '<b>Rent</b>',
            '<b>" onmouseover=alert(1)>Tax</b>',
            "<\u{200B}script>alert(1)<\u{200B}/script> <\u{200B}!-- x --> 1 <\u{200B} 2",
        ], $options['labels']);
    }

    public function testAllowedTagsCanBeChanged()
    {
        config(['apexcharts.allowed_tags' => []]);

        $chart = (new Chart)->setLabels(['<b>Food</b>']);

        $options = json_decode($chart->getOptions(), true);

        $this->assertSame(["<\u{200B}b>Food<\u{200B}/b>"], $options['labels']);
    }

    public function testChartDataIsNotChanged()
    {
        $chart = (new Chart)->setLabels([$this->label])->setDataset($this->label, 'bar', [1]);

        $chart->getOptions();

        $this->assertSame([$this->label], $chart->getLabels());
        $this->assertSame($this->label, $chart->getSeries()[0]->name);
    }

    public function testVueOutputIsEscaped()
    {
        $chart = (new Chart)->setLabels([$this->label])->setDataset($this->label, 'bar', [1]);

        $vue = json_decode(json_encode($chart->toVue()), true);

        $this->assertSame([$this->escaped], $vue['options']['labels']);
        $this->assertSame($this->escaped, $vue['series'][0]['name']);
    }

    public function testEscapingCanBeDisabled()
    {
        config(['apexcharts.escape' => false]);

        $chart = (new Chart)->setLabels([$this->label])->setDataset($this->label, 'bar', [1]);

        $options = json_decode($chart->getOptions(), true);
        $vue = json_decode(json_encode($chart->toVue()), true);

        $this->assertSame([$this->label], $options['labels']);
        $this->assertSame($this->label, $options['series'][0]['name']);
        $this->assertSame($this->label, $vue['series'][0]['name']);
    }

    public function testDonutSeriesAndOtherOptionsAreLeftAsTheyAre()
    {
        $chart = (new Chart)->setType('donut')
            ->setDataset('Expenses', 'donut', [60, 40])
            ->setTitle('<b>Title</b>');

        $options = json_decode($chart->getOptions(), true);

        $this->assertSame([60, 40], $options['series']);
        $this->assertSame('<b>Title</b>', $options['title']['text']);
    }
}
