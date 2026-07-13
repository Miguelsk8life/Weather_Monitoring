<?php

namespace App\MessageHandler;

use App\Message\ConsumeWeatherMessage;
use App\Service\WeatherHttpClient;
use App\Entity\WeatherData;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
class ConsumeWeatherHandler
{
    private WeatherHttpClient $weatherHttpClient;
    private EntityManagerInterface $entityManager;

    public function __construct(WeatherHttpClient $weatherHttpClient, EntityManagerInterface $entityManager)
    {
        $this->weatherHttpClient = $weatherHttpClient;
        $this->entityManager = $entityManager;
    }

    public function __invoke(ConsumeWeatherMessage $message)
    {
        try {
            // Hardcodeamos 'Kazan' por defecto para el monitoreo automático
            $data = $this->weatherHttpClient->fetchWeather('Kazan');

            $weatherData = new WeatherData();
            $weatherData->setCity($data['location']['name']);
            $weatherData->setTemperature((float)$data['current']['temp_c']);
            $weatherData->setHumidity((int)$data['current']['humidity']);
            $weatherData->setWeatherCondition($data['current']['condition']['text']);
            $weatherData->setCreatedAt(new \DateTimeImmutable());

            $this->entityManager->persist($weatherData);
            $this->entityManager->flush();
        } catch (\Exception $e) {
            // En producción aquí se registraría un log
        }
    }
}