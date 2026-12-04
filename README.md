# ApexCharts package for Laravel

![Downloads](https://img.shields.io/packagist/dt/akaunting/laravel-apexcharts)
![Tests](https://img.shields.io/github/actions/workflow/status/akaunting/laravel-apexcharts/tests.yml?label=tests)
[![StyleCI](https://github.styleci.io/repos/452221855/shield?style=flat&branch=master)](https://styleci.io/repos/452221855)
[![License](https://img.shields.io/github/license/akaunting/laravel-apexcharts)](LICENSE.md)

This package allows you to generate modern and interactive charts using the [ApexCharts](https://apexcharts.com) library directly from `Laravel` without interacting with JavaScript, CSS, etc.

It covers all of the chart [types](https://apexcharts.com/docs/chart-types/line-chart) and [options](https://apexcharts.com/docs/options/annotations) available within the `ApexCharts` library.

Check out the [Akaunting](https://github.com/akaunting/akaunting) project to see it live.

## Getting Started

### 1. Install

Run the following command:

```bash
composer require akaunting/laravel-apexcharts
```

### 2. Publish

Publish the configuration and ApexCharts to `public/vendor/apexcharts`

```bash
php artisan vendor:publish --tag=apexcharts
```

After updating the package, re-publish only ApexCharts, so your configuration is kept:

```bash
php artisan vendor:publish --tag=apexcharts-assets --force
```

Each part can also be published on its own with the `apexcharts-config`, `apexcharts-assets` and `apexcharts-views` tags. Publish the views only if you need to change them, published views don't get the fixes of later versions.

### 3. Configure

You can change the chart settings of your app from `config/apexcharts.php` file

The package ships with ApexCharts `4.7.0`, the latest MIT licensed version. The `@apexchartsScripts` directive loads the published copy, or the same version from the CDN if it isn't published. If your document root is the project root instead of the `public` folder, change the script url:

```php
'script' => [
    'file' => 'vendor/apexcharts/apexcharts.js',
    'url' => 'public/vendor/apexcharts/apexcharts.js',
    'cdn' => 'https://cdn.jsdelivr.net/npm/apexcharts@4.7.0/dist/apexcharts.min.js',
],
```

To use a newer ApexCharts version, set `file` to `null` and point `cdn` to that version, or set `file` and `url` to your own copy. Options without a dedicated setter can be passed with `setOption()`:

```php
$chart->setOption([
    'chart' => [
        'someNewOption' => true,
    ],
]);
```

Lists like `colors`, `labels` or `categories` passed to `setOption()` or `setOptions()` replace the current ones. Set `replace_lists` to `false` to merge them by index like before 5.0.

ApexCharts shows labels, categories and series names as HTML in the legend and tooltip. With `escape` enabled (default), only the tags in `allowed_tags` like `<b>` or `<i>` work, and only without attributes. Any other tag is shown as text, so user input like category names can't add JavaScript to the page. Set `escape` to `false` to allow any HTML.

Axis labels are drawn as SVG, which can't show HTML. The `@apexchartsScripts` directive adds a small helper that turns the allowed tags in them into SVG styles, so `<b>` is bold there too. With Vue, axis labels show the tags as text.

## Usage

### Blade

Create an instance of the `Chart` class and set the data and options according to your needs.

```php
use Akaunting\Apexcharts\Chart;

// ...

$chart = (new Chart)->setType('donut')
    ->setWidth('100%')
    ->setHeight(300)
    ->setLabels(['Sales', 'Deposit'])
    ->setDataset('Income by Category', 'donut', [1907, 1923]);
```

Then, include the JavaScript (on every page using charts).

```blade
<!-- layout.blade.php -->

<body>
    <!-- ... -->

    @apexchartsScripts
</body>
```

Finally, call the `container` and `script` method wherever you want to display the chart.

```blade
<!-- dashboard.blade.php -->

{!! $chart->container() !!}

{!! $chart->script() !!}
```

### JavaScript Functions (Formatters)

Options like `formatter` expect a JavaScript function. Wrap it with `Balping\JsonRaw\Raw` so it is rendered as code instead of a string:

```php
use Akaunting\Apexcharts\Chart;
use Balping\JsonRaw\Raw;

$chart = (new Chart)->setType('bar')
    ->setXaxisLabels([
        'formatter' => new Raw('function (value) { return value + "%"; }'),
    ])
    ->setTooltipY([
        'formatter' => new Raw('function (value) { return value + "%"; }'),
    ]);
```

> Raw JavaScript only works with the Blade `script()` output. It can't be sent as JSON, so `toVue()` / `toJson()` leave it out. Define formatters on the JavaScript side when using Vue.

### Responsive

ApexCharts takes a list of breakpoints. Add one entry per breakpoint:

```php
$chart = (new Chart)->setType('donut')
    ->addResponsive(480, [
        'chart' => ['width' => 200],
        'legend' => ['position' => 'bottom'],
    ])
    ->addResponsive(1024, [
        'chart' => ['width' => 400],
    ]);

// or set them all at once
$chart->setResponsive([
    ['breakpoint' => 480, 'options' => ['legend' => ['show' => false]]],
]);
```

### Locale

Month and day names, and the toolbar texts, follow the app locale using the bundled ApexCharts locales. Set `locale` in the config to use another one for all charts, or change it for a single chart:

```php
$chart = (new Chart)->setType('line')
    ->setDefaultLocale('de'); // e.g. "de", "tr" or "pt_BR"
```

If the locale isn't bundled, English is used. To use your own translations, pass them with `setLocales()`.

### Vue

If you're using Vue and Inertia, install Apexcharts and their Vue 3 adapter:

```bash
npm install --save apexcharts@4.7.0
npm install --save vue3-apexcharts@1.8.0
```

> Later versions of both packages are not MIT licensed anymore. Check the [ApexCharts license](https://apexcharts.com/license) before upgrading.

```js
// resources/js/app.js

import VueApexCharts from 'vue3-apexcharts';

createInertiaApp({
    // ...
    setup({el, App, props, plugin}) {
        return createApp({ render: () => h(App, props) })
            .use(VueApexCharts)
            .mount(el);
    },
});
```

Then, create a simple `chart.vue` component:

```vue
<!-- components/chart.vue -->

<template>
    <apexchart
        :id="chart.id"
        :key="chart.id"
        :type="chart.type"
        :width="chart.width"
        :height="chart.height"
        :series="chart.series"
        :options="chart.options"
    />
</template>

<script setup>
defineProps({
    chart: Object,
});
</script>
```

Create an instance of `Chart` and call `toVue()` before passing it to your page:

```php
Route::get('dashboard', function () {
    $chart = (new Chart)->setType('...');

    return inertia('dashboard', [
        'chart' => $chart->toVue(),
    ]);
});
```

Finally, render the chart:

```vue
<!-- pages/dashboard.vue -->

<template>
    <Chart :chart="chart" />
</template>

<script setup>
import Chart from './components/chart.vue';

defineProps({
    chart: Object,
});
</script>
```

## Upgrading to 5.0

- ApexCharts is updated from `3.35.1` to `4.7.0`. Re-publish the assets with `php artisan vendor:publish --tag=apexcharts-assets --force`.
- The `apexcharts` tag doesn't publish the views anymore. If you published them before and didn't change them, delete `resources/views/vendor/apexcharts`, so the charts use the new views. If you changed them, compare them with the new `script.blade.php`.
- New config keys (`script`, `replace_lists`, `escape`, `allowed_tags`, `locale`) have defaults, so an old published `config/apexcharts.php` keeps working.
- If your document root is the project root, set `script.url` in the config as shown above.
- Lists passed to `setOption()` / `setOptions()` are replaced instead of merged. Set `replace_lists` to `false` to keep the old behavior.
- The default config no longer sets `title`, `subtitle`, `stroke.colors` and `markers.colors`, so lines and markers follow `setColors()`. Remove them from your published config too, if you didn't change them.
- Labels, categories and series names only render the tags in `allowed_tags`. Set `escape` to `false` to keep the old behavior.
- Charts follow the app locale. Set `locale` to `en` in the config to keep them in English.
- `pie`, `radialBar` and `polarArea` datasets are sent as a flat list of numbers like `donut`.
- Dataset `options()` are sent with the series, and `toVue()` reads `height` and `width` from the chart options.

## Testing

```bash
composer test
```

## Changelog

Please see [Releases](../../releases) for more information what has changed recently.

## Contributing

Pull requests are more than welcome. You must follow the PSR coding standards.

## Security

Please review [our security policy](https://github.com/akaunting/laravel-apexcharts/security/policy) on how to report security vulnerabilities.

## Credits

- [Cüneyt Şentürk](https://github.com/cuneytsenturk)
- [All Contributors](../../contributors)

## License

The MIT License (MIT). Please see [LICENSE](LICENSE.md) for more information.
