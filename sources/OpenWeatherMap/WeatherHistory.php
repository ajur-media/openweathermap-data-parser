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

/**
 * Class WeatherHistory.
 */
class WeatherHistory implements \Iterator
{
    /**
     * The city object. IMPORTANT: Not all values will be set
     *
     * @var Util\City
     */
    public $city;

    /**
     * The time needed to calculate the request data.
     *
     * @var float
     */
    public $calctime;

    /**
     * An array of {@link WeatherHistory} objects.
     *
     * @var array
     *
     * @see WeatherForecast The WeatherForecast class.
     */
    private $histories = [];

    /**
     * @internal
     */
    private $position = 0;

    public function __construct($weatherHistory, $query)
    {
        if (!is_array($weatherHistory)) {
            throw new \InvalidArgumentException('$weatherHistory must be an array.');
        }

        $list = isset($weatherHistory['list']) && is_array($weatherHistory['list'])
            ? $weatherHistory['list']
            : [];
        $firstCity = $list[0]['city'] ?? [];

        $country = $firstCity['country'] ?? null;
        $population = $firstCity['population'] ?? null;

        if (is_array($query)) {
            $name = null;
            $lat = $query['lat'] ?? null;
            $lon = $query['lon'] ?? null;
        } else {
            $name = is_string($query) ? $query : null;
            $lat = null;
            $lon = null;
        }

        $this->city = new City(
            $weatherHistory['city_id'] ?? null,
            $name,
            $lat,
            $lon,
            $country,
            $population
        );
        $this->calctime = $weatherHistory['calctime'] ?? 0;
        $this->histories = [];

        $utctz = new \DateTimeZone('UTC');
        foreach ($list as $history) {
            if (!is_array($history)) {
                continue;
            }

            $rain = null;
            if (isset($history['rain']) && is_array($history['rain']) && $history['rain'] !== []) {
                $unit = array_key_first($history['rain']);
                $rain = [
                    'val' => $history['rain'][$unit],
                    'unit' => $unit,
                ];
            }

            $time = isset($history['dt'])
                ? \DateTime::createFromFormat('U', (string)$history['dt'], $utctz)
                : false;
            if ($time === false) {
                throw new Exception('Malformed OpenWeatherMap history response: invalid dt.');
            }

            $this->histories[] = new History(
                $this->city,
                $history['weather'][0] ?? [],
                [
                    'now' => $history['main']['temp'] ?? null,
                    'min' => $history['main']['temp_min'] ?? null,
                    'max' => $history['main']['temp_max'] ?? null,
                ],
                $history['main']['pressure'] ?? null,
                $history['main']['humidity'] ?? null,
                $history['clouds']['all'] ?? null,
                $rain,
                $history['wind'] ?? [],
                $time
            );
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
        return $this->histories[$this->position];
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
        return isset($this->histories[$this->position]);
    }
}
