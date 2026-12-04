<script type="text/javascript"><!--
    (function () {
        var options = {!! $chart->getOptions() !!};

        var apexChartRender = function () {
            window.chart_{{ $chart->getId() }} = new ApexCharts(document.querySelector("#{!! $chart->getId() !!}"), options);

            window.chart_{{ $chart->getId() }}.render();

            // Shows allowed tags like <b> in axis labels, the helper comes with the ApexCharts script
            if (window.apexChartsSvgTags) {
                window.apexChartsSvgTags(document.querySelector("#{!! $chart->getId() !!}"));
            }
        };

        // Wait for the page when ApexCharts is loaded after this script, e.g. at the end of the body
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', apexChartRender);
        } else {
            apexChartRender();
        }
    })();
//--></script>
