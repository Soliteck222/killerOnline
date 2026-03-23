<?php

namespace App\Support;

final class Factions
{
    public const UNIT57 = 'unit57';
    public const BLUE_VIPERS = 'blue_vipers';
    public const C3R = 'c3r';

    /**
     * @return array<int, string>
     */
    public static function slugs(): array
    {
        return [
            self::UNIT57,
            self::BLUE_VIPERS,
            self::C3R,
        ];
    }

    /**
     * Normalize any incoming faction value into canonical slug (underscore).
     */
    public static function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $v = trim(mb_strtolower($value));
        if ($v === '') {
            return null;
        }

        // Common separators / legacy formats
        $v = str_replace([' ', '-'], '_', $v);
        $v = preg_replace('/_+/', '_', $v) ?? $v;

        // Known aliases
        if ($v === 'blueviper' || $v === 'bluevipers') {
            $v = self::BLUE_VIPERS;
        }

        if (in_array($v, self::slugs(), true)) {
            return $v;
        }

        return null;
    }

    public static function isValid(?string $value): bool
    {
        return self::normalize($value) !== null;
    }

    public static function equals(?string $a, ?string $b): bool
    {
        $na = self::normalize($a);
        $nb = self::normalize($b);

        return $na !== null && $nb !== null && $na === $nb;
    }

    public static function label(?string $value): ?string
    {
        return match (self::normalize($value)) {
            self::UNIT57 => 'Unit57',
            self::BLUE_VIPERS => 'Blue Vipers',
            self::C3R => 'C3R',
            default => null,
        };
    }

    /**
     * Canonical slug -> legacy DB slug fallback (hyphen).
     */
    public static function toLegacyDbSlug(string $canonicalSlug): string
    {
        $normalized = self::normalize($canonicalSlug) ?? $canonicalSlug;

        return str_replace('_', '-', $normalized);
    }
}

