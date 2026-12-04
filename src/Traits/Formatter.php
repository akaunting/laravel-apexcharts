<?php

namespace Akaunting\Apexcharts\Traits;

use Balping\JsonRaw\Raw;
use Illuminate\Http\JsonResponse;

/** @mixin \Akaunting\Apexcharts\Chart */
trait Formatter
{
    public function toJson(): JsonResponse
    {
        return response()->json($this->toVue());
    }

    public function toVue(): array
    {
        // Raw JavaScript can't be sent as JSON, so it is left out instead of breaking all options
        $options = json_decode(json_encode($this->withoutRaw($this->escapeOptions($this->withLocale($this->options)))), true);

        unset($options['series']);

        return [
            'id'        => $this->getId(),
            'height'    => $options['chart']['height'] ?? $this->getHeight(),
            'width'     => $options['chart']['width'] ?? '100%',
            'type'      => $this->getType(),
            'options'   => $options,
            'series'    => $this->escapeSeries($this->getSeries()),
        ];
    }

    protected function withoutRaw(array $options): array
    {
        foreach ($options as $key => $value) {
            if ($value instanceof Raw) {
                unset($options[$key]);
            } elseif (is_array($value) && $value !== []) {
                $value = $this->withoutRaw($value);

                // An emptied array would be sent as [] instead of {}, which breaks ApexCharts
                if ($value === []) {
                    unset($options[$key]);
                } else {
                    $options[$key] = $value;
                }
            }
        }

        return $options;
    }
}
