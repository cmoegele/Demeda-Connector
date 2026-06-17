<?php
namespace MosesConnector;

use PDO;

/**
 * Speichert Moses-ID → Stud.IP-ID (nutzt MosesImport oder PDO-Fallback).
 */
final class ExternalIdMapping
{
    public const TYPE_BUILDING = 'building';
    public const TYPE_ROOM     = 'room';

    public static function findInternalId(string $entity_type, string $external_id): ?string
    {
        if (class_exists(\MosesImport\ExternalIdMapping::class)) {
            return \MosesImport\ExternalIdMapping::findInternalId($entity_type, $external_id);
        }

        return self::findInternalIdViaPdo($entity_type, $external_id);
    }

    public static function store(string $entity_type, string $external_id, string $internal_id): void
    {
        if ($external_id === '' || $internal_id === '') {
            return;
        }

        if (class_exists(\MosesImport\ExternalIdMapping::class)) {
            \MosesImport\ExternalIdMapping::store($entity_type, $external_id, $internal_id);

            return;
        }

        self::storeViaPdo($entity_type, $external_id, $internal_id);
    }

    public static function storeAliases(
        string $entity_type,
        string $internal_id,
        string ...$external_ids
    ): void {
        foreach (array_unique(array_filter($external_ids)) as $external_id) {
            self::store($entity_type, $external_id, $internal_id);
        }
    }

    private static function pdo(): ?PDO
    {
        static $pdo = null;
        static $checked = false;

        if ($checked) {
            return $pdo;
        }

        $checked = true;

        if (!self::tableExists()) {
            return null;
        }

        $host = getenv('DB_STUDIP_HOST') ?: 'localhost';
        $name = getenv('DB_STUDIP_DATABASE') ?: 'studip';
        $user = getenv('DB_STUDIP_USER') ?: 'studip';
        $pass = getenv('DB_STUDIP_PASSWORD') ?: 'StudIP_Test_2026!';

        $pdo = new PDO(
            "mysql:host={$host};dbname={$name};charset=utf8mb4",
            $user,
            $pass,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );

        return $pdo;
    }

    private static function tableExists(): bool
    {
        static $exists = null;

        if ($exists !== null) {
            return $exists;
        }

        $host = getenv('DB_STUDIP_HOST') ?: 'localhost';
        $name = getenv('DB_STUDIP_DATABASE') ?: 'studip';
        $user = getenv('DB_STUDIP_USER') ?: 'studip';
        $pass = getenv('DB_STUDIP_PASSWORD') ?: 'StudIP_Test_2026!';

        try {
            $pdo = new PDO(
                "mysql:host={$host};dbname={$name};charset=utf8mb4",
                $user,
                $pass,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
            );
            $stmt = $pdo->query("SHOW TABLES LIKE 'moses_import_mappings'");
            $exists = (bool) $stmt->fetchColumn();
        } catch (\PDOException) {
            $exists = false;
        }

        return $exists;
    }

    private static function findInternalIdViaPdo(string $entity_type, string $external_id): ?string
    {
        $pdo = self::pdo();
        if (!$pdo) {
            return null;
        }

        $stmt = $pdo->prepare(
            'SELECT internal_id FROM moses_import_mappings
             WHERE entity_type = ? AND external_id = ?
             LIMIT 1'
        );
        $stmt->execute([$entity_type, $external_id]);
        $id = $stmt->fetchColumn();

        return $id !== false ? (string) $id : null;
    }

    private static function storeViaPdo(
        string $entity_type,
        string $external_id,
        string $internal_id
    ): void {
        $pdo = self::pdo();
        if (!$pdo) {
            throw new \RuntimeException('Tabelle moses_import_mappings nicht verfügbar.');
        }

        $now = time();
        $existing = self::findInternalIdViaPdo($entity_type, $external_id);

        if ($existing !== null) {
            $stmt = $pdo->prepare(
                'UPDATE moses_import_mappings
                 SET internal_id = ?, chdate = ?
                 WHERE entity_type = ? AND external_id = ?'
            );
            $stmt->execute([$internal_id, $now, $entity_type, $external_id]);

            return;
        }

        $stmt = $pdo->prepare(
            'INSERT INTO moses_import_mappings
                (entity_type, external_id, internal_id, mkdate, chdate)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$entity_type, $external_id, $internal_id, $now, $now]);
    }
}
