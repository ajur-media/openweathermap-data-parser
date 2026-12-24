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
use AJUR\OpenWeatherMap\Util\Unit;
use AJUR\OpenWeatherMap\Util\Weather;
use AJUR\OpenWeatherMap\Util\Wind;

/**
 * Class WeatherHistory.
 */
class History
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
     * @var Util\Weather
     */
    public $weather;

    /**
     * @var \DateTime The time of the history.
     */
    public $time;

    /**
     * @param $city
     * @param $weather
     * @param $temperature
     * @param $pressure
     * @param $humidity
     * @param $clouds
     * @param $rain
     * @param $wind
     * @param $time
     *
     * @internal
     */
    public function __construct($city, $weather, $temperature, $pressure, $humidity, $clouds, $rain, $wind, $time)
    {
        $weather = is_array($weather) ? $weather : [];
        $temperature = is_array($temperature) ? $temperature : [];
        $wind = is_array($wind) ? $wind : [];

        $this->city = $city;
        $this->weather = new Weather($weather['id'] ?? 0, $weather['description'] ?? '', $weather['icon'] ?? '');
        $this->temperature = new Temperature(
            new Unit(((float)($temperature['now'] ?? 0)) - 273.15, "\xB0C"),
            new Unit(((float)($temperature['min'] ?? 0)) - 273.15, "\xB0C"),
            new Unit(((float)($temperature['max'] ?? 0)) - 273.15, "\xB0C")
        );
        $this->pressure = new Unit($pressure ?? 0, 'kPa');
        $this->humidity = new Unit($humidity ?? 0, '%');
        $this->clouds = new Unit($clouds ?? 0, '%');
        $this->precipitation = is_array($rain)
            ? new Unit($rain['val'] ?? 0.0, $rain['unit'] ?? '')
            : new Unit(0.0, '');
        $this->wind = new Wind(
            new Unit($wind['speed'] ?? 0),
            isset($wind['deg']) ? new Unit($wind['deg']) : null
        );
        $this->time = $time;
    }
}
