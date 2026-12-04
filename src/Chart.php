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
use JsonSerializable;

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
        return Encoder::encode($this->escapeOptions($this->withLocale($this->options)));
    }

    /**
     * Uses the chart locale, then the config locale, then the app locale. ApexCharts doesn't
     * render at all when the locale isn't in the locales, so the bundled one is added,
     * or the locale is dropped if there is none.
     */
    protected function withLocale(array $options): array
    {
        $locale = $options['chart']['defaultLocale'] ?? config('apexcharts.locale') ?? app()->getLocale();

        if (! is_string($locale) || $locale === 'en') {
            return $options;
        }

        $locales = (array) ($options['chart']['locales'] ?? []);

        foreach ($locales as $item) {
            if (is_array($item) && ($item['name'] ?? null) === $locale) {
                $options['chart']['defaultLocale'] = $locale;

                return $options;
            }
        }

        // Accepts app locales like "pt_BR" for the bundled "pt-br" file
        $name = strtolower(str_replace('_', '-', $locale));

        // Only plain locale names, so the locale can't point to another file
        $file = __DIR__ . '/Public/locales/' . $name . '.json';

        $bundled = preg_match('/^[a-z]{2,3}(-[a-z]+)?$/', $name) && is_file($file)
            ? json_decode(file_get_contents($file), true)
            : null;

        if (! is_array($bundled) || ! isset($bundled['name'])) {
            unset($options['chart']['defaultLocale']);

            return $options;
        }

        $options['chart']['locales'] = array_merge($locales, [$bundled]);
        $options['chart']['defaultLocale'] = $bundled['name'];

        return $options;
    }

    /**
     * ApexCharts shows labels, categories and series names as HTML in the legend and tooltip,
     * so tags in them are escaped.
     */
    protected function escapeOptions(array $options): array
    {
        if (! config('apexcharts.escape', true)) {
            return $options;
        }

        if (isset($options['labels']) && is_array($options['labels'])) {
            $options['labels'] = $this->escapeHtml($options['labels']);
        }

        if (isset($options['xaxis']['categories']) && is_array($options['xaxis']['categories'])) {
            $options['xaxis']['categories'] = $this->escapeHtml($options['xaxis']['categories']);
        }

        if (isset($options['series']) && is_array($options['series'])) {
            $options['series'] = $this->escapeSeries($options['series']);
        }

        return $options;
    }

    protected function escapeSeries(array $series): array
    {
        if (! config('apexcharts.escape', true)) {
            return $series;
        }

        foreach ($series as $key => $serie) {
            if ($serie instanceof JsonSerializable) {
                $serie = $serie->jsonSerialize();
            }

            if (is_array($serie) && isset($serie['name'])) {
                $serie['name'] = $this->escapeHtml($serie['name']);
            }

            $series[$key] = $serie;
        }

        return $series;
    }

    protected function escapeHtml(mixed $value): mixed
    {
        if (is_array($value)) {
            return array_map(fn ($item) => $this->escapeHtml($item), $value);
        }

        if (! is_string($value) || ! str_contains($value, '<')) {
            return $value;
        }

        $allowed = array_map('strtolower', config('apexcharts.allowed_tags', []));

        return preg_replace_callback('/<(\/?)([a-z][a-z0-9]*)\b[^>]*>|</i', function ($match) use ($allowed) {
            // Allowed tags are kept without their attributes, so they can't run any JavaScript
            if (isset($match[2]) && in_array(strtolower($match[2]), $allowed, true)) {
                return '<' . $match[1] . strtolower($match[2]) . '>';
            }

            // A zero width space after "<" stops the browser from reading it as a tag. Entities
            // like &lt; can't be used, they would show up as they are in the axis labels.
            return "<\u{200B}" . substr($match[0], 1);
        }, $value);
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

        return '<script src="' . $path . '"></script>' . static::svgTagsScript();
    }

    protected static function svgTagsScript(): string
    {
        if (! config('apexcharts.escape', true)) {
            return '';
        }

        // Only plain tag names, they are used in a regular expression
        $tags = array_filter(
            (array) config('apexcharts.allowed_tags', []),
            fn ($tag) => is_string($tag) && preg_match('/^[a-z][a-z0-9]*$/i', $tag)
        );

        $tags = array_map('strtolower', $tags);

        if (! $tags) {
            return '';
        }

        return "\n" . ViewFacade::make('apexcharts::svg-tags', ['tags' => $tags])->render();
    }
}
