<?php

namespace App\Controller;

use App\Repository\WeatherDataRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\Cache\TagAwareCacheInterface;

class WeatherApiController extends AbstractController
{
    #[Route('/api/weather', name: 'app_weather_api', methods: ['GET'])]
    public function index(WeatherDataRepository $repository, TagAwareCacheInterface $cache): JsonResponse
    {
        $weatherDataJson = $cache->get('weather_data_list', function (ItemInterface $item) use ($repository) {
            $item->expiresAfter(300);

            $data = $repository->findBy([], ['createdAt' => 'DESC'], 10);

            $response = [];
            foreach ($data as $itemData) {
                $response[] = [
                    'id' => $itemData->getId(),
                    'city' => $itemData->getCity(),
                    'temperature' => $itemData->getTemperature(),
                    'humidity' => $itemData->getHumidity(),
                    'condition' => $itemData->getWeatherCondition(),
                    'createdAt' => $itemData->getCreatedAt()->format('Y-m-d H:i:s'),
                ];
            }

            return $response;
        });

        return new JsonResponse($weatherDataJson);
    }
}