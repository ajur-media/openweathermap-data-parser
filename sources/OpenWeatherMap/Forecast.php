<?php
/**
 * OpenWeatherMap-PHP-API — A php api to parse weather data from http://www.OpenWeatherMap.org .
 *
 * @license MIT
 *
 * Please see the LICENSE file distributed with this source code for further
 * information regarding copyright and licensing.
 *
 * Please visit the following links to read about the usage policies and the license of
 * OpenWeatherMap before using this class:
 *
 * @see http://www.OpenWeatherMap.org
 * @see http://www.OpenWeatherMap.org/terms
 * @see http://openweathermap.org/appid
 */

namespace AJUR\OpenWeatherMap;

use AJUR\OpenWeatherMap\Util\Temperature;
use AJUR\OpenWeatherMap\Util\Time;
use AJUR\OpenWeatherMap\Util\Unit;
use AJUR\OpenWeatherMap\Util\Weather;
use AJUR\OpenWeatherMap\Util\Wind;

/**
 * Class Forecast.
 */
class Forecast extends CurrentWeather
{
    /**
     * @var Time The time of the forecast.
     */
    public $time;
    
    /**
     * Create a new weather object for forecasts.
     *
     * @param \SimpleXMLElement $xml The forecasts xml.
     * @param string $units Ths units used.
     *
     * @throws \Exception
     * @internal
     */
    public function __construct(\SimpleXMLElement $xml, $units)
    {
        if (!isset($xml->temperature, $xml->humidity, $xml->pressure, $xml->windSpeed, $xml->clouds, $xml->symbol)) {
            throw new Exception('Malformed OpenWeatherMap forecast XML response.');
        }

        $utctz = new \DateTimeZone('UTC');

        $temperatureUnit = $units == 'metric' ? "&deg;C" : 'F';

        $xml->temperature['value'] = round((floatval($xml->temperature['max']) + floatval($xml->temperature['min'])) / 2, 2);

        $this->temperature = new Temperature(new Unit($xml->temperature['value'], $temperatureUnit), new Unit($xml->temperature['min'], $temperatureUnit), new Unit($xml->temperature['max'], $temperatureUnit), new Unit($xml->temperature['day'], $temperatureUnit), new Unit($xml->temperature['morn'], $temperatureUnit), new Unit($xml->temperature['eve'], $temperatureUnit), new Unit($xml->temperature['night'], $temperatureUnit));
        $this->humidity = new Unit($xml->humidity['value'], $xml->humidity['unit']);
        $this->pressure = new Unit($xml->pressure['value'], $xml->pressure['unit']);

        $windSpeedUnit = $units == 'metric' ? 'm/s' : 'mph';

        $this->wind = new Wind(
            new Unit($xml->windSpeed['mps'], $windSpeedUnit, $xml->windSpeed['name']),
            isset($xml->windDirection) ? new Unit($xml->windDirection['deg'], $xml->windDirection['code'], $xml->windDirection['name']) : null
        );
        $this->clouds = new Unit($xml->clouds['all'], $xml->clouds['unit'], $xml->clouds['value']);
        $this->precipitation = isset($xml->precipitation)
            ? new Unit($xml->precipitation['value'], $xml->precipitation['unit'], $xml->precipitation['type'])
            : new Unit(0.0, '', '');
        $this->weather = new Weather((int)$xml->symbol['number'], $xml->symbol['name'], $xml->symbol['var']);
        $this->lastUpdate = $this->parseDateTime($xml->lastupdate['value'] ?? null, $utctz, 'lastupdate');

        if (isset($xml['from'])) {
            $this->time = new Time($xml['from'], $xml['to'] ?? null);
        } elseif (isset($xml['day'])) {
            $this->time = new Time($xml['day']);
        } else {
            throw new Exception('Malformed OpenWeatherMap forecast XML response: missing time period.');
        }
    }

    private function parseDateTime($value, \DateTimeZone $utctz, string $field): \DateTime
    {
        $value = trim((string)$value);
        if ($value === '') {
            throw new Exception('Malformed OpenWeatherMap forecast XML response: missing ' . $field . '.');
        }

        try {
            return new \DateTime($value, $utctz);
        } catch (\Exception $e) {
            throw new Exception('Malformed OpenWeatherMap forecast XML response: invalid ' . $field . '.', 0, $e);
        }
    }
}
