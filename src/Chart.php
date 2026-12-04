<?php

namespace Akaunting\Apexcharts;

use Akaunting\Apexcharts\Options\Annotations;
use Akaunting\Apexcharts\Options\Chart as ChartOption;
use Akaunting\Apexcharts\Options\DataLabels;
use Akaunting\Apexcharts\Options\Fill;
use Akaunting\Apexcharts\Options\ForecastDataPoints;
use Akaunting\Apexcharts\Options\Grid;
use Akaunting\Apexcharts\Options\Legend;
use Akaunting\Apexcharts\Options\Markers;
use Akaunting\Apexcharts\Options\NoData;
use Akaunting\Apexcharts\Options\PlotOptions;
use Akaunting\Apexcharts\Options\Responsive;
use Akaunting\Apexcharts\Options\States;
use Akaunting\Apexcharts\Options\Stroke;
use Akaunting\Apexcharts\Options\Subtitle;
use Akaunting\Apexcharts\Options\Theme;
use Akaunting\Apexcharts\Options\Title;
use Akaunting\Apexcharts\Options\Tooltip;
use Akaunting\Apexcharts\Options\Xaxis;
use Akaunting\Apexcharts\Options\Yaxis;
use Akaunting\Apexcharts\Support\DatasetClass;
use Akaunting\Apexcharts\Traits\Formatter;
use Akaunting\Apexcharts\Traits\Types;
use Balping\JsonRaw\Encoder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\View as ViewFacade;
use Illuminate\View\View;

class Chart
{
    use Annotations, ChartOption, DataLabels, Fill, ForecastDataPoints, Grid, Legend, Markers, NoData, PlotOptions, Responsive, States, Stroke, Subtitle, Theme, Title, Tooltip, Xaxis, Yaxis, Formatter, Types;

    public string $id;

    public ?string $type = 'line';

    public array $colors = [];

    public array $labels = [];

    public array $series = [];

    public array $datasets = [];

    public string $dataset = DatasetClass::class;

    public array $options = [];

    public string $container = 'apexcharts::container';

    public string $chartLetters = 'abcdefghijklmnopqrstuvwxyz';

    public function __construct()
    {
        $this->id = substr(str_shuffle(str_repeat($x = $this->chartLetters, ceil(25 / strlen($x)))), 1, 25);

        $this->options = config('apexcharts.options');
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function setType(?string $type = null): Chart
    {
        $this->type = $type;

        // ApexCharts can't render with a null type, so the default type is kept instead
        if ($type !== null) {
            $this->setOption([
                'chart' => [
                    'type' => $type,
                ],
            ]);
        }

        return $this;
    }

    public function getType(): string
    {
        return $this->type ?? $this->options['chart']['type'] ?? $this->datasets[0]->type ?? 'line';
    }

    public function setColor(string $color): Chart
    {
        $colors = $this->colors;

        $colors[] = $color;

        return $this->setColors($colors);
    }

    public function setColors(array $colors): Chart
    {
        $this->colors = $colors;

        $this->setOption([
            'colors' => $colors,
        ]);

        return $this;
    }

    public function getColors(): array
    {
        return $this->colors;
    }

    public function setLabels(array $labels): Chart
    {
        $this->labels = $labels;

        $this->setOption([
            'labels' => $labels,
        ]);

        return $this;
    }

    public function getLabels(): array
    {
        return $this->labels;
    }

    public function setSeries(array $series): Chart
    {
        $this->series = $series;

        $this->setOption([
            'series' => $series,
        ]);

        return $this;
    }

    public function getSeries(): array
    {
        return $this->series;
    }

    public function setDataset(string $name, string $type, array|Collection $data): Chart
    {
        if ($data instanceof Collection) {
            $data = $data->toArray();
        }

        // These chart types expect a flat list of numbers instead of named datasets
        if (in_array($type, ['donut', 'pie', 'radialBar', 'polarArea'], true)) {
            return $this->setSeries($data);
        }

        $dataset = new $this->dataset($name, $type, $data);

        array_push($this->datasets, $dataset);

        return $this->setSeries($this->datasets);
    }

    public function setOption(array|Collection $options = []): Chart
    {
        if ($options instanceof Collection) {
            $options = $options->toArray();
        }

        $this->options = $this->mergeOptions($this->options, $options);

        return $this;
    }

    public function setOptions(array|Collection $options = [], bool $overwrite = false): Chart
    {
        if ($options instanceof Collection) {
            $options = $options->toArray();
        }

        if ($overwrite) {
            $this->options = $options;
        } else {
            $this->options = $this->mergeOptions($this->options, $options);
        }

        return $this;
    }

    /**
     * Lists like colors, labels or categories are replaced, not merged by index.
     */
    protected function mergeOptions(array $options, array $new): array
    {
        if (! config('apexcharts.replace_lists', true)) {
            return array_replace_recursive($options, $new);
        }

        foreach ($new as $key => $value) {
            $current = $options[$key] ?? null;

            if (is_array($value) && is_array($current) && ! array_is_list($value) && ! array_is_list($current)) {
                $value = $this->mergeOptions($current, $value);
            } elseif ($value === [] && is_array($current) && ! array_is_list($current)) {
                continue;
            }

            $options[$key] = $value;
        }

        return $options;
    }

    public function getOptions(): string
    {
        return Encoder::encode($this->options);
    }

    public function container(?string $container = null): Chart|View
    {
        if (! $container) {
            return ViewFacade::make($this->container, ['chart' => $this]);
        }

        $this->container = $container;

        return $this;
    }

    public function script(): View
    {
        return ViewFacade::make('apexcharts::script', ['chart' => $this]);
    }

    public static function loadScript(): string
    {
        $file = config('apexcharts.script.file', 'vendor/apexcharts/apexcharts.js');
        $url = config('apexcharts.script.url', 'vendor/apexcharts/apexcharts.js');

        $path = config('apexcharts.script.cdn', 'https://cdn.jsdelivr.net/npm/apexcharts@4.7.0/dist/apexcharts.min.js');

        if ($file && $url && is_file(public_path($file))) {
            // Changes when the file is published again, so browsers don't keep an old version
            $version = filemtime(public_path($file));

            $path = asset($url) . (str_contains($url, '?') ? '&' : '?') . 'v=' . $version;
        }

        return '<script src="' . $path . '"></script>';
    }
}
