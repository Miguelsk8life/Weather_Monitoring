<?php

namespace App\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;

class WeatherHttpClient
{
    private HttpClientInterface $httpClient;
    private string $apiKey;

    // Symfony inyectará automáticamente el HttpClient y la API Key desde los parámetros
    public function __construct(HttpClientInterface $httpClient, string $apiKey)
    {
        $this->httpClient = $httpClient;
        $this->apiKey = $apiKey;
    }

    public function fetchWeather(string $city): array
    {
        $response = $this->httpClient->request('GET', 'http://api.weatherapi.com/v1/current.json', [
            'query' => [
                'key' => $this->apiKey,
                'q' => $city,
                'aqi' => 'no' // Desactivamos el índice de calidad de aire para no saturar
            ]
        ]);

        // Transforma el JSON de respuesta directamente en un array de PHP
        return $response->toArray();
    }
}