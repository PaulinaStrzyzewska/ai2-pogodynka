<?php

namespace App\Service;

use App\Repository\LocationRepository;
use App\Repository\MeasurementRepository;

class WeatherUtil
{
    public function __construct(
        private LocationRepository $locationRepository,
        private MeasurementRepository $measurementRepository,
    ) {
    }

    public function getMeasurements(string $city, string $country): array
    {
        $location = $this->locationRepository->findOneBy([
            'city' => $city,
            'country' => $country,
        ]);

        if ($location === null) {
            return [];
        }

        return $this->measurementRepository->findBy(
            ['location' => $location],
            ['date' => 'ASC']
        );
    }
}
