<?php
namespace App\Services;

use RuntimeException;

class GlobalLocationService
{
    private static ?array $countryList = null;

    /** @return list<array{code:string,name:string}> */
    public function countries(): array
    {
        if (self::$countryList === null) {
            self::$countryList = $this->readJson($this->dataDirectory() . DIRECTORY_SEPARATOR . 'countries.json');
        }
        return self::$countryList;
    }

    /** @return array{country:string,region:string,city:string} */
    public function resolveCheckoutLocation(
        string $countryCode,
        string $regionValue,
        string $cityValue,
        string $customRegion = '',
        string $customCity = ''
    ): array {
        $countryCode = strtoupper(trim($countryCode));
        if (!preg_match('/^[A-Z]{2}$/D', $countryCode)) {
            throw new RuntimeException('Select a country from the list.');
        }

        $country = null;
        foreach ($this->countries() as $candidate) {
            if ($candidate['code'] === $countryCode) {
                $country = $candidate;
                break;
            }
        }
        if (!$country) {
            throw new RuntimeException('Select a valid country from the list.');
        }

        $regionValue = trim($regionValue);
        $cityValue = trim($cityValue);
        if ($regionValue === '__other') {
            $region = trim($customRegion);
            $city = trim($customCity);
            if ($region === '' || $cityValue !== '__other' || $city === '') {
                throw new RuntimeException('Enter the district or region and city for this address.');
            }
        } else {
            $regions = $this->countryLocations($countryCode);
            $selectedRegion = null;
            foreach ($regions as $candidate) {
                if ($candidate['id'] === $regionValue) {
                    $selectedRegion = $candidate;
                    break;
                }
            }
            if (!$selectedRegion) {
                throw new RuntimeException('Select a valid district or region for the selected country.');
            }

            $region = $selectedRegion['name'];
            if ($cityValue === '__other') {
                $city = trim($customCity);
                if ($city === '') {
                    throw new RuntimeException('Enter the city or town for this address.');
                }
            } else {
                if (!in_array($cityValue, $selectedRegion['cities'], true)) {
                    throw new RuntimeException('Select a valid city for the selected district or region.');
                }
                $city = $cityValue;
            }
        }

        return [
            'country' => $country['name'],
            'region' => $region,
            'city' => $city,
        ];
    }

    private function countryLocations(string $countryCode): array
    {
        if (!preg_match('/^[A-Z]{2}$/D', $countryCode)) {
            throw new RuntimeException('Invalid country code.');
        }
        return $this->readJson(
            $this->dataDirectory() . DIRECTORY_SEPARATOR . 'locations' . DIRECTORY_SEPARATOR . $countryCode . '.json'
        );
    }

    private function dataDirectory(): string
    {
        return BASE_PATH . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'assets'
            . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'geonames';
    }

    private function readJson(string $path): array
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new RuntimeException('Global location data is missing. Please contact the site administrator.');
        }
        $data = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($data)) {
            throw new RuntimeException('Global location data could not be loaded.');
        }
        return $data;
    }
}
