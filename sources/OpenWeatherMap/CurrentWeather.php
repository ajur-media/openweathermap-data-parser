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

use AJUR\OpenWeatherMap\Util\City;
use AJUR\OpenWeatherMap\Util\Sun;
use AJUR\OpenWeatherMap\Util\Temperature;
use AJUR\OpenWeatherMap\Util\Unit;
use AJUR\OpenWeatherMap\Util\Weather;
use AJUR\OpenWeatherMap\Util\Wind;

/**
 * Weather class used to hold the current weather data.
 */
class CurrentWeather
{
    /**
     * The city object.
     *
     * @var Util\City
     */
    public $city;

    /**
     * The temperature object.
     *
     * @var Util\Temperature
     */
    public $temperature;

    /**
     * @var Util\Unit
     */
    public $humidity;

    /**
     * @var Util\Unit
     */
    public $pressure;

    /**
     * @var Util\Wind
     */
    public $wind;

    /**
     * @var Util\Unit
     */
    public $clouds;

    /**
     * @var Util\Unit
     */
    public $precipitation;

    /**
     * @var Util\Sun
     */
    public $sun;

    /**
     * @var Util\Weather
     */
    public $weather;

    /**
     * @var \DateTime
     */
    public $lastUpdate;

    /**
     * Create a new weather object.
     *
     * @param string $units
     * @internal
     */
    public function __construct(mixed $data, $units)
    {
        $windSpeedUnit = $units == 'metric' ? 'm/s' : 'mph';

        $utctz = new \DateTimeZone('UTC');

        if ($data instanceof \SimpleXMLElement) {
            if (!isset($data->city, $data->temperature, $data->humidity, $data->pressure, $data->wind, $data->clouds, $data->weather, $data->lastupdate)) {
                throw new Exception('Malformed OpenWeatherMap current weather XML response.');
            }

            $this->city = new City((int)$data->city['id'], $data->city['name'], $data->city->coord['lat'], $data->city->coord['lon'], $data->city->country);
            $this->temperature = new Temperature(new Unit($data->temperature['value'], $data->temperature['unit']), new Unit($data->temperature['min'], $data->temperature['unit']), new Unit($data->temperature['max'], $data->temperature['unit']));
            $this->humidity = new Unit($data->humidity['value'], $data->humidity['unit']);
            $this->pressure = new Unit($data->pressure['value'], $data->pressure['unit']);
            $this->wind = new Wind(
                new Unit($data->wind->speed['value'], $windSpeedUnit, $data->wind->speed['name']),
                isset($data->wind->direction) ? new Unit($data->wind->direction['value'], $data->wind->direction['code'], $data->wind->direction['name']) : null
            );
            $this->clouds = new Unit($data->clouds['value'], null, $data->clouds['name']);
            $this->precipitation = isset($data->precipitation)
                ? new Unit($data->precipitation['value'], $data->precipitation['unit'], $data->precipitation['mode'])
                : new Unit(0.0, '', '');
            $this->sun = new Sun(
                $this->parseDateTime($data->city->sun['rise'] ?? null, $utctz, 'sunrise'),
                $this->parseDateTime($data->city->sun['set'] ?? null, $utctz, 'sunset')
            );
            $this->weather = new Weather((int)$data->weather['number'], $data->weather['value'], $data->weather['icon']);
            $this->lastUpdate = $this->parseDateTime($data->lastupdate['value'] ?? null, $utctz, 'lastupdate');
        } else {
            if (!$data instanceof \stdClass) {
                throw new \InvalidArgumentException('$data must be a SimpleXMLElement or stdClass instance.');
            }

            if (!isset(
                $data->id,
                $data->name,
                $data->coord->lat,
                $data->coord->lon,
                $data->main->temp,
                $data->main->temp_min,
                $data->main->temp_max,
                $data->main->humidity,
                $data->main->pressure,
                $data->wind->speed,
                $data->clouds->all,
                $data->sys->sunrise,
                $data->sys->sunset,
                $data->weather[0]->id,
                $data->weather[0]->description,
                $data->weather[0]->icon,
                $data->dt
            )) {
                throw new Exception('Malformed OpenWeatherMap current weather JSON response.');
            }

            $this->city = new City($data->id, $data->name, $data->coord->lat, $data->coord->lon, $data->sys->country ?? null);
            $this->temperature = new Temperature(new Unit($data->main->temp, $units), new Unit($data->main->temp_min, $units), new Unit($data->main->temp_max, $units));
            $this->humidity = new Unit($data->main->humidity, '%');
            $this->pressure = new Unit($data->main->pressure, 'hPa');
            $this->wind = new Wind(
                new Unit($data->wind->speed, $windSpeedUnit),
                property_exists($data->wind, 'deg') && $data->wind->deg !== null ? new Unit($data->wind->deg) : null
            );
            $this->clouds = new Unit($data->clouds->all, '%');

            // the rain field is not always present in the JSON response
            // and sometimes it contains the field '1h', sometimes the field '3h'
            $rain = property_exists($data, 'rain') && $data->rain !== null ? (array) $data->rain : [];
            $rainUnit = !empty($rain) ? key($rain) : '';
            $rainValue = !empty($rain) ? current($rain) : 0.0;
            $this->precipitation = new Unit($rainValue, $rainUnit);

            $this->sun = new Sun(
                $this->parseTimestamp($data->sys->sunrise, $utctz, 'sunrise'),
                $this->parseTimestamp($data->sys->sunset, $utctz, 'sunset')
            );
            $this->weather = new Weather($data->weather[0]->id, $data->weather[0]->description, $data->weather[0]->icon);
            $this->lastUpdate = $this->parseTimestamp($data->dt, $utctz, 'dt');
        }
    }

    private function parseTimestamp($value, \DateTimeZone $utctz, string $field): \DateTime
    {
        if (!is_numeric($value)) {
            throw new Exception('Malformed OpenWeatherMap current weather response: invalid ' . $field . '.');
        }

        $time = \DateTime::createFromFormat('U', (string)$value, $utctz);
        if ($time === false) {
            throw new Exception('Malformed OpenWeatherMap current weather response: invalid ' . $field . '.');
        }

        return $time;
    }

    private function parseDateTime($value, \DateTimeZone $utctz, string $field): \DateTime
    {
        $value = trim((string)$value);
        if ($value === '') {
            throw new Exception('Malformed OpenWeatherMap current weather XML response: missing ' . $field . '.');
        }

        try {
            return new \DateTime($value, $utctz);
        } catch (\Exception $e) {
            throw new Exception('Malformed OpenWeatherMap current weather XML response: invalid ' . $field . '.', 0, $e);
        }
    }
}
