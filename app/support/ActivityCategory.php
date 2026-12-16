<?php
class ActivityCategory
{
    public const OPTIONS = [
        'environment' => 'Lingkungan',
        'education' => 'Pendidikan',
        'health' => 'Kesehatan',
        'humanitarian' => 'Sosial dan Kemanusiaan',
        'community' => 'Pengembangan Komunitas',
        'other' => 'Lainnya',
    ];

    public static function isValid($value): bool
    {
        return is_string($value) && array_key_exists($value, self::OPTIONS);
    }

    public static function label(?string $value): string
    {
        return self::OPTIONS[$value ?? ''] ?? 'Belum dikategorikan';
    }
}
