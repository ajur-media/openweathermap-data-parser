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
use Mj4444\SimpleHttpClient\CurlHttpClient;
use Mj4444\SimpleHttpClient\Exceptions\HttpClientException;
use Mj4444\SimpleHttpClient\HttpRequest\HttpRequest;

/**
 * Class CurlFetcher.
 *
 * @internal
 */
class CurlFetcher implements FetcherInterface
{
    private const DEFAULT_CONNECT_TIMEOUT_MS = 5000;
    private const DEFAULT_TIMEOUT_MS = 10000;

    /**
     * @var array The Curl options to use.
     */
    private $curlOptions;

    private CurlHttpClient $client;

    private int $connectTimeoutMs;

    private int $timeoutMs;

    /**
     * Create a new CurlFetcher instance.
     *
     * @param array $curlOptions The Curl options to use. See http://php.net/manual/de/function.curl-setopt.php
     * for a list of available options.
     */
    public function __construct(array $curlOptions = [])
    {
        $this->curlOptions = $curlOptions;
        $this->client = new CurlHttpClient($curlOptions);

        if (isset($curlOptions[CURLOPT_CONNECTTIMEOUT_MS])) {
            $this->connectTimeoutMs = (int)$curlOptions[CURLOPT_CONNECTTIMEOUT_MS];
        } elseif (isset($curlOptions[CURLOPT_CONNECTTIMEOUT])) {
            $this->connectTimeoutMs = (int)$curlOptions[CURLOPT_CONNECTTIMEOUT] * 1000;
        } else {
            $this->connectTimeoutMs = self::DEFAULT_CONNECT_TIMEOUT_MS;
        }

        if (isset($curlOptions[CURLOPT_TIMEOUT_MS])) {
            $this->timeoutMs = (int)$curlOptions[CURLOPT_TIMEOUT_MS];
        } elseif (isset($curlOptions[CURLOPT_TIMEOUT])) {
            $this->timeoutMs = (int)$curlOptions[CURLOPT_TIMEOUT] * 1000;
        } else {
            $this->timeoutMs = self::DEFAULT_TIMEOUT_MS;
        }
    }

    /**
     * {@inheritdoc}
     */
    public function fetch($url)
    {
        if (!is_string($url) || trim($url) === '') {
            throw new \InvalidArgumentException('$url must be a non-empty string.');
        }

        $request = new HttpRequest($url);
        $request->setConnectTimeout($this->connectTimeoutMs);
        $request->setTimeout($this->timeoutMs);
        $request->setResponseHeadersRequired(false);

        try {
            $response = $this->client->request($request);
        } catch (HttpClientException $e) {
            throw new OWMException('HTTP request failed: ' . $e->getMessage(), (int)$e->getCode(), $e);
        }

        $httpCode = $response->getHttpCode();

        // OWM returns API errors as JSON with 4xx status codes. Pass those bodies
        // to the parser so it can expose the original message and error code.
        if ($httpCode >= 400 && $httpCode < 500 && $response->getBody() !== '') {
            return $response->getBody();
        }

        if ($httpCode < 200 || $httpCode >= 300) {
            throw new OWMException('OpenWeatherMap server returned HTTP ' . $httpCode . '.', $httpCode);
        }

        return $response->getBody();
    }
}
