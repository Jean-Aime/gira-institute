<?php

declare(strict_types=1);

namespace Gira\Core;

/** Human-readable institutional reference numbers. */
final class Reference
{
    public static function invoice(): string
    {
        return 'INV-' . date('Ymd') . '-' . str_pad((string) random_int(0, 99999), 5, '0', STR_PAD_LEFT);
    }

    public static function order(): string
    {
        return 'ORD-' . date('Ymd') . '-' . str_pad((string) random_int(0, 99999), 5, '0', STR_PAD_LEFT);
    }

    public static function certificate(): string
    {
        $prefix = Settings::get('certificate_prefix', 'GIRA-CERT');
        return $prefix . '-' . date('Y') . '-' . str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    public static function serviceRequest(int $id): string
    {
        return 'GIRA-SR-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT);
    }
}
