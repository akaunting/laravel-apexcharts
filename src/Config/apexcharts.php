<?php

return [

    /*
    |--------------------------------------------------------------------------
    | ApexCharts Script
    |--------------------------------------------------------------------------
    |
    | The @apexchartsScripts directive loads the published local copy of
    | ApexCharts when it exists, otherwise the CDN version below.
    |
    | "file" is checked against the public path, "url" is passed to asset().
    | Set "url" to "public/vendor/apexcharts/apexcharts.js" if your document
    | root is the project root instead of the public folder.
    |
    */

    'script' => [
        'file' => 'vendor/apexcharts/apexcharts.js',
        'url' => 'vendor/apexcharts/apexcharts.js',
        'cdn' => 'https://cdn.jsdelivr.net/npm/apexcharts@4.7.0/dist/apexcharts.min.js',
    ],

    /*
    |--------------------------------------------------------------------------
    | Replace Lists
    |--------------------------------------------------------------------------
    |
    | When true, lists like colors, labels or categories passed to setOption()
    | or setOptions() replace the current ones. Set it to false to merge them
    | by index like versions before 5.0.
    |
    */

    'replace_lists' => true,

    /*
    |--------------------------------------------------------------------------
    | Escape
    |--------------------------------------------------------------------------
    |
    | ApexCharts shows labels, categories and series names as HTML in the
    | legend and tooltip. When true, HTML tags in them are escaped, so user
    | input can't add HTML or JavaScript to the page.
    |
    | Tags in "allowed_tags" still work, but only without attributes.
    |
    */

    'escape' => true,

    'allowed_tags' => ['b', 'strong', 'i', 'em', 'u', 'br', 'small', 'sub', 'sup'],

    /*
    |--------------------------------------------------------------------------
    | Locale
    |--------------------------------------------------------------------------
    |
    | Month and day names, and the toolbar texts, follow the app locale using
    | the bundled ApexCharts locales. Set a locale like "de" to use it for all
    | charts instead. setDefaultLocale() still changes it for a single chart.
    |
    */

    'locale' => null,

    /*
    |--------------------------------------------------------------------------
    | ApexCharts Default Options
    |--------------------------------------------------------------------------
    |
    | Here you may define the default options that will be applied to all
    | ApexCharts rendered using this package. To learn more about each
    | available option, check the official ApexCharts documentation.
    |
    | https://apexcharts.com/docs/options/
    |
    */

    'options' => [
        'chart' => [
            'type' => 'line',
            'height' => 500,
            'width' => null,
            'toolbar' => [
                'show' => false,
            ],
            'stacked' => false,
            'zoom' => [
                'enabled' => true,
            ],
            'fontFamily' => 'inherit',
            'foreColor' => '#373d3f',
        ],

        'plotOptions' => [
            'bar' => [
                'horizontal' => false,
            ],
        ],

        'colors' => [
            '#008FFB', '#00E396', '#feb019', '#ff455f', '#775dd0', '#80effe',
            '#0077B5', '#ff6384', '#c9cbcf', '#0057ff', '#00a9f4', '#2ccdc9', '#5e72e4'
        ],

        'series' => [],

        'dataLabels' => [
            'enabled' => false
        ],

        'labels' => [],

        /*
        Disable this config lines..
        'title' => [
            'text' => []
        ],

        'subtitle' => [
            'text' => 'undefined',
            'align' => 'left',
        ],
        */

        'xaxis' => [
            'categories' => [],
        ],

        'grid' => [
            'show' => true
        ],

        'markers' => [
            'size' => 4,
            /*
            Disabled so markers follow the chart colors set with setColors()
            'colors' => [
                '#008FFB', '#00E396', '#feb019', '#ff455f', '#775dd0', '#80effe',
                '#0077B5', '#ff6384', '#c9cbcf', '#0057ff', '#00a9f4', '#2ccdc9', '#5e72e4'
            ],
            */
            'strokeColors' => "#fff",
            'strokeWidth' => 2,
            'hover' => [
                'size' => 7,
            ],
        ],

        'stroke' => [
            'show' => true,
            'width' => 4,
            /*
            Disabled so lines follow the chart colors set with setColors()
            'colors' => [
                '#008FFB', '#00E396', '#feb019', '#ff455f', '#775dd0', '#80effe',
                '#0077B5', '#ff6384', '#c9cbcf', '#0057ff', '#00a9f4', '#2ccdc9', '#5e72e4'
            ]
            */
        ],
    ],

];
