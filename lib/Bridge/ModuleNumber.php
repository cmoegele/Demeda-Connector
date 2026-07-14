<?php
namespace MosesConnector\Bridge;

/**
 * Normalisiert Modul-/Veranstaltungsnummern (MED-0014, MED-0001_GdM1, …).
 */
final class ModuleNumber
{
    public static function normalize(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }

        if (preg_match('/^(med)-(\d{4})(.*)$/i', $value, $matches)) {
            $suffix = $matches[3] ?? '';

            return 'MED-' . $matches[2] . $suffix;
        }

        return strtoupper($value);
    }

    public static function isModuleNumber(string $value): bool
    {
        return (bool) preg_match('/^MED-\d{4}(?:_[A-Za-z0-9.]+)?$/i', trim($value));
    }

    /**
     * @return string[]
     */
    public static function parseList(string $value): array
    {
        $parts = preg_split('/\s*;\s*/', trim($value)) ?: [];
        $result = [];
        foreach ($parts as $part) {
            $normalized = self::normalize($part);
            if ($normalized !== '') {
                $result[] = $normalized;
            }
        }

        return array_values(array_unique($result));
    }

    /**
     * Liefert alle Suchschlüssel für Maps (inkl. Basis MED-0072 aus MED-0072_WLK1.4).
     *
     * @return string[]
     */
    public static function lookupKeys(string $value): array
    {
        $keys = [];
        foreach (self::parseList($value) as $part) {
            $keys[] = $part;
            if (preg_match('/^(MED-\d{4})_/i', $part, $matches)) {
                $keys[] = self::normalize($matches[1]);
            }
        }

        return array_values(array_unique(array_filter($keys)));
    }
}
