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

/**
 * Weather class returned by AJUR\OpenWeatherMap->getWeather().
 *
 * @see \AJUR\OpenWeatherMap::getWeather() The function using it.
 */
class WeatherForecast implements \Iterator
{
    /**
     * A city object.
     *
     * @var Util\City
     */
    public $city;

    /**
     * A sun object
     *
     * @var Util\Sun
     */
    public $sun;

    /**
     * The time of the last update of this weather data.
     *
     * @var \DateTime
     */
    public $lastUpdate;

    /**
     * An array of {@link Forecast} objects.
     *
     * @var Forecast[]
     *
     * @see Forecast The Forecast class.
     */
    private $forecasts = [];

    /**
     * @internal
     */
    private $position = 0;

    /**
     * Create a new Forecast object.
     *
     * @param        $xml
     * @param string $units
     * @param int $days How many days of forecast to receive.
     *
     * @throws \Exception
     * @internal
     */
    public function __construct($xml, $units, $days)
    {
        if (!$xml instanceof \SimpleXMLElement || !isset($xml->location, $xml->sun, $xml->meta)) {
            throw new \Exception('Malformed OpenWeatherMap forecast XML response.');
        }

        $this->city = new City($xml->location->location['geobaseid'], $xml->location->name, $xml->location->location['latitude'], $xml->location->location['longitude'], $xml->location->country);
        $utctz = new \DateTimeZone('UTC');
        $this->sun = new Sun(
            $this->parseDateTime($xml->sun['rise'] ?? null, $utctz, 'sunrise'),
            $this->parseDateTime($xml->sun['set'] ?? null, $utctz, 'sunset')
        );
        $this->lastUpdate = $this->parseDateTime($xml->meta->lastupdate, $utctz, 'lastupdate');
        $this->forecasts = [];

        $counter = 0;
        foreach ($xml->forecast->time as $time) {
            $forecast = new Forecast($time, $units);
            $forecast->city = $this->city;
            $forecast->sun = $this->sun;
            $this->forecasts[] = $forecast;

            $counter++;
            // Make sure to only return the requested number of days.
            if ($days <= 5 && $counter === $days * 8) {
                break;
            } elseif ($days > 5 && $counter == $days) {
                break;
            }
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

    /**
     * @internal
     */
    #[\ReturnTypeWillChange]
    public function rewind()
    {
        $this->position = 0;
    }

    /**
     * @internal
     */
    #[\ReturnTypeWillChange]
    public function current()
    {
        return $this->forecasts[$this->position];
    }

    /**
     * @internal
     */
    #[\ReturnTypeWillChange]
    public function key()
    {
        return $this->position;
    }

    /**
     * @internal
     */
    #[\ReturnTypeWillChange]
    public function next()
    {
        ++$this->position;
    }

    /**
     * @internal
     */
    #[\ReturnTypeWillChange]
    public function valid()
    {
        return isset($this->forecasts[$this->position]);
    }
}
