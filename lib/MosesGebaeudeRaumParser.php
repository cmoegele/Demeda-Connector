<?php
namespace MosesConnector;

/**
 * Liest Moses-Exporte im Format „Gebaeude“ + „Raum“ (JSON-Abschnitte).
 */
final class MosesGebaeudeRaumParser
{
    /**
     * @return array{buildings: array<int, array<string, mixed>>, rooms: array<int, array<string, mixed>>}
     */
    public static function parseFile(string $path): array
    {
        if (!is_readable($path)) {
            throw new \RuntimeException("Datei nicht lesbar: {$path}");
        }

        $sections = self::splitSections((string) file_get_contents($path));
        $buildings = [];

        if (isset($sections['Gebaeude']['data']) && is_array($sections['Gebaeude']['data'])) {
            foreach ($sections['Gebaeude']['data'] as $row) {
                $building = self::mapBuilding($row);
                $buildings[(int) $building['id']] = $building;
            }
        }

        $rooms = [];
        if (isset($sections['Raum']['data']) && is_array($sections['Raum']['data'])) {
            foreach ($sections['Raum']['data'] as $row) {
                $room = self::mapRoom($row);
                $rooms[] = $room;

                $geb = $row['gebaeude'] ?? null;
                if (is_array($geb) && !isset($buildings[(int) $geb['id']])) {
                    $buildings[(int) $geb['id']] = self::mapBuilding($geb);
                }
            }
        }

        return [
            'buildings' => array_values($buildings),
            'rooms'     => $rooms,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function mapBuilding(array $row): array
    {
        $campus = $row['campus'] ?? [];

        return array_filter([
            'id'        => (int) ($row['id'] ?? 0),
            'eid'       => $row['kurzname'] ?? $row['eidFromImport'] ?? null,
            'name'      => trim((string) ($row['name'] ?? '')),
            'langname'  => trim((string) ($row['kurzname'] ?? '')),
            'adresse'   => $row['adresse'] ?? $row['adresseInline'] ?? null,
            'campusId'  => isset($campus['id']) ? (int) $campus['id'] : null,
            'campusEid' => $campus['name'] ?? null,
        ], static fn ($value) => $value !== null && $value !== '');
    }

    /**
     * @return array<string, mixed>
     */
    private static function mapRoom(array $row): array
    {
        $geb = $row['gebaeude'] ?? [];
        $typ = $row['raumtyp'] ?? [];

        return array_filter([
            'id'            => (int) ($row['id'] ?? 0),
            'eid'           => $row['eidFromImport'] ?? null,
            'name'          => trim((string) ($row['name'] ?? '')),
            'langname'      => trim((string) ($row['kurzname'] ?? '')),
            'gebaeudeId'    => isset($geb['id']) ? (int) $geb['id'] : null,
            'gebaeudeEid'   => $geb['kurzname'] ?? null,
            'anzahlPlaetze' => isset($row['anzahlPlaetze']) ? (int) $row['anzahlPlaetze'] : null,
            'stockwerk'     => $row['stockwerk'] ?? null,
            'raumtypEid'    => $typ['name'] ?? null,
            'nummer'        => isset($row['nummer']) ? trim((string) $row['nummer']) : null,
        ], static fn ($value) => $value !== null && $value !== '');
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private static function splitSections(string $content): array
    {
        $parts = preg_split('/\R(?=[A-Za-zäöüÄÖÜß]+\R\R\{)/u', trim($content)) ?: [];
        $sections = [];

        foreach ($parts as $part) {
            $part = trim($part);
            if ($part === '') {
                continue;
            }

            if (!preg_match('/^([A-Za-zäöüÄÖÜß]+)\R+(.*)$/su', $part, $matches)) {
                continue;
            }

            $label = $matches[1];
            $json  = trim($matches[2]);
            $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
            $sections[$label] = $decoded;
        }

        return $sections;
    }
}
