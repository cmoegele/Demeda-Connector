<?php
namespace MosesConnector\Bridge;

/**
 * Liest Modul-/Submodul-EIDs aus UNIA-CSV (moduleid/submoduleid oder Name/Kurzname).
 */
final class MosesEidCsv
{
    /**
     * @return list<array<string, string|null>>
     */
    public static function read(string $path): array
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new \RuntimeException("CSV nicht lesbar: {$path}");
        }

        $header = fgetcsv($handle);
        if ($header === false) {
            fclose($handle);
            throw new \RuntimeException('CSV-Header fehlt.');
        }

        $rows = [];
        while (($line = fgetcsv($handle)) !== false) {
            if ($line === [null] || $line === []) {
                continue;
            }

            $row = [];
            foreach ($header as $index => $column) {
                $value = $line[$index] ?? '';
                $row[$column] = self::clean($value);
            }
            $rows[] = $row;
        }

        fclose($handle);

        return $rows;
    }

    private static function clean(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '' || strcasecmp($value, 'null') === 0) {
            return null;
        }

        return $value;
    }
}
