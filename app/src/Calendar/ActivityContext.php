<?php

declare(strict_types=1);

namespace App\Calendar;

use InvalidArgumentException;

/** Optional per-event inputs; never saved over the member's personal profile. */
final class ActivityContext
{
    public const DIRECTIONS = ['north' => 'Utara', 'northeast' => 'Timur Laut', 'east' => 'Timur', 'southeast' => 'Tenggara', 'south' => 'Selatan', 'southwest' => 'Barat Daya', 'west' => 'Barat', 'northwest' => 'Barat Laut'];
    public const FIELDS = ['door_direction' => 'Arah hadap pintu', 'renovation_area' => 'Sektor pekerjaan', 'travel_direction' => 'Arah tujuan perjalanan'];

    public static function fromQuery(array $query): array
    {
        $context = [];
        foreach (self::FIELDS as $key => $label) {
            $value = $query[$key] ?? '';
            if ($value === '') continue;
            $allowed = self::DIRECTIONS + ($key === 'renovation_area' ? ['center' => 'Tengah'] : []);
            if (!is_string($value) || !isset($allowed[$value])) {
                throw new InvalidArgumentException($label . ' tidak sah.', 400);
            }
            $context[$key] = $value;
        }
        return $context;
    }
}
