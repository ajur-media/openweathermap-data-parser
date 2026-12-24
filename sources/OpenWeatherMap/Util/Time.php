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

namespace AJUR\OpenWeatherMap\Util;

/**
 * The time class representing a time object.
 */
class Time
{
    /**
     * @var \DateTime The start time for the forecast.
     */
    public $from;

    /**
     * @var \DateTime The end time for the forecast.
     */
    public $to;

    /**
     * @var \DateTime The day of the forecast.
     */
    public $day;

    /**
     * Create a new time object.
     *
     * @param string|\DateTime $from    The start time for the forecast.
     * @param string|\DateTime|null $to The end time for the forecast.
     *
     * @throws \Exception
     * @internal
     */
    public function __construct($from, $to = null)
    {
        $utctz = new \DateTimeZone('UTC');

        $from = ($from instanceof \DateTimeInterface)
            ? \DateTime::createFromInterface($from)
            : new \DateTime((string)$from, $utctz);

        if (isset($to)) {
            $to = ($to instanceof \DateTimeInterface)
                ? \DateTime::createFromInterface($to)
                : new \DateTime((string)$to, $utctz);
            $day = (clone $from)->setTime(0, 0, 0);
        } else {
            $day = (clone $from)->setTime(0, 0, 0);
            $to = (clone $from)->setTime(23, 59, 59);
        }

        $this->from = $from;
        $this->to = $to;
        $this->day = $day;
    }
}
