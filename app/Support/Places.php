<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Bundled place data for the steward's home form: the list of major cities
 * (resources/data/cities.php) and a flat world map drawn from the globe's
 * own coastlines (public/app/globe.js), so there is one copy of each.
 */
class Places
{
    /** @var list<array{key: string, name: string, country: string, lat: float, lon: float, tz: string}>|null */
    private static ?array $cities = null;

    /** @var list<list<float>>|null */
    private static ?array $land = null;

    /** @return list<array{key: string, name: string, country: string, lat: float, lon: float, tz: string}> */
    public static function cities(): array
    {
        return self::$cities ??= array_map(fn (array $c) => [
            'key' => self::key($c[0], $c[1]),
            'name' => $c[0], 'country' => $c[1], 'lat' => (float) $c[2], 'lon' => (float) $c[3], 'tz' => $c[4],
        ], require resource_path('data/cities.php'));
    }

    /** @return array{key: string, name: string, country: string, lat: float, lon: float, tz: string}|null */
    public static function city(?string $key): ?array
    {
        foreach (self::cities() as $city) {
            if ($city['key'] === $key) {
                return $city;
            }
        }

        return null;
    }

    /** @return array<string, string> Choices for a select: key => "Lagos, Nigeria". */
    public static function cityOptions(): array
    {
        $options = [];
        foreach (self::cities() as $c) {
            $options[$c['key']] = $c['name'].', '.$c['country'];
        }
        asort($options);

        return $options;
    }

    /**
     * The globe's coastlines as flat lists of lon,lat pairs.
     *
     * @return list<list<float>>
     */
    public static function land(): array
    {
        if (self::$land !== null) {
            return self::$land;
        }
        $js = (string) file_get_contents(public_path('app/globe.js'));
        preg_match('/const LAND = \[(.*?)\n\s*\];/s', $js, $m);
        preg_match_all('/\[([-0-9.,\s]+)\]/', $m[1] ?? '', $rows);

        return self::$land = array_map(
            fn (string $row) => array_map('floatval', array_map('trim', explode(',', $row))),
            $rows[1],
        );
    }

    /** SVG path data for the world on an equirectangular map 360 wide and 180 high. */
    public static function landPath(): string
    {
        $d = '';
        foreach (self::land() as $shape) {
            $points = [];
            for ($i = 0; $i + 1 < count($shape); $i += 2) {
                $points[] = round($shape[$i] + 180, 1).' '.round(90 - $shape[$i + 1], 1);
            }
            $d .= 'M'.implode('L', $points).'Z';
        }

        return $d;
    }

    private static function key(string $name, string $country): string
    {
        return Str::slug($name.' '.$country);
    }
}
