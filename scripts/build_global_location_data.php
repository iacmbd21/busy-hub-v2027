<?php
declare(strict_types=1);

if ($argc !== 3) {
    fwrite(STDERR, "Usage: php scripts/build_global_location_data.php <GeoNames source directory> <output directory>\n");
    exit(1);
}

$sourceDirectory = rtrim($argv[1], "\\/");
$outputDirectory = rtrim($argv[2], "\\/");
$readRows = static function (string $path): Generator {
    if (!is_file($path) || !is_readable($path)) {
        throw new RuntimeException('Required GeoNames source file is missing: ' . $path);
    }

    $file = new SplFileObject($path, 'r');
    while (!$file->eof()) {
        $line = $file->fgets();
        if ($line === '' || $line[0] === '#') {
            continue;
        }
        yield explode("\t", rtrim($line, "\r\n"));
    }
};

$countriesByCode = [];
foreach ($readRows($sourceDirectory . DIRECTORY_SEPARATOR . 'countryInfo.txt') as $row) {
    $code = strtoupper(trim($row[0] ?? ''));
    $name = trim($row[4] ?? '');
    if (preg_match('/^[A-Z]{2}$/D', $code) && $name !== '') {
        $countriesByCode[$code] = ['code' => $code, 'name' => $name];
    }
}

$admin1Names = [];
foreach ($readRows($sourceDirectory . DIRECTORY_SEPARATOR . 'admin1CodesASCII.txt') as $row) {
    if (isset($row[0], $row[1]) && trim($row[0]) !== '' && trim($row[1]) !== '') {
        $admin1Names[trim($row[0])] = trim($row[1]);
    }
}

$admin2Names = [];
foreach ($readRows($sourceDirectory . DIRECTORY_SEPARATOR . 'admin2Codes.txt') as $row) {
    if (isset($row[0], $row[1]) && trim($row[0]) !== '' && trim($row[1]) !== '') {
        $admin2Names[trim($row[0])] = trim($row[1]);
    }
}

$citiesPath = $sourceDirectory . DIRECTORY_SEPARATOR . 'cities5000.txt';
if (!is_file($citiesPath)) {
    $citiesPath = $sourceDirectory . DIRECTORY_SEPARATOR . 'cities5000' . DIRECTORY_SEPARATOR . 'cities5000.txt';
}
$locationsByCountry = [];
foreach ($readRows($citiesPath) as $row) {
    $cityName = trim($row[1] ?? '');
    $countryCode = strtoupper(trim($row[8] ?? ''));
    if ($cityName === '' || !isset($countriesByCode[$countryCode]) || ($row[6] ?? '') !== 'P') {
        continue;
    }

    $admin1Code = trim($row[10] ?? '');
    $admin2Code = trim($row[11] ?? '');
    $admin1Key = $countryCode . '.' . $admin1Code;
    $admin2Key = $admin1Key . '.' . $admin2Code;

    if ($admin2Code !== '' && isset($admin2Names[$admin2Key])) {
        $regionKey = $admin2Key;
        $regionName = $admin2Names[$admin2Key];
        $regionParentName = $admin1Names[$admin1Key] ?? '';
    } elseif ($admin1Code !== '' && isset($admin1Names[$admin1Key])) {
        $regionKey = $admin1Key;
        $regionName = $admin1Names[$admin1Key];
        $regionParentName = '';
    } else {
        $regionKey = $countryCode . '.other';
        $regionName = 'Other / not specified';
        $regionParentName = '';
    }

    if (!isset($locationsByCountry[$countryCode][$regionKey])) {
        $locationsByCountry[$countryCode][$regionKey] = [
            'id' => $regionKey,
            'name' => $regionName,
            'parent_name' => $regionParentName,
            'cities' => [],
        ];
    }
    $locationsByCountry[$countryCode][$regionKey]['cities'][$cityName] = true;
}

if (!$countriesByCode || !$locationsByCountry) {
    throw new RuntimeException('GeoNames input did not contain usable countries and cities.');
}

$countryDirectory = $outputDirectory . DIRECTORY_SEPARATOR . 'locations';
if (!is_dir($countryDirectory) && !mkdir($countryDirectory, 0775, true) && !is_dir($countryDirectory)) {
    throw new RuntimeException('Could not create output directory: ' . $countryDirectory);
}

$writeJson = static function (string $path, array $data): void {
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    if (file_put_contents($path, $json . PHP_EOL) === false) {
        throw new RuntimeException('Could not write generated location data: ' . $path);
    }
};

$countryOptions = array_values($countriesByCode);
usort($countryOptions, static fn(array $left, array $right): int => strnatcasecmp($left['name'], $right['name']));
$writeJson($outputDirectory . DIRECTORY_SEPARATOR . 'countries.json', $countryOptions);
$countryCount = 0;
$regionCount = 0;
$cityCount = 0;
foreach ($countriesByCode as $countryCode => $country) {
    $regions = $locationsByCountry[$countryCode] ?? [];
    $normalizedRegions = [];
    foreach ($regions as $region) {
        $cities = array_keys($region['cities']);
        sort($cities, SORT_NATURAL | SORT_FLAG_CASE);
        $normalizedRegions[] = [
            'id' => $region['id'],
            'name' => $region['name'],
            'parent_name' => $region['parent_name'],
            'cities' => $cities,
        ];
        $cityCount += count($cities);
    }
    usort($normalizedRegions, static fn(array $left, array $right): int => strnatcasecmp($left['name'], $right['name']));
    $writeJson($countryDirectory . DIRECTORY_SEPARATOR . $countryCode . '.json', $normalizedRegions);
    $countryCount++;
    $regionCount += count($normalizedRegions);
}

fwrite(STDOUT, "Generated {$countryCount} country files, {$regionCount} regions and {$cityCount} city choices.\n");
