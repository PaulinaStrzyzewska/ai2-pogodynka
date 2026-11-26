<?php

namespace App\Controller;

use App\Entity\Measurement;
use App\Service\WeatherUtil;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;

final class WeatherApiController extends AbstractController
{
    #[Route('/api/v1/weather', name: 'app_weather_api', methods: ['GET'])]
    public function index(
        #[MapQueryParameter('country')] string $country,
        #[MapQueryParameter('city')] string $city,
        WeatherUtil $weatherUtil,
        #[MapQueryParameter('format')] string $format = 'json',
        #[MapQueryParameter('twig')] bool $twig = false,
    ): Response {
        $measurements = $weatherUtil->getMeasurements($city, $country);

        if ($twig) {
            $template = $format === 'csv'
                ? 'weather_api/index.csv.twig'
                : 'weather_api/index.json.twig';

            $response = $this->render($template, [
                'city' => $city,
                'country' => $country,
                'measurements' => $measurements,
            ]);

            $contentType = $format === 'csv'
                ? 'text/csv; charset=UTF-8'
                : 'application/json; charset=UTF-8';

            $response->headers->set('Content-Type', $contentType);

            return $response;
        }

        if ($format === 'csv') {
            $rows = [['city', 'country', 'date', 'celsius', 'fahrenheit']];

            foreach ($measurements as $measurement) {
                $rows[] = [
                    $city,
                    $country,
                    $measurement->getDate()->format('Y-m-d'),
                    $measurement->getCelsius(),
                    $measurement->getFahrenheit(),
                ];
            }

            $lines = array_map(
                fn (array $row): string => implode(',', array_map(
                    fn (mixed $value): string => '"' .
                        str_replace('"', '""', (string) $value) .
                        '"',
                    $row
                )),
                $rows
            );

            return new Response(
                implode("\r\n", $lines),
                200,
                ['Content-Type' => 'text/csv; charset=UTF-8']
            );
        }

        return $this->json([
            'city' => $city,
            'country' => $country,
            'measurements' => array_map(
                fn (Measurement $m): array => [
                    'date' => $m->getDate()->format('Y-m-d'),
                    'celsius' => $m->getCelsius(),
                    'fahrenheit' => $m->getFahrenheit(),
                ],
                $measurements
            ),
        ]);
    }
}

