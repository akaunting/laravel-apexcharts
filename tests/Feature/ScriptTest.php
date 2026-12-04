<?php

namespace Akaunting\Apexcharts\Tests\Feature;

use Akaunting\Apexcharts\Chart;
use Akaunting\Apexcharts\Tests\TestCase;
use Illuminate\Support\Facades\File;

class ScriptTest extends TestCase
{
    protected function tearDown(): void
    {
        File::deleteDirectory(public_path('vendor/apexcharts'));

        parent::tearDown();
    }

    protected function publishScript(): void
    {
        File::ensureDirectoryExists(public_path('vendor/apexcharts'));
        File::put(public_path('vendor/apexcharts/apexcharts.js'), '');
    }

    public function testCdnIsUsedWhenScriptIsNotPublished()
    {
        $this->assertSame(
            '<script src="https://cdn.jsdelivr.net/npm/apexcharts@4.7.0/dist/apexcharts.min.js"></script>',
            $this->scriptTag()
        );
    }

    public function testPublishedScriptIsUsedFromPublicPath()
    {
        $this->publishScript();

        $this->assertSame(
            '<script src="' . asset('vendor/apexcharts/apexcharts.js') . '?v=' . $this->version() . '"></script>',
            $this->scriptTag()
        );
    }

    public function testScriptUrlCanBeChanged()
    {
        $this->publishScript();

        config(['apexcharts.script.url' => 'public/vendor/apexcharts/apexcharts.js']);

        $this->assertSame(
            '<script src="' . asset('public/vendor/apexcharts/apexcharts.js') . '?v=' . $this->version() . '"></script>',
            $this->scriptTag()
        );
    }

    public function testScriptUrlChangesWhenTheFileIsPublishedAgain()
    {
        $this->publishScript();

        $before = Chart::loadScript();

        touch(public_path('vendor/apexcharts/apexcharts.js'), time() + 60);
        clearstatcache();

        $this->assertNotSame($before, Chart::loadScript());
    }

    public function testVersionIsAppendedToUrlsWithAQueryString()
    {
        $this->publishScript();

        config(['apexcharts.script.url' => 'vendor/apexcharts/apexcharts.js?build=1']);

        $this->assertStringContainsString('apexcharts.js?build=1&v=' . $this->version() . '"', Chart::loadScript());
    }

    protected function scriptTag(): string
    {
        return strtok(Chart::loadScript(), "
");
    }

    protected function version(): int
    {
        return filemtime(public_path('vendor/apexcharts/apexcharts.js'));
    }

    public function testCdnCanBeChanged()
    {
        config(['apexcharts.script.cdn' => 'https://example.com/apexcharts.js']);

        $this->assertSame('<script src="https://example.com/apexcharts.js"></script>', $this->scriptTag());
    }

    public function testLocalScriptCanBeDisabled()
    {
        $this->publishScript();

        config(['apexcharts.script.file' => null]);

        $this->assertStringContainsString('cdn.jsdelivr.net', Chart::loadScript());
    }

    public function testChartScriptWaitsForThePageAndKeepsGlobalsClean()
    {
        $chart = (new Chart)->setType('bar');

        $script = $chart->script()->render();

        $this->assertStringContainsString("document.addEventListener('DOMContentLoaded', apexChartRender)", $script);
        $this->assertStringContainsString('window.chart_' . $chart->getId() . '.render();', $script);
        $this->assertStringContainsString('window.chart_' . $chart->getId() . ' = new ApexCharts', $script);
        $this->assertStringContainsString('(function () {', $script);
        $this->assertStringNotContainsString("\n    var options", $script);
    }

    public function testSvgTagsScriptIsAddedOnce()
    {
        $html = Chart::loadScript();

        $this->assertSame(1, substr_count($html, 'window.apexChartsSvgTags = window.apexChartsSvgTags ||'));
        $this->assertStringContainsString('["b","strong","i","em","u","br","small","sub","sup"]', $html);
    }

    public function testSvgTagsScriptOnlyHasValidTags()
    {
        config(['apexcharts.allowed_tags' => ['B', 'x|y', '<i>', 'sup']]);

        $this->assertStringContainsString('var tags = ["b","sup"];', Chart::loadScript());
    }

    public function testSvgTagsScriptIsLeftOutWithoutAllowedTags()
    {
        config(['apexcharts.allowed_tags' => []]);

        $this->assertStringNotContainsString('apexChartsSvgTags', Chart::loadScript());

        config(['apexcharts.allowed_tags' => ['b'], 'apexcharts.escape' => false]);

        $this->assertStringNotContainsString('apexChartsSvgTags', Chart::loadScript());
    }

    public function testChartScriptConvertsSvgTags()
    {
        $chart = (new Chart)->setType('bar');

        $this->assertStringContainsString(
            'window.apexChartsSvgTags(document.querySelector("#' . $chart->getId() . '"));',
            $chart->script()->render()
        );

        // Blade directives in the view would print the whole script into it
        $this->assertSame(0, substr_count($chart->script()->render(), '<script src='));
    }

    public function testBladeDirectiveLoadsScript()
    {
        $html = $this->app['blade.compiler']->compileString('@apexchartsScripts');

        $this->assertStringContainsString('Chart::loadScript()', $html);
    }
}
