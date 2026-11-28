<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Bundled place data for the steward's home form: the list of major cities
 * (resources/data/cities.php) and the outlines for a flat world map
 * (resources/data/world.php). Nothing is looked up elsewhere.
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
     * The world's outlines as flat lists of lon,lat pairs, from -180 to 180
     * (resources/data/world.php).
     *
     * @return list<list<float>>
     */
    public static function land(): array
    {
        return self::$land ??= array_map(
            fn (array $shape) => array_map('floatval', $shape),
            require resource_path('data/world.php'),
        );
    }

    /** True when a point is on land, or within `$margin` degrees of a coast. */
    public static function onLand(float $lat, float $lon, float $margin = 0.0): bool
    {
        foreach (self::land() as $shape) {
            $n = intdiv(count($shape), 2);
            $inside = false;
            for ($i = 0, $j = $n - 1; $i < $n; $j = $i++) {
                [$xi, $yi, $xj, $yj] = [$shape[$i * 2], $shape[$i * 2 + 1], $shape[$j * 2], $shape[$j * 2 + 1]];
                if (($yi > $lat) !== ($yj > $lat) && $lon < ($xj - $xi) * ($lat - $yi) / ($yj - $yi) + $xi) {
                    $inside = ! $inside;
                }
                if ($margin > 0 && self::distanceToSegment($lon, $lat, $xi, $yi, $xj, $yj) <= $margin) {
                    return true;
                }
            }
            if ($inside) {
                return true;
            }
        }

        return false;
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

    private static function distanceToSegment(float $px, float $py, float $ax, float $ay, float $bx, float $by): float
    {
        $dx = $bx - $ax;
        $dy = $by - $ay;
        $t = ($dx === 0.0 && $dy === 0.0) ? 0.0 : max(0.0, min(1.0, (($px - $ax) * $dx + ($py - $ay) * $dy) / ($dx * $dx + $dy * $dy)));

        return hypot($px - ($ax + $t * $dx), $py - ($ay + $t * $dy));
    }

    private static function key(string $name, string $country): string
    {
        return Str::slug($name.' '.$country);
    }
}
