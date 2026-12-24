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

namespace AJUR\OpenWeatherMap\Fetcher;

use AJUR\OpenWeatherMap\Exception as OWMException;

/**
 * Class FileGetContentsFetcher.
 *
 * @internal
 */
class FileGetContentsFetcher implements FetcherInterface
{
    private int $timeout;

    public function __construct(int $timeout = 10)
    {
        if ($timeout <= 0) {
            throw new \InvalidArgumentException('$timeout must be a positive integer.');
        }

        $this->timeout = $timeout;
    }

    /**
     * {@inheritdoc}
     */
    public function fetch($url)
    {
        if (!is_string($url) || trim($url) === '') {
            throw new \InvalidArgumentException('$url must be a non-empty string.');
        }

        $context = stream_context_create([
            'http' => [
                'timeout' => $this->timeout,
                'ignore_errors' => false,
            ],
        ]);

        $content = @file_get_contents($url, false, $context);

        if ($content === false) {
            $error = error_get_last();
            throw new OWMException('HTTP request failed: ' . ($error['message'] ?? 'unknown error'));
        }

        return $content;
    }
}
